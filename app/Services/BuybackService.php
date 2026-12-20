<?php

namespace App\Services;

use App\Enums\Ability;
use App\Enums\PaymentMethod;
use App\Models\Buyback;
use App\Models\Customer;
use App\Models\GoldPurity;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use LogicException;
use OverflowException;
use RuntimeException;
use Throwable;

class BuybackService
{
    public const string PROOF_DISK = 'local';

    public const string PROOF_DIRECTORY = 'buybacks/proofs';

    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly ProofImageService $proofImageService,
    ) {}

    public function calculateTotal(string $weightGrams, int $pricePerGram): int
    {
        if ($pricePerGram <= 0) {
            throw new InvalidArgumentException('Harga beli per gram harus lebih besar dari 0.');
        }

        $milligrams = $this->parseWeightToMilligrams($weightGrams);

        if ($milligrams <= 0) {
            throw new InvalidArgumentException('Berat emas harus lebih besar dari 0 gram.');
        }

        return intdiv(($milligrams * $pricePerGram) + 500, 1000);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function record(array $attributes, UploadedFile $proofFile, User $actor): Buyback
    {
        Gate::forUser($actor)->authorize(Ability::ManageBuybacks->value);

        $customer = null;
        if (! empty($attributes['customer_id'])) {
            $customer = Customer::query()->find((int) $attributes['customer_id']);

            if ($customer === null) {
                throw ValidationException::withMessages([
                    'customerId' => 'Pelanggan yang dipilih tidak ditemukan.',
                ]);
            }
        }

        $goldPurity = GoldPurity::query()
            ->whereKey((int) $attributes['gold_purity_id'])
            ->first();

        if ($goldPurity === null) {
            throw ValidationException::withMessages([
                'goldPurityId' => 'Kadar emas yang dipilih tidak ditemukan.',
            ]);
        }

        $weightGrams = $this->normalizeWeight((string) $attributes['weight_grams']);
        $pricePerGram = (int) $attributes['price_per_gram'];

        try {
            $totalAmount = $this->calculateTotal($weightGrams, $pricePerGram);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages([
                'weightGrams' => $exception->getMessage(),
            ]);
        }

        $paymentMethod = PaymentMethod::from((string) $attributes['payment_method']);
        $transactionDate = isset($attributes['transaction_date']) && $attributes['transaction_date'] instanceof CarbonInterface
            ? CarbonImmutable::instance($attributes['transaction_date'])
            : CarbonImmutable::now();

        $sellerName = trim((string) ($attributes['seller_name'] ?? ''));
        if ($sellerName === '' && $customer !== null) {
            $sellerName = $customer->name;
        }

        if ($sellerName === '') {
            throw ValidationException::withMessages([
                'sellerName' => 'Nama penjual wajib diisi.',
            ]);
        }

        $sellerPhone = $this->nullableTrim($attributes['seller_phone'] ?? null);
        if ($sellerPhone === null && $customer !== null) {
            $sellerPhone = $customer->phone;
        }

        $storedProof = $this->proofImageService->store($proofFile, self::PROOF_DIRECTORY, self::PROOF_DISK);
        $proofPath = $storedProof['path'];

        try {
            return DB::transaction(function () use (
                $actor,
                $attributes,
                $customer,
                $goldPurity,
                $paymentMethod,
                $pricePerGram,
                $proofFile,
                $proofPath,
                $storedProof,
                $sellerName,
                $sellerPhone,
                $totalAmount,
                $transactionDate,
                $weightGrams,
            ): Buyback {
                $buybackNumber = $this->nextBuybackNumber($transactionDate);

                $buyback = Buyback::query()->create([
                    'buyback_number' => $buybackNumber,
                    'customer_id' => $customer?->getKey(),
                    'seller_name' => $sellerName,
                    'seller_phone' => $sellerPhone,
                    'seller_identity_number' => $this->nullableTrim($attributes['seller_identity_number'] ?? null),
                    'item_name' => trim((string) $attributes['item_name']),
                    'gold_purity_id' => $goldPurity->getKey(),
                    'gold_purity_snapshot' => $goldPurity->name,
                    'weight_grams' => $weightGrams,
                    'price_per_gram' => $pricePerGram,
                    'total_amount' => $totalAmount,
                    'payment_method' => $paymentMethod,
                    'reference_number' => $this->nullableTrim($attributes['reference_number'] ?? null),
                    'proof_path' => $proofPath,
                    'proof_original_name' => $proofFile->getClientOriginalName(),
                    'proof_mime_type' => $storedProof['mime_type'],
                    'proof_size_bytes' => $storedProof['size_bytes'],
                    'transaction_date' => $transactionDate,
                    'notes' => $this->nullableTrim($attributes['notes'] ?? null),
                    'handled_by' => $actor->getKey(),
                ]);

                $this->auditLogService->record($actor, 'buyback.created', $buyback, null, [
                    'buyback_number' => $buyback->buyback_number,
                    'customer_id' => $buyback->customer_id,
                    'seller_name' => $buyback->seller_name,
                    'item_name' => $buyback->item_name,
                    'gold_purity_snapshot' => $buyback->gold_purity_snapshot,
                    'weight_grams' => $buyback->weight_grams,
                    'price_per_gram' => $buyback->price_per_gram,
                    'total_amount' => $buyback->total_amount,
                    'payment_method' => $buyback->payment_method->value,
                    'proof_original_name' => $buyback->proof_original_name,
                ]);

                return $buyback;
            });
        } catch (Throwable $exception) {
            Storage::disk(self::PROOF_DISK)->delete($proofPath);

            throw $exception;
        }
    }

    private function nextBuybackNumber(CarbonInterface $date): string
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Buyback numbers must be allocated inside a database transaction.');
        }

        $sequenceDate = $date->format('Y-m-d');

        DB::table('buyback_sequences')->insertOrIgnore([
            'sequence_date' => $sequenceDate,
            'next_number' => 0,
        ]);

        $currentNumber = (int) DB::table('buyback_sequences')
            ->where('sequence_date', $sequenceDate)
            ->lockForUpdate()
            ->value('next_number');

        if ($currentNumber >= 4_294_967_295) {
            throw new OverflowException('Buyback sequence exhausted for this date.');
        }

        $nextNumber = $currentNumber + 1;

        DB::table('buyback_sequences')
            ->where('sequence_date', $sequenceDate)
            ->update(['next_number' => $nextNumber]);

        return 'BB-'.$date->format('Ymd').'-'.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }

    private function normalizeWeight(string $weightGrams): string
    {
        $milligrams = $this->parseWeightToMilligrams($weightGrams);
        $whole = intdiv($milligrams, 1000);
        $fraction = $milligrams % 1000;

        return sprintf('%d.%03d', $whole, $fraction);
    }

    private function parseWeightToMilligrams(string $weightGrams): int
    {
        $normalized = str_replace(',', '.', trim($weightGrams));

        if (! preg_match('/^\d{1,7}(?:\.\d{1,3})?$/', $normalized)) {
            throw new InvalidArgumentException('Format berat emas tidak valid (maksimal 3 angka di belakang koma).');
        }

        [$whole, $fraction] = array_pad(explode('.', $normalized, 2), 2, '');
        $paddedFraction = str_pad($fraction, 3, '0');

        return ((int) $whole * 1000) + (int) $paddedFraction;
    }

    private function nullableTrim(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
