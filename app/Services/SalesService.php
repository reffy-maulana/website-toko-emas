<?php

namespace App\Services;

use App\Enums\Ability;
use App\Enums\InventoryPricingType;
use App\Enums\InventoryStatus;
use App\Enums\PaymentMethod;
use App\Enums\SaleStatus;
use App\Enums\StockMovementType;
use App\Models\Customer;
use App\Models\GoldPrice;
use App\Models\InventoryItem;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class SalesService
{
    public function __construct(
        private readonly PricingService $pricingService,
        private readonly StockMovementService $stockMovementService,
        private readonly InvoiceNumberService $invoiceNumberService,
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function saveDraft(User $actor, string $idempotencyKey, array $payload): Sale
    {
        Gate::forUser($actor)->authorize(Ability::CreateSales->value);
        $this->validateIdempotencyKey($idempotencyKey);

        try {
            return DB::transaction(function () use ($actor, $idempotencyKey, $payload): Sale {
                $sale = $this->findOrCreateDraft($actor, $idempotencyKey);
                $this->assertEditableDraft($sale, $actor);
                $this->applyDraftPayload($sale, $payload, $actor, CarbonImmutable::now());

                return $sale->fresh() ?? $sale;
            });
        } catch (QueryException $exception) {
            if (! $this->isIdempotencyCollision($exception)) {
                throw $exception;
            }

            return DB::transaction(function () use ($actor, $idempotencyKey, $payload): Sale {
                $sale = $this->findOrCreateDraft($actor, $idempotencyKey);
                $this->assertEditableDraft($sale, $actor);
                $this->applyDraftPayload($sale, $payload, $actor, CarbonImmutable::now());

                return $sale->fresh() ?? $sale;
            });
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function complete(
        User $actor,
        string $idempotencyKey,
        array $payload,
        PaymentMethod $paymentMethod,
        int $paymentAmount,
        ?string $referenceNumber,
    ): Sale {
        Gate::forUser($actor)->authorize(Ability::CreateSales->value);
        Gate::forUser($actor)->authorize(Ability::RecordPayments->value);
        $this->validateIdempotencyKey($idempotencyKey);

        try {
            return $this->completeWithinTransaction(
                $actor,
                $idempotencyKey,
                $payload,
                $paymentMethod,
                $paymentAmount,
                $referenceNumber,
            );
        } catch (QueryException $exception) {
            if (! $this->isIdempotencyCollision($exception)) {
                throw $exception;
            }

            return $this->completeWithinTransaction(
                $actor,
                $idempotencyKey,
                $payload,
                $paymentMethod,
                $paymentAmount,
                $referenceNumber,
            );
        }
    }

    public function cancel(
        Sale $sale,
        User $actor,
        string $reason,
        bool $refundConfirmed,
        bool $itemsReturned,
    ): Sale {
        Gate::forUser($actor)->authorize(Ability::CancelSales->value);
        $reason = trim($reason);

        if ($reason === '' || mb_strlen($reason) > 2000) {
            throw ValidationException::withMessages(['cancellationReason' => 'Alasan pembatalan wajib diisi (maksimal 2.000 karakter).']);
        }

        if (! $refundConfirmed || ! $itemsReturned) {
            throw ValidationException::withMessages(['cancellationConfirmation' => 'Konfirmasi pengembalian dana dan barang sebelum membatalkan transaksi.']);
        }

        return DB::transaction(function () use ($actor, $reason, $sale): Sale {
            $lockedSale = Sale::query()->whereKey($sale->getKey())->lockForUpdate()->firstOrFail();

            if ($lockedSale->status === SaleStatus::Cancelled) {
                return $lockedSale->load(['customer', 'cashier', 'items', 'payment']);
            }

            if ($lockedSale->status !== SaleStatus::Completed) {
                throw ValidationException::withMessages(['sale' => 'Hanya transaksi selesai yang dapat dibatalkan.']);
            }

            $saleItems = $lockedSale->items()->orderBy('inventory_item_id')->get();
            $inventoryIds = $saleItems->pluck('inventory_item_id')->map(static fn (mixed $id): int => (int) $id)->all();
            $inventoryItems = InventoryItem::query()
                ->whereIn('id', $inventoryIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $now = CarbonImmutable::now();
            $invoiceNumber = $lockedSale->invoice_number ?? 'transaksi';

            foreach ($saleItems as $saleItem) {
                $item = $inventoryItems->get($saleItem->inventory_item_id);

                if (! $item instanceof InventoryItem) {
                    throw ValidationException::withMessages(['sale' => 'Salah satu barang tidak ditemukan. Pembatalan tidak dapat dilanjutkan.']);
                }
            }

            $lockedSale->forceFill([
                'status' => SaleStatus::Cancelled,
                'cancelled_at' => $now,
                'cancelled_by' => $actor->getKey(),
                'cancellation_reason' => $reason,
                'refund_confirmed_at' => $now,
                'items_returned_at' => $now,
            ])->save();

            foreach ($saleItems as $saleItem) {
                $item = $inventoryItems->get($saleItem->inventory_item_id);

                if (! $item instanceof InventoryItem) {
                    continue;
                }

                $previousStatus = $item->status;
                $previousQuantity = (int) $item->quantity;
                $newQuantity = $previousQuantity + max(1, (int) $saleItem->quantity);
                $newStatus = $item->is_active ? InventoryStatus::Available : InventoryStatus::Inactive;

                $item->forceFill([
                    'quantity' => $newQuantity,
                    'status' => $newStatus,
                    'updated_by' => $actor->getKey(),
                ])->save();

                $this->stockMovementService->record(
                    $item,
                    StockMovementType::SaleCancelled,
                    $previousStatus,
                    $newStatus,
                    $actor,
                    "Pembatalan invoice {$invoiceNumber}: {$reason}",
                    $lockedSale,
                    $previousQuantity,
                    $newQuantity,
                );
            }

            $this->auditLogService->record($actor, 'sale.cancelled', $lockedSale, [
                'status' => SaleStatus::Completed->value,
            ], [
                'status' => SaleStatus::Cancelled->value,
                'invoice_number' => $lockedSale->invoice_number,
                'reason' => $reason,
                'refund_confirmed' => true,
                'items_returned' => true,
            ]);

            return $lockedSale->load(['customer', 'cashier', 'items', 'payment']);
        });
    }

    /** @return list<Sale> */
    public function draftsFor(User $actor): array
    {
        Gate::forUser($actor)->authorize(Ability::CreateSales->value);

        return array_values(Sale::query()
            ->where('cashier_id', $actor->getKey())
            ->where('status', SaleStatus::Draft->value)
            ->withCount('items')
            ->orderByDesc('updated_at')
            ->limit(8)
            ->get()
            ->all());
    }

    public function draftFor(User $actor, int $saleId): Sale
    {
        Gate::forUser($actor)->authorize(Ability::CreateSales->value);

        $sale = Sale::query()
            ->whereKey($saleId)
            ->where('cashier_id', $actor->getKey())
            ->where('status', SaleStatus::Draft->value)
            ->with('items')
            ->first();

        if ($sale === null) {
            throw ValidationException::withMessages(['draft' => 'Draft tidak ditemukan atau sudah selesai.']);
        }

        return $sale;
    }

    public function discardDraft(User $actor, int $saleId): string
    {
        Gate::forUser($actor)->authorize(Ability::CreateSales->value);

        return DB::transaction(function () use ($actor, $saleId): string {
            $sale = Sale::query()->whereKey($saleId)->where('cashier_id', $actor->getKey())->lockForUpdate()->first();

            if ($sale === null || $sale->status !== SaleStatus::Draft || $sale->payment()->exists()) {
                throw ValidationException::withMessages(['draft' => 'Draft tidak ditemukan atau sudah selesai.']);
            }

            $sale->update(['status' => SaleStatus::Discarded]);
            $this->auditLogService->record($actor, 'sale.draft_discarded', $sale, ['status' => SaleStatus::Draft->value], ['status' => SaleStatus::Discarded->value]);

            return $sale->idempotency_key;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function completeWithinTransaction(
        User $actor,
        string $idempotencyKey,
        array $payload,
        PaymentMethod $paymentMethod,
        int $paymentAmount,
        ?string $referenceNumber,
    ): Sale {
        return DB::transaction(function () use ($actor, $idempotencyKey, $payload, $paymentMethod, $paymentAmount, $referenceNumber): Sale {
            $sale = $this->findOrCreateDraft($actor, $idempotencyKey);

            if ($sale->status === SaleStatus::Completed) {
                return $sale->load(['customer', 'cashier', 'items', 'payment']);
            }

            $this->assertEditableDraft($sale, $actor);
            $transactionDate = CarbonImmutable::now();

            $this->applyDraftPayload($sale, $payload, $actor, $transactionDate);
            $saleItems = $sale->items()->orderBy('inventory_item_id')->get();
            $inventoryIds = $saleItems->pluck('inventory_item_id')->map(static fn (mixed $id): int => (int) $id)->all();
            $inventoryItems = InventoryItem::query()
                ->with(['category', 'goldPurity'])
                ->whereIn('id', $inventoryIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($saleItems->isEmpty() || $inventoryItems->count() !== $saleItems->count()) {
                throw ValidationException::withMessages(['cart' => 'Keranjang kosong atau salah satu barang tidak ditemukan.']);
            }

            $subtotal = 0;
            $itemDiscountTotal = 0;

            foreach ($saleItems as $saleItem) {
                $item = $inventoryItems->get($saleItem->inventory_item_id);

                $soldQty = max(1, (int) $saleItem->quantity);
                if (! $item instanceof InventoryItem || ! $item->is_active || $item->quantity < $soldQty) {
                    throw ValidationException::withMessages(['cart' => 'Stok salah satu barang tidak mencukupi atau sedang dinonaktifkan. Muat ulang keranjang.']);
                }

                if ($item->purchase_cost === null) {
                    throw ValidationException::withMessages(['cart' => "Biaya perolehan {$item->sku} belum diisi pemilik. Barang ini belum dapat dijual."]);
                }

                $price = $this->priceFor($item, $transactionDate);
                $discount = $saleItem->discount_amount;
                $grossLine = $price['unit_price'] * $soldQty;

                if ($discount > 0 && ! $actor->can(Ability::ManageInventory->value)) {
                    throw ValidationException::withMessages(['discount' => 'Diskon hanya dapat diberikan pemilik atau admin.']);
                }

                if ($discount > $grossLine) {
                    throw ValidationException::withMessages(['discount' => "Diskon untuk {$item->sku} melebihi harga barang saat checkout."]);
                }

                $lineSubtotal = $grossLine - $discount;
                $subtotal = $this->addMoney($subtotal, $grossLine, 'subtotal');
                $itemDiscountTotal = $this->addMoney($itemDiscountTotal, $discount, 'discount');

                $saleItem->fill([
                    'sku_snapshot' => $item->sku,
                    'item_name_snapshot' => $item->name,
                    'category_snapshot' => $item->category->name,
                    'gold_purity_snapshot' => $item->goldPurity->name,
                    'weight_grams_snapshot' => (string) $item->weight_grams,
                    'quantity' => $soldQty,
                    'unit_snapshot' => $item->unit->value,
                    'purchase_cost_snapshot' => $item->purchase_cost,
                    'pricing_type_snapshot' => $item->pricing_type->value,
                    'gold_price_per_gram_snapshot' => $price['gold_price_per_gram'],
                    'making_fee_snapshot' => $item->making_fee,
                    'unit_price' => $price['unit_price'],
                    'discount_amount' => $discount,
                    'subtotal' => $lineSubtotal,
                ])->save();
            }

            $orderDiscount = $sale->order_discount_amount;
            $subtotalAfterItems = $subtotal - $itemDiscountTotal;

            if ($orderDiscount > 0 && ! $actor->can(Ability::ManageInventory->value)) {
                throw ValidationException::withMessages(['discount' => 'Diskon hanya dapat diberikan pemilik atau admin.']);
            }

            if ($orderDiscount > $subtotalAfterItems) {
                throw ValidationException::withMessages(['orderDiscount' => 'Diskon transaksi tidak boleh melebihi subtotal setelah diskon barang.']);
            }

            $discountTotal = $this->addMoney($itemDiscountTotal, $orderDiscount, 'discount');
            $grandTotal = $subtotal - $discountTotal;

            if ($paymentAmount < $grandTotal) {
                throw ValidationException::withMessages(['paymentAmount' => 'Uang masuk kurang dari total tagihan.']);
            }

            if ($paymentMethod !== PaymentMethod::Cash && $paymentAmount !== $grandTotal) {
                throw ValidationException::withMessages(['paymentAmount' => 'Untuk pembayaran non-tunai, nominal harus sama persis dengan total tagihan.']);
            }

            $changeAmount = $paymentMethod === PaymentMethod::Cash ? $paymentAmount - $grandTotal : 0;

            $invoiceNumber = $this->invoiceNumberService->next($transactionDate);
            $sale->forceFill([
                'invoice_number' => $invoiceNumber,
                'transaction_date' => $transactionDate,
                'subtotal' => $subtotal,
                'discount_amount' => $discountTotal,
                'order_discount_amount' => $orderDiscount,
                'grand_total' => $grandTotal,
                'paid_amount' => $paymentAmount,
                'change_amount' => $changeAmount,
                'status' => SaleStatus::Completed,
                'completed_at' => $transactionDate,
            ])->save();

            Payment::query()->create([
                'sale_id' => $sale->getKey(),
                'payment_method' => $paymentMethod,
                'amount' => $paymentAmount,
                'reference_number' => trim((string) $referenceNumber) ?: null,
                'status' => 'recorded',
                'paid_at' => $transactionDate,
                'created_by' => $actor->getKey(),
            ]);

            foreach ($saleItems as $saleItem) {
                $item = $inventoryItems->get($saleItem->inventory_item_id);

                if (! $item instanceof InventoryItem) {
                    continue;
                }

                $previousStatus = $item->status;
                $previousQuantity = (int) $item->quantity;
                $soldQty = max(1, (int) $saleItem->quantity);
                $newQuantity = max(0, $previousQuantity - $soldQty);
                $newStatus = $newQuantity === 0 ? InventoryStatus::Sold : InventoryStatus::Available;

                $item->forceFill([
                    'quantity' => $newQuantity,
                    'status' => $newStatus,
                    'updated_by' => $actor->getKey(),
                ])->save();

                $this->stockMovementService->record(
                    $item,
                    StockMovementType::Sold,
                    $previousStatus,
                    $newStatus,
                    $actor,
                    "Penjualan invoice {$invoiceNumber} ({$soldQty} {$item->unit->label()}).",
                    $sale,
                    $previousQuantity,
                    $newQuantity,
                );
            }

            $this->auditLogService->record($actor, 'sale.completed', $sale, [
                'status' => SaleStatus::Draft->value,
            ], [
                'status' => SaleStatus::Completed->value,
                'invoice_number' => $invoiceNumber,
                'subtotal' => $subtotal,
                'discount_amount' => $discountTotal,
                'grand_total' => $grandTotal,
                'payment_method' => $paymentMethod->value,
            ]);

            return $sale->load(['customer', 'cashier', 'items', 'payment']);
        });
    }

    private function findOrCreateDraft(User $actor, string $idempotencyKey): Sale
    {
        $sale = Sale::query()
            ->where('idempotency_key', $idempotencyKey)
            ->lockForUpdate()
            ->first();

        if ($sale === null) {
            $sale = Sale::query()->create([
                'idempotency_key' => $idempotencyKey,
                'cashier_id' => $actor->getKey(),
                'status' => SaleStatus::Draft,
            ]);
        }

        if ((int) $sale->cashier_id !== (int) $actor->getKey()) {
            abort(403);
        }

        return $sale;
    }

    private function assertEditableDraft(Sale $sale, User $actor): void
    {
        if ($sale->status === SaleStatus::Completed) {
            throw ValidationException::withMessages(['sale' => 'Transaksi ini sudah selesai.']);
        }

        if ($sale->status !== SaleStatus::Draft) {
            throw ValidationException::withMessages(['sale' => 'Transaksi yang dibatalkan tidak dapat diubah.']);
        }

        if ((int) $sale->cashier_id !== (int) $actor->getKey()) {
            abort(403);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function applyDraftPayload(Sale $sale, array $payload, User $actor, CarbonInterface $asOf): void
    {
        $rows = $payload['items'] ?? null;

        if (! is_array($rows) || $rows === [] || count($rows) > 100) {
            throw ValidationException::withMessages(['cart' => 'Keranjang harus berisi antara satu sampai 100 barang.']);
        }

        $canDiscount = $actor->can(Ability::ManageInventory->value);
        $preparedItems = [];
        $seenIds = [];
        $subtotal = 0;
        $itemDiscountTotal = 0;

        foreach ($rows as $row) {
            if (! is_array($row)) {
                throw ValidationException::withMessages(['cart' => 'Data keranjang tidak valid.']);
            }

            $inventoryId = $this->positiveInteger($row['inventory_item_id'] ?? null, 'cart');
            $quantity = $this->positiveInteger($row['quantity'] ?? 1, 'cart');
            $discount = $this->nonNegativeInteger($row['discount_amount'] ?? 0, 'discount');

            if (isset($seenIds[$inventoryId])) {
                throw ValidationException::withMessages(['cart' => 'Barang yang sama tidak boleh muncul dua kali dalam transaksi.']);
            }

            $seenIds[$inventoryId] = true;
            $item = InventoryItem::query()
                ->with(['category', 'goldPurity'])
                ->find($inventoryId);

            if ($item === null || ! $item->is_active || $item->quantity < $quantity) {
                $availableText = $item !== null ? " (stok tersedia: {$item->quantity} {$item->unit->label()})" : '';
                throw ValidationException::withMessages(['cart' => "Barang tidak ditemukan, nonaktif, atau stok tidak mencukupi{$availableText}."]);
            }

            if ($discount > 0 && ! $canDiscount) {
                throw ValidationException::withMessages(['discount' => 'Diskon hanya dapat diberikan pemilik atau admin.']);
            }

            $price = $this->priceFor($item, $asOf);
            $grossLine = $price['unit_price'] * $quantity;

            if ($discount > $grossLine) {
                throw ValidationException::withMessages(['discount' => "Diskon untuk {$item->sku} melebihi harga barang."]);
            }

            $subtotal = $this->addMoney($subtotal, $grossLine, 'subtotal');
            $itemDiscountTotal = $this->addMoney($itemDiscountTotal, $discount, 'discount');
            $preparedItems[] = [$item, $price, $quantity, $discount];
        }

        $orderDiscount = $this->nonNegativeInteger($payload['order_discount_amount'] ?? 0, 'orderDiscount');

        if ($orderDiscount > 0 && ! $canDiscount) {
            throw ValidationException::withMessages(['orderDiscount' => 'Diskon hanya dapat diberikan pemilik atau admin.']);
        }

        if ($orderDiscount > $subtotal - $itemDiscountTotal) {
            throw ValidationException::withMessages(['orderDiscount' => 'Diskon transaksi tidak boleh melebihi subtotal setelah diskon barang.']);
        }

        $discountTotal = $this->addMoney($itemDiscountTotal, $orderDiscount, 'discount');
        $customerId = $this->nullablePositiveInteger($payload['customer_id'] ?? null, 'customerId');
        $customer = $customerId === null
            ? null
            : Customer::query()->whereKey($customerId)->lockForUpdate()->first();

        if ($customerId !== null && $customer === null) {
            throw ValidationException::withMessages(['customerId' => 'Pelanggan tidak ditemukan.']);
        }

        $guestName = trim((string) ($payload['customer_name'] ?? ''));
        $guestPhone = trim((string) ($payload['customer_phone'] ?? ''));
        $notes = trim((string) ($payload['notes'] ?? ''));

        if (mb_strlen($guestName) > 160 || mb_strlen($guestPhone) > 40 || mb_strlen($notes) > 2000) {
            throw ValidationException::withMessages(['customerName' => 'Data pelanggan atau catatan melebihi batas karakter.']);
        }

        $sale->forceFill([
            'customer_id' => $customer?->getKey(),
            'customer_name_snapshot' => $customer !== null ? $customer->name : ($guestName !== '' ? $guestName : null),
            'customer_phone_snapshot' => $customer !== null ? $customer->phone : ($guestPhone !== '' ? $guestPhone : null),
            'subtotal' => $subtotal,
            'discount_amount' => $discountTotal,
            'order_discount_amount' => $orderDiscount,
            'grand_total' => $subtotal - $discountTotal,
            'notes' => $notes !== '' ? $notes : null,
        ])->save();

        $sale->items()->delete();

        foreach ($preparedItems as [$item, $price, $quantity, $discount]) {
            $sale->items()->create([
                'inventory_item_id' => $item->getKey(),
                'sku_snapshot' => $item->sku,
                'item_name_snapshot' => $item->name,
                'category_snapshot' => $item->category->name,
                'gold_purity_snapshot' => $item->goldPurity->name,
                'weight_grams_snapshot' => (string) $item->weight_grams,
                'quantity' => $quantity,
                'unit_snapshot' => $item->unit->value,
                'purchase_cost_snapshot' => $item->purchase_cost,
                'pricing_type_snapshot' => $item->pricing_type->value,
                'gold_price_per_gram_snapshot' => $price['gold_price_per_gram'],
                'making_fee_snapshot' => $item->making_fee,
                'unit_price' => $price['unit_price'],
                'discount_amount' => $discount,
                'subtotal' => ($price['unit_price'] * $quantity) - $discount,
            ]);
        }
    }

    /** @return array{unit_price: int, gold_price_per_gram: int|null} */
    private function priceFor(InventoryItem $item, CarbonInterface $asOf): array
    {
        if ($item->pricing_type === InventoryPricingType::Fixed) {
            if ($item->fixed_selling_price === null) {
                throw ValidationException::withMessages(['price' => "Harga tetap {$item->sku} belum diatur."]);
            }

            return [
                'unit_price' => $item->fixed_selling_price,
                'gold_price_per_gram' => null,
            ];
        }

        $goldPrice = GoldPrice::latestEffectiveFor($item->gold_purity_id, $asOf);

        if ($goldPrice === null && $item->total_selling_price_override === null) {
            throw ValidationException::withMessages(['price' => "Harga emas aktif untuk {$item->goldPurity->name} belum tersedia."]);
        }

        try {
            return [
                'unit_price' => $this->pricingService->weightBasedPrice(
                    (string) $item->weight_grams,
                    $goldPrice->selling_price_per_gram ?? 0,
                    $item->making_fee,
                    $item->total_selling_price_override,
                ),
                'gold_price_per_gram' => $goldPrice?->selling_price_per_gram,
            ];
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages(['price' => "Harga jual {$item->sku} tidak valid."]);
        }
    }

    private function validateIdempotencyKey(string $idempotencyKey): void
    {
        if (! Str::isUuid($idempotencyKey)) {
            throw ValidationException::withMessages(['sale' => 'Identitas transaksi tidak valid. Muat ulang halaman POS.']);
        }
    }

    private function positiveInteger(mixed $value, string $field): int
    {
        $integer = $this->nonNegativeInteger($value, $field);

        if ($integer <= 0) {
            throw ValidationException::withMessages([$field => 'Nilai harus lebih besar dari nol.']);
        }

        return $integer;
    }

    private function nullablePositiveInteger(mixed $value, string $field): ?int
    {
        return $value === null || $value === '' ? null : $this->positiveInteger($value, $field);
    }

    private function nonNegativeInteger(mixed $value, string $field): int
    {
        if (is_int($value) && $value >= 0) {
            return $value;
        }

        if (! is_string($value) || ! ctype_digit($value) || strlen(ltrim($value, '0')) > strlen((string) PHP_INT_MAX)) {
            throw ValidationException::withMessages([$field => 'Nilai harus berupa Rupiah bulat yang tidak negatif.']);
        }

        $integer = (int) $value;

        if ($integer < 0 || (string) $integer !== ltrim($value, '0') && trim($value, '0') !== '') {
            throw ValidationException::withMessages([$field => 'Nilai Rupiah melebihi batas yang didukung.']);
        }

        return $integer;
    }

    private function addMoney(int $total, int $amount, string $field): int
    {
        if ($amount > PHP_INT_MAX - $total) {
            throw ValidationException::withMessages([$field => 'Total transaksi melebihi batas nilai yang didukung.']);
        }

        return $total + $amount;
    }

    private function isIdempotencyCollision(QueryException $exception): bool
    {
        $message = strtolower($exception->getMessage());

        return str_contains($message, 'sales.idempotency_key')
            || str_contains($message, 'sales_idempotency_key_unique');
    }
}
