<?php

namespace App\Livewire\Buybacks;

use App\Enums\Ability;
use App\Enums\PaymentMethod;
use App\Models\Buyback;
use App\Models\Customer;
use App\Models\GoldPurity;
use App\Services\BuybackService;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Title('Jual emas (Buyback)')]
class Index extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $search = '';

    public string $paymentMethodFilter = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    public bool $showCreateModal = false;

    public bool $showDetailModal = false;

    public bool $showReceiptModal = false;

    public ?int $selectedBuybackId = null;

    public ?int $previewBuybackId = null;

    public string $previewBuybackNumber = '';

    public string $customerId = '';

    public string $sellerName = '';

    public string $sellerPhone = '';

    public string $sellerIdentityNumber = '';

    public string $itemName = '';

    public string $goldPurityId = '';

    public string $weightGrams = '';

    public string $pricePerGram = '';

    public string $paymentMethod = 'cash';

    public string $referenceNumber = '';

    public string $transactionDate = '';

    public string $notes = '';

    public ?TemporaryUploadedFile $proofFile = null;

    public function mount(): void
    {
        $this->authorize(Ability::ManageBuybacks->value);
        $this->transactionDate = now()->format('Y-m-d\TH:i');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedPaymentMethodFilter(): void
    {
        $this->resetPage();
    }

    public function updatedDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatedDateTo(): void
    {
        $this->resetPage();
    }

    public function updatedCustomerId(string $value): void
    {
        if ($value === '') {
            return;
        }

        $customer = Customer::query()->find((int) $value);

        if ($customer !== null) {
            $this->sellerName = $customer->name;
            $this->sellerPhone = $customer->phone ?? '';
        }
    }

    public function clearFilters(): void
    {
        $this->authorize(Ability::ManageBuybacks->value);
        $this->reset('search', 'paymentMethodFilter', 'dateFrom', 'dateTo');
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->authorize(Ability::ManageBuybacks->value);
        $this->resetValidation();
        $this->reset([
            'customerId',
            'sellerName',
            'sellerPhone',
            'sellerIdentityNumber',
            'itemName',
            'goldPurityId',
            'weightGrams',
            'pricePerGram',
            'referenceNumber',
            'notes',
            'proofFile',
        ]);
        $this->paymentMethod = PaymentMethod::Cash->value;
        $this->transactionDate = now()->format('Y-m-d\TH:i');
        $this->showCreateModal = true;
    }

    public function openDetailModal(int $buybackId): void
    {
        $this->authorize(Ability::ManageBuybacks->value);
        $this->selectedBuybackId = $buybackId;
        $this->showDetailModal = true;
    }

    public function closeDetailModal(): void
    {
        $this->showDetailModal = false;
        $this->selectedBuybackId = null;
    }

    public function save(BuybackService $buybackService): void
    {
        $this->authorize(Ability::ManageBuybacks->value);

        $validated = $this->validate([
            'customerId' => ['nullable', 'integer', Rule::exists('customers', 'id')],
            'sellerName' => ['required', 'string', 'max:160'],
            'sellerPhone' => ['nullable', 'string', 'max:40'],
            'sellerIdentityNumber' => ['nullable', 'string', 'max:64'],
            'itemName' => ['required', 'string', 'max:160'],
            'goldPurityId' => ['required', 'integer', Rule::exists('gold_purities', 'id')],
            'weightGrams' => ['required', 'regex:/^\d{1,7}(?:[.,]\d{1,3})?$/'],
            'pricePerGram' => ['required', 'integer', 'min:1', 'max:9999999999'],
            'paymentMethod' => ['required', Rule::in(array_map(fn (PaymentMethod $method): string => $method->value, PaymentMethod::cases()))],
            'referenceNumber' => ['nullable', 'string', 'max:120'],
            'transactionDate' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'proofFile' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'sellerName.required' => 'Nama penjual wajib diisi.',
            'itemName.required' => 'Nama atau jenis emas wajib diisi.',
            'goldPurityId.required' => 'Pilih kadar emas.',
            'weightGrams.required' => 'Berat emas wajib diisi.',
            'weightGrams.regex' => 'Masukkan berat valid dalam gram (maksimal 3 angka di belakang koma).',
            'pricePerGram.required' => 'Harga beli per gram wajib diisi.',
            'pricePerGram.integer' => 'Harga beli per gram harus berupa angka bulat Rupiah.',
            'pricePerGram.min' => 'Harga beli per gram minimal Rp1.',
            'proofFile.required' => 'Bukti jual wajib dilampirkan.',
            'proofFile.mimes' => 'Format bukti jual harus JPG, PNG, WEBP, atau PDF.',
            'proofFile.max' => 'Ukuran file bukti jual maksimal 5 MB.',
        ]);

        /** @var TemporaryUploadedFile $proofFile */
        $proofFile = $this->proofFile;

        $buyback = $buybackService->record([
            'customer_id' => $validated['customerId'] !== null && $validated['customerId'] !== '' ? (int) $validated['customerId'] : null,
            'seller_name' => $validated['sellerName'],
            'seller_phone' => $validated['sellerPhone'],
            'seller_identity_number' => $validated['sellerIdentityNumber'],
            'item_name' => $validated['itemName'],
            'gold_purity_id' => (int) $validated['goldPurityId'],
            'weight_grams' => $validated['weightGrams'],
            'price_per_gram' => (int) $validated['pricePerGram'],
            'payment_method' => $validated['paymentMethod'],
            'reference_number' => $validated['referenceNumber'],
            'transaction_date' => CarbonImmutable::parse((string) $validated['transactionDate']),
            'notes' => $validated['notes'],
        ], $proofFile, auth()->user());

        $this->showCreateModal = false;
        $this->reset('proofFile');
        $this->resetPage();
        $this->previewBuybackId = $buyback->id;
        $this->previewBuybackNumber = $buyback->buyback_number;
        $this->showReceiptModal = true;

        Flux::toast(
            heading: 'Buyback tercatat',
            text: "Transaksi {$buyback->buyback_number} berhasil disimpan bersama bukti jual.",
            variant: 'success',
        );
    }

    public function openReceiptPreview(int $buybackId): void
    {
        $this->authorize(Ability::ManageBuybacks->value);
        $buyback = Buyback::query()->findOrFail($buybackId);
        $this->previewBuybackId = $buyback->id;
        $this->previewBuybackNumber = $buyback->buyback_number;
        $this->showReceiptModal = true;
    }

    public function closeReceiptPreview(): void
    {
        $this->authorize(Ability::ManageBuybacks->value);
        $this->showReceiptModal = false;
        $this->previewBuybackId = null;
        $this->previewBuybackNumber = '';
    }

    public function render(BuybackService $buybackService): View
    {
        $this->authorize(Ability::ManageBuybacks->value);

        $search = trim($this->search);
        $paymentMethod = PaymentMethod::tryFrom($this->paymentMethodFilter);
        $dateFrom = $this->validDate($this->dateFrom);
        $dateTo = $this->validDate($this->dateTo);

        $filteredQuery = Buyback::query()
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('buyback_number', 'like', "%{$search}%")
                        ->orWhere('seller_name', 'like', "%{$search}%")
                        ->orWhere('seller_phone', 'like', "%{$search}%")
                        ->orWhere('item_name', 'like', "%{$search}%");
                });
            })
            ->when($paymentMethod !== null, fn (Builder $query) => $query->where('payment_method', $paymentMethod->value))
            ->when($dateFrom !== null, fn (Builder $query) => $query->whereDate('transaction_date', '>=', $dateFrom))
            ->when($dateTo !== null, fn (Builder $query) => $query->whereDate('transaction_date', '<=', $dateTo));

        $summaryCount = (clone $filteredQuery)->count();
        $summaryWeight = (float) (clone $filteredQuery)->sum('weight_grams');
        $summaryAmount = (int) (clone $filteredQuery)->sum('total_amount');

        $estimatedTotal = null;
        if (trim($this->weightGrams) !== '' && is_numeric($this->pricePerGram) && (int) $this->pricePerGram > 0) {
            try {
                $estimatedTotal = $buybackService->calculateTotal($this->weightGrams, (int) $this->pricePerGram);
            } catch (InvalidArgumentException) {
                $estimatedTotal = null;
            }
        }

        $selectedBuyback = $this->selectedBuybackId !== null
            ? Buyback::query()
                ->with(['customer:id,name,customer_code', 'goldPurity:id,name', 'handler:id,name'])
                ->find($this->selectedBuybackId)
            : null;

        return view('livewire.buybacks.index', [
            'buybacks' => $filteredQuery
                ->with(['handler:id,name', 'customer:id,name,customer_code'])
                ->orderByDesc('transaction_date')
                ->orderByDesc('id')
                ->paginate(15),
            'summaryCount' => $summaryCount,
            'summaryWeight' => number_format($summaryWeight, 3, ',', '.'),
            'summaryAmount' => $summaryAmount,
            'estimatedTotal' => $estimatedTotal,
            'selectedBuyback' => $selectedBuyback,
            'purities' => GoldPurity::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'customers' => Customer::query()->orderBy('name')->limit(100)->get(['id', 'name', 'customer_code', 'phone']),
            'paymentMethods' => PaymentMethod::cases(),
        ]);
    }

    private function validDate(string $value): ?string
    {
        if ($value === '') {
            return null;
        }

        try {
            return CarbonImmutable::createFromFormat('!Y-m-d', $value)?->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }
}
