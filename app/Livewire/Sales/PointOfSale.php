<?php

namespace App\Livewire\Sales;

use App\Enums\Ability;
use App\Enums\InventoryStatus;
use App\Enums\PaymentMethod;
use App\Models\Category;
use App\Models\Customer;
use App\Models\GoldPurity;
use App\Models\InventoryItem;
use App\Services\CustomerService;
use App\Services\InventoryService;
use App\Services\SalesService;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Point of Sale')]
class PointOfSale extends Component
{
    use WithPagination;

    public string $search = '';

    public string $identifier = '';

    public string $categoryFilter = '';

    public string $purityFilter = '';

    /** @var array<int|string, array{discount_amount: string}> */
    public array $cart = [];

    public string $customerSearch = '';

    public string $customerId = '';

    public string $customerName = '';

    public string $customerPhone = '';

    public string $notes = '';

    public string $orderDiscountAmount = '0';

    public string $paymentMethod = 'cash';

    public string $paymentAmount = '';

    public string $referenceNumber = '';

    public bool $showCheckout = false;

    public bool $showQrScanner = false;

    public bool $showQuickCustomer = false;

    public string $quickCustomerName = '';

    public string $quickCustomerPhone = '';

    public ?int $completedSaleId = null;

    public string $completedInvoiceNumber = '';

    #[Locked]
    public string $idempotencyKey = '';

    public function mount(): void
    {
        $this->authorize('create-sales');
        $this->authorize('record-payments');
        $this->idempotencyKey = (string) Str::uuid();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatedPurityFilter(): void
    {
        $this->resetPage();
    }

    public function openQrScanner(): void
    {
        $this->authorize('create-sales');
        $this->showQrScanner = true;
    }

    public function closeQrScanner(): void
    {
        $this->authorize('create-sales');
        $this->showQrScanner = false;
    }

    public function addByIdentifier(): void
    {
        $this->authorize('create-sales');
        $identifier = trim($this->identifier);

        if ($identifier === '') {
            $this->addError('identifier', 'Masukkan SKU atau token QR barang.');

            return;
        }

        $item = InventoryItem::query()
            ->select(['id'])
            ->where('status', InventoryStatus::Available->value)
            ->where(function (Builder $query) use ($identifier): void {
                $query->where('sku', $identifier)->orWhere('qr_token', $identifier);
            })
            ->first();

        if ($item === null) {
            $this->addError('identifier', 'Barang tidak ditemukan atau sudah tidak tersedia.');

            return;
        }

        $this->addItem($item->id);
        $this->identifier = '';
    }

    public function addItem(int $id): void
    {
        $this->authorize('create-sales');
        $item = InventoryItem::query()
            ->select(['id'])
            ->whereKey($id)
            ->where('status', InventoryStatus::Available->value)
            ->firstOrFail();

        if (array_key_exists($item->id, $this->cart)) {
            $this->addError('cart', 'Barang tersebut sudah ada di keranjang.');

            return;
        }

        $this->resetValidation(['identifier', 'cart']);
        $this->cart[$item->id] = ['discount_amount' => '0'];
    }

    public function removeItem(int $id): void
    {
        $this->authorize('create-sales');
        unset($this->cart[$id]);
        unset($this->cart[(string) $id]);
    }

    public function selectCustomer(int $id): void
    {
        $this->authorizeCustomerLookup();
        $customer = Customer::query()
            ->select(['id', 'customer_code', 'name', 'phone'])
            ->findOrFail($id);

        $this->customerId = (string) $customer->id;
        $this->customerName = $customer->name;
        $this->customerPhone = $customer->phone ?? '';
        $this->customerSearch = '';
        $this->resetValidation('customerId');
    }

    public function clearCustomer(): void
    {
        $this->authorize('create-sales');
        $this->customerId = '';
        $this->customerName = '';
        $this->customerPhone = '';
    }

    public function openQuickCustomerForm(): void
    {
        $this->authorize('create-sales');
        $this->reset('quickCustomerName', 'quickCustomerPhone');
        $this->resetValidation(['quickCustomerName', 'quickCustomerPhone']);
        $this->showQuickCustomer = true;
    }

    public function createQuickCustomer(CustomerService $customerService): void
    {
        $this->authorize('create-sales');
        $validated = $this->validate([
            'quickCustomerName' => ['required', 'string', 'max:160'],
            'quickCustomerPhone' => ['nullable', 'string', 'max:40'],
        ]);

        $customer = $customerService->create([
            'name' => trim($validated['quickCustomerName']),
            'phone' => trim((string) ($validated['quickCustomerPhone'] ?? '')) ?: null,
        ], auth()->user());

        $this->customerId = (string) $customer->id;
        $this->customerName = $customer->name;
        $this->customerPhone = $customer->phone ?? '';
        $this->showQuickCustomer = false;
        $this->reset('quickCustomerName', 'quickCustomerPhone');
        Flux::toast(variant: 'success', text: 'Pelanggan berhasil dibuat dan dipilih.');
    }

    public function saveDraft(SalesService $salesService): void
    {
        $this->authorize('create-sales');
        $this->resetValidation();

        $sale = $salesService->saveDraft(auth()->user(), $this->idempotencyKey, $this->draftPayload());

        Flux::toast(variant: 'success', text: "Draft transaksi #{$sale->id} tersimpan. Stok belum dikurangi.");
    }

    public function resumeDraft(int $id, SalesService $salesService): void
    {
        $this->authorize('create-sales');
        $sale = $salesService->draftFor(auth()->user(), $id);

        $this->idempotencyKey = $sale->idempotency_key;
        $this->cart = [];

        foreach ($sale->items as $item) {
            $this->cart[$item->inventory_item_id] = [
                'discount_amount' => (string) $item->discount_amount,
            ];
        }

        $this->customerId = (string) ($sale->customer_id ?? '');
        $this->customerName = $sale->customer_name_snapshot ?? '';
        $this->customerPhone = $sale->customer_phone_snapshot ?? '';
        $this->orderDiscountAmount = (string) $sale->order_discount_amount;
        $this->notes = $sale->notes ?? '';
        $this->paymentAmount = '';
        $this->paymentMethod = PaymentMethod::Cash->value;
        $this->referenceNumber = '';
        $this->completedSaleId = null;
        $this->completedInvoiceNumber = '';
        Flux::toast(variant: 'success', text: 'Draft dimuat kembali. Harga akan dihitung ulang saat checkout.');
    }

    public function discardDraft(int $id, SalesService $salesService): void
    {
        $this->authorize('create-sales');
        $this->resetValidation();
        $key = $salesService->discardDraft(auth()->user(), $id);

        if ($key === $this->idempotencyKey) {
            $this->startNewTransaction();
        }

        Flux::toast(variant: 'success', text: 'Draft berhasil dihapus.');
    }

    public function startCheckout(SalesService $salesService): void
    {
        $this->authorize('create-sales');
        $this->authorize('record-payments');
        $this->resetValidation();

        $sale = $salesService->saveDraft(auth()->user(), $this->idempotencyKey, $this->draftPayload());
        $this->paymentAmount = (string) $sale->grand_total;
        $this->showCheckout = true;
    }

    public function refreshPaymentAmount(SalesService $salesService): void
    {
        $this->authorize('create-sales');
        $sale = $salesService->saveDraft(auth()->user(), $this->idempotencyKey, $this->draftPayload());
        $this->paymentAmount = (string) $sale->grand_total;
    }

    public function completeSale(SalesService $salesService): void
    {
        $this->authorize('create-sales');
        $this->authorize('record-payments');
        $validated = $this->validate([
            'paymentMethod' => ['required', Rule::in(array_map(static fn (PaymentMethod $method): string => $method->value, PaymentMethod::cases()))],
            'paymentAmount' => ['required', 'integer', 'min:0'],
            'referenceNumber' => ['nullable', 'string', 'max:120'],
        ]);

        $sale = $salesService->complete(
            auth()->user(),
            $this->idempotencyKey,
            $this->draftPayload(),
            PaymentMethod::from($validated['paymentMethod']),
            (int) $validated['paymentAmount'],
            trim((string) ($validated['referenceNumber'] ?? '')) ?: null,
        );

        $this->completedSaleId = $sale->id;
        $this->completedInvoiceNumber = (string) $sale->invoice_number;
        $this->showCheckout = false;
        $this->reset('cart', 'customerId', 'customerName', 'customerPhone', 'notes', 'orderDiscountAmount', 'paymentAmount', 'referenceNumber');
        $this->paymentMethod = PaymentMethod::Cash->value;
        $this->idempotencyKey = (string) Str::uuid();
        Flux::toast(variant: 'success', text: "Transaksi {$this->completedInvoiceNumber} berhasil disimpan.");
    }

    public function startNewTransaction(): void
    {
        $this->authorize('create-sales');
        $this->reset('cart', 'customerId', 'customerName', 'customerPhone', 'notes', 'orderDiscountAmount', 'paymentAmount', 'referenceNumber');
        $this->resetValidation();
        $this->paymentMethod = PaymentMethod::Cash->value;
        $this->completedSaleId = null;
        $this->completedInvoiceNumber = '';
        $this->showCheckout = false;
        $this->idempotencyKey = (string) Str::uuid();
    }

    public function closeCheckout(): void
    {
        $this->authorize('create-sales');
        $this->showCheckout = false;
        $this->resetValidation();
    }

    public function closeQuickCustomerForm(): void
    {
        $this->authorize('create-sales');
        $this->showQuickCustomer = false;
        $this->reset('quickCustomerName', 'quickCustomerPhone');
        $this->resetValidation();
    }

    public function render(): View
    {
        $inventoryService = app(InventoryService::class);
        $salesService = app(SalesService::class);
        $this->authorize('create-sales');
        $this->authorize('record-payments');
        $search = trim($this->search);
        $categoryId = ctype_digit($this->categoryFilter) ? (int) $this->categoryFilter : null;
        $purityId = ctype_digit($this->purityFilter) ? (int) $this->purityFilter : null;

        $products = InventoryItem::query()
            ->select([
                'id', 'sku', 'name', 'category_id', 'gold_purity_id', 'supplier_id', 'weight_grams',
                'pricing_type', 'fixed_selling_price', 'total_selling_price_override', 'making_fee', 'image_path',
                'status', 'received_at',
            ])
            ->with(['category:id,name', 'goldPurity:id,name,karat'])
            ->where('status', InventoryStatus::Available->value)
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('sku', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->when($categoryId !== null, fn (Builder $query) => $query->where('category_id', $categoryId))
            ->when($purityId !== null, fn (Builder $query) => $query->where('gold_purity_id', $purityId))
            ->orderBy('name')
            ->paginate(10);

        $products->getCollection()->each(function (InventoryItem $item) use ($inventoryService): void {
            $item->setAttribute('current_selling_price', $inventoryService->sellingPriceFor($item));
        });

        $cartIds = array_map('intval', array_keys($this->cart));
        $cartItems = InventoryItem::query()
            ->select([
                'id', 'sku', 'name', 'category_id', 'gold_purity_id', 'weight_grams',
                'pricing_type', 'fixed_selling_price', 'total_selling_price_override', 'making_fee', 'image_path',
                'status',
            ])
            ->with(['category:id,name', 'goldPurity:id,name,karat'])
            ->whereIn('id', $cartIds)
            ->get()
            ->keyBy('id');

        $subtotal = 0;
        $itemDiscountTotal = 0;
        $cartRows = [];

        foreach ($this->cart as $id => $line) {
            $item = $cartItems->get((int) $id);

            if (! $item instanceof InventoryItem) {
                continue;
            }

            $price = $inventoryService->sellingPriceFor($item);
            $discount = $this->previewAmount($line['discount_amount']);

            if ($price !== null) {
                $subtotal = min(PHP_INT_MAX, $subtotal + $price);
                $itemDiscountTotal = min(PHP_INT_MAX, $itemDiscountTotal + min($discount, $price));
            }

            $item->setAttribute('current_selling_price', $price);
            $item->setAttribute('cart_discount_amount', (string) $discount);
            $cartRows[] = $item;
        }

        $orderDiscount = auth()->user()->can(Ability::ManageInventory->value)
            ? min($this->previewAmount($this->orderDiscountAmount), max(0, $subtotal - $itemDiscountTotal))
            : 0;
        $estimatedTotal = max(0, $subtotal - $itemDiscountTotal - $orderDiscount);
        $customerMatches = collect();
        $customerSearch = trim($this->customerSearch);

        if ($customerSearch !== '' && $this->customerId === '') {
            $customerMatches = Customer::query()
                ->select(['id', 'customer_code', 'name', 'phone'])
                ->where(function (Builder $query) use ($customerSearch): void {
                    $query->where('name', 'like', "%{$customerSearch}%")
                        ->orWhere('phone', 'like', "%{$customerSearch}%")
                        ->orWhere('customer_code', 'like', "%{$customerSearch}%");
                })
                ->orderBy('name')
                ->limit(6)
                ->get();
        }

        return view('livewire.sales.point-of-sale', [
            'products' => $products,
            'cartRows' => $cartRows,
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            'purities' => GoldPurity::query()->where('is_active', true)->orderByDesc('karat')->orderBy('name')->get(),
            'paymentMethods' => PaymentMethod::cases(),
            'drafts' => $salesService->draftsFor(auth()->user()),
            'customerMatches' => $customerMatches,
            'canDiscount' => auth()->user()->can(Ability::ManageInventory->value),
            'subtotal' => $subtotal,
            'itemDiscountTotal' => $itemDiscountTotal,
            'orderDiscountPreview' => $orderDiscount,
            'estimatedTotal' => $estimatedTotal,
        ]);
    }

    /** @return array<string, mixed> */
    private function draftPayload(): array
    {
        $items = [];

        foreach ($this->cart as $id => $line) {
            $items[] = [
                'inventory_item_id' => (int) $id,
                'discount_amount' => $line['discount_amount'],
            ];
        }

        return [
            'items' => $items,
            'customer_id' => $this->customerId,
            'customer_name' => $this->customerName,
            'customer_phone' => $this->customerPhone,
            'order_discount_amount' => $this->orderDiscountAmount,
            'notes' => $this->notes,
        ];
    }

    private function authorizeCustomerLookup(): void
    {
        if (
            ! auth()->user()->can(Ability::ManageCustomers->value)
            && ! auth()->user()->can(Ability::ManageBasicCustomers->value)
        ) {
            abort(403);
        }
    }

    private function previewAmount(string $amount): int
    {
        if (! ctype_digit($amount) || strlen(ltrim($amount, '0')) > strlen((string) PHP_INT_MAX)) {
            return 0;
        }

        return (int) $amount;
    }
}
