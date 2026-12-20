<?php

namespace App\Livewire\Inventory;

use App\Enums\Ability;
use App\Enums\InventoryPricingType;
use App\Enums\InventoryStatus;
use App\Enums\InventoryUnit;
use App\Models\Category;
use App\Models\GoldPurity;
use App\Models\InventoryItem;
use App\Models\Supplier;
use App\Services\InventoryService;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Title('Inventaris')]
class Index extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $search = '';

    public string $categoryFilter = '';

    public string $purityFilter = '';

    public string $supplierFilter = '';

    public string $statusFilter = '';

    public string $receivedFrom = '';

    public string $receivedTo = '';

    /** @var array<int, int|string> */
    public array $selectedIds = [];

    public bool $selectMode = false;

    public bool $showLabelPreviewModal = false;

    public string $labelPreviewUrl = '';

    public bool $showModal = false;

    public bool $showStatusModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingId = null;

    public ?int $statusItemId = null;

    public ?int $deletingId = null;

    public string $editStatus = '';

    public string $editStatusReason = '';

    public string $statusReason = '';

    public string $newStatus = '';

    public string $name = '';

    public string $categoryId = '';

    public string $goldPurityId = '';

    public string $supplierId = '';

    public string $weightGrams = '';

    public string $quantity = '1';

    public string $unit = 'pcs';

    public bool $isActive = true;

    public string $stockCorrectionReason = '';

    public ?string $purchaseCost = null;

    public string $pricingType = 'per_gram';

    public ?string $fixedSellingPrice = null;

    public ?string $totalSellingPriceOverride = null;

    public string $makingFee = '0';

    public string $receivedAt = '';

    public string $notes = '';

    public ?TemporaryUploadedFile $image = null;

    public bool $removeImage = false;

    public function mount(): void
    {
        $this->authorize('manage-inventory');
        $this->receivedAt = now()->format('Y-m-d\TH:i');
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

    public function updatedSupplierFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedReceivedFrom(): void
    {
        $this->resetPage();
    }

    public function updatedReceivedTo(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->authorize('manage-inventory');
        $this->reset('search', 'categoryFilter', 'purityFilter', 'supplierFilter', 'statusFilter', 'receivedFrom', 'receivedTo');
        $this->resetPage();
    }

    public function toggleSelectMode(): void
    {
        $this->authorize('print-qr-labels');
        $this->selectMode = ! $this->selectMode;

        if (! $this->selectMode) {
            $this->selectedIds = [];
            $this->showLabelPreviewModal = false;
            $this->labelPreviewUrl = '';
        }
    }

    public function openLabelPreview(): void
    {
        $this->authorize('print-qr-labels');
        $validated = $this->validate([
            'selectedIds' => ['required', 'array', 'min:1', 'max:100'],
            'selectedIds.*' => ['required', 'integer', 'distinct', 'min:1'],
        ], [
            'selectedIds.required' => 'Pilih minimal satu barang untuk dicetak.',
            'selectedIds.min' => 'Pilih minimal satu barang untuk dicetak.',
        ]);

        $this->labelPreviewUrl = route('inventory.labels.batch', ['ids' => $validated['selectedIds']]);
        $this->showLabelPreviewModal = true;
    }

    public function closeLabelPreview(): void
    {
        $this->showLabelPreviewModal = false;
        $this->labelPreviewUrl = '';
    }

    public function printSelectedLabels(): RedirectResponse
    {
        $this->authorize('print-qr-labels');
        $validated = $this->validate([
            'selectedIds' => ['required', 'array', 'min:1', 'max:100'],
            'selectedIds.*' => ['required', 'integer', 'distinct', 'min:1'],
        ]);

        return redirect()->route('inventory.labels.batch', ['ids' => $validated['selectedIds']]);
    }

    public function create(): void
    {
        $this->authorize('manage-inventory');
        $this->resetForm();
        $this->resetValidation();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $this->authorize('manage-inventory');
        $item = InventoryItem::query()->findOrFail($id);

        $this->editingId = $item->id;
        $this->name = $item->name;
        $this->categoryId = (string) $item->category_id;
        $this->goldPurityId = (string) $item->gold_purity_id;
        $this->supplierId = (string) ($item->supplier_id ?? '');
        $this->weightGrams = (string) $item->weight_grams;
        $this->quantity = (string) $item->quantity;
        $this->unit = $item->unit->value;
        $this->isActive = (bool) $item->is_active;
        $this->stockCorrectionReason = '';
        $this->purchaseCost = auth()->user()->can(Ability::ViewPurchaseCosts->value)
            ? (string) ($item->purchase_cost ?? '')
            : null;
        $this->pricingType = $item->pricing_type->value;
        $this->fixedSellingPrice = $item->fixed_selling_price === null ? null : (string) $item->fixed_selling_price;
        $this->totalSellingPriceOverride = $item->total_selling_price_override === null ? null : (string) $item->total_selling_price_override;
        $this->makingFee = (string) $item->making_fee;
        $this->receivedAt = $item->received_at->format('Y-m-d\TH:i');
        $this->notes = $item->notes ?? '';
        $this->editStatus = $item->status->value;
        $this->editStatusReason = '';
        $this->removeImage = false;
        $this->image = null;
        $this->resetValidation();
        $this->showModal = true;
    }

    public function save(InventoryService $inventoryService): void
    {
        $this->authorize('manage-inventory');
        $currentItem = $this->editingId === null ? null : InventoryItem::query()->findOrFail($this->editingId);
        $canViewCosts = auth()->user()->can(Ability::ViewPurchaseCosts->value);
        $qtyChanged = $currentItem !== null && (int) $this->quantity !== (int) $currentItem->quantity;

        $rules = [
            'name' => ['required', 'string', 'max:160'],
            'categoryId' => ['required', 'integer', $this->activeReferenceRule('categories', $currentItem?->category_id)],
            'goldPurityId' => ['required', 'integer', $this->activeReferenceRule('gold_purities', $currentItem?->gold_purity_id)],
            'supplierId' => ['nullable', 'integer', $this->activeReferenceRule('suppliers', $currentItem?->supplier_id)],
            'weightGrams' => ['required', 'numeric', 'gt:0', 'decimal:0,3'],
            'quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'unit' => ['required', Rule::in(InventoryUnit::values())],
            'isActive' => ['boolean'],
            'stockCorrectionReason' => ['nullable', 'string', 'max:1000'],
            'purchaseCost' => $canViewCosts ? ['nullable', 'integer', 'min:0'] : ['nullable'],
            'pricingType' => ['required', Rule::in(array_map(static fn (InventoryPricingType $type): string => $type->value, InventoryPricingType::cases()))],
            'fixedSellingPrice' => $this->pricingType === InventoryPricingType::Fixed->value
                ? ['required', 'integer', 'min:0']
                : ['nullable', 'prohibited'],
            'totalSellingPriceOverride' => $this->pricingType === InventoryPricingType::PerGram->value
                ? ['nullable', 'integer', 'min:0']
                : ['nullable', 'prohibited'],
            'makingFee' => ['nullable', 'integer', 'min:0'],
            'receivedAt' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:4000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'removeImage' => ['boolean'],
        ];

        $validated = $this->validate($rules, [
            'quantity.required' => 'Jumlah stok wajib diisi.',
            'quantity.integer' => 'Jumlah stok harus berupa angka bulat.',
            'quantity.min' => 'Jumlah stok tidak boleh negatif.',
            'unit.required' => 'Pilih satuan barang.',
        ]);

        $attributes = [
            'name' => trim($validated['name']),
            'category_id' => (int) $validated['categoryId'],
            'gold_purity_id' => (int) $validated['goldPurityId'],
            'supplier_id' => ($validated['supplierId'] ?? '') === '' ? null : (int) $validated['supplierId'],
            'weight_grams' => $validated['weightGrams'],
            'quantity' => (int) $validated['quantity'],
            'unit' => $validated['unit'],
            'is_active' => (bool) ($validated['isActive'] ?? true),
            'pricing_type' => $validated['pricingType'],
            'fixed_selling_price' => isset($validated['fixedSellingPrice']) ? (int) $validated['fixedSellingPrice'] : null,
            'total_selling_price_override' => isset($validated['totalSellingPriceOverride']) ? (int) $validated['totalSellingPriceOverride'] : null,
            'making_fee' => (int) ($validated['makingFee'] ?? 0),
            'received_at' => CarbonImmutable::parse($validated['receivedAt']),
            'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
        ];

        if ($canViewCosts) {
            $attributes['purchase_cost'] = ($validated['purchaseCost'] ?? '') === '' ? null : (int) $validated['purchaseCost'];
        }

        if ($currentItem === null) {
            $inventoryService->create($attributes, $this->image, auth()->user());
            Flux::toast(variant: 'success', text: 'Barang berhasil ditambahkan ke inventaris.');
        } else {
            $inventoryService->update(
                $currentItem,
                $attributes,
                $this->image,
                $this->removeImage,
                auth()->user(),
                $qtyChanged ? $validated['stockCorrectionReason'] : null,
            );

            Flux::toast(variant: 'success', text: $qtyChanged ? 'Data dan stok barang berhasil diperbarui.' : 'Data barang berhasil diperbarui.');
        }

        $this->showModal = false;
        $this->resetForm();
    }

    public function beginStatusChange(int $id): void
    {
        $this->authorize('manage-inventory');
        $item = InventoryItem::query()->findOrFail($id);

        if ($item->status === InventoryStatus::Sold) {
            $this->addError('inventory', 'Status barang terjual dikelola oleh proses penjualan.');

            return;
        }

        $this->statusItemId = $item->id;
        $this->newStatus = '';
        $this->statusReason = '';
        $this->resetValidation();
        $this->showStatusModal = true;
    }

    public function saveStatusChange(InventoryService $inventoryService): void
    {
        $this->authorize('manage-inventory');
        $validated = $this->validate([
            'statusItemId' => ['required', 'integer', 'exists:inventory_items,id'],
            'newStatus' => ['required', Rule::in(array_map(static fn (InventoryStatus $status): string => $status->value, InventoryStatus::cases()))],
            'statusReason' => ['required', 'string', 'max:1000'],
        ]);

        $item = InventoryItem::query()->findOrFail((int) $validated['statusItemId']);
        $status = InventoryStatus::from($validated['newStatus']);
        $inventoryService->changeStatus($item, $status, $validated['statusReason'], auth()->user());

        $this->showStatusModal = false;
        $this->reset('statusItemId', 'newStatus', 'statusReason');
        Flux::toast(variant: 'success', text: 'Status barang dan riwayat stok berhasil diperbarui.');
    }

    public function closeForm(): void
    {
        $this->authorize('manage-inventory');
        $this->showModal = false;
        $this->resetForm();
        $this->resetValidation();
    }

    public function closeStatusForm(): void
    {
        $this->authorize('manage-inventory');
        $this->showStatusModal = false;
        $this->reset('statusItemId', 'newStatus', 'statusReason');
        $this->resetValidation();
    }

    public function confirmDelete(int $id): void
    {
        $this->authorize('manage-inventory');
        InventoryItem::query()->findOrFail($id);
        $this->deletingId = $id;
        $this->resetValidation(['delete']);
        $this->showDeleteModal = true;
    }

    public function closeDeleteModal(): void
    {
        $this->authorize('manage-inventory');
        $this->showDeleteModal = false;
        $this->deletingId = null;
        $this->resetValidation(['delete']);
    }

    public function deleteItem(InventoryService $inventoryService): void
    {
        $this->authorize('manage-inventory');

        if ($this->deletingId === null) {
            return;
        }

        $item = InventoryItem::query()->findOrFail($this->deletingId);
        $inventoryService->delete($item, auth()->user());

        $this->selectedIds = array_values(array_filter(
            $this->selectedIds,
            static fn (int|string $selected): bool => (int) $selected !== $item->id,
        ));
        $this->showDeleteModal = false;
        $this->deletingId = null;
        $this->resetPage();
        Flux::toast(variant: 'success', text: 'Barang berhasil dihapus.');
    }

    public function render(): View
    {
        $this->authorize('manage-inventory');
        $inventoryService = app(InventoryService::class);
        $search = trim($this->search);
        $status = InventoryStatus::tryFrom($this->statusFilter);
        $categoryId = ctype_digit($this->categoryFilter) ? (int) $this->categoryFilter : null;
        $purityId = ctype_digit($this->purityFilter) ? (int) $this->purityFilter : null;
        $supplierId = ctype_digit($this->supplierFilter) ? (int) $this->supplierFilter : null;
        $receivedFrom = $this->validDate($this->receivedFrom);
        $receivedTo = $this->validDate($this->receivedTo);

        $items = InventoryItem::query()
            ->with(['category', 'goldPurity', 'supplier'])
            ->withCount('saleItems')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('sku', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('qr_token', 'like', "%{$search}%");
                });
            })
            ->when($categoryId !== null, fn (Builder $query) => $query->where('category_id', $categoryId))
            ->when($purityId !== null, fn (Builder $query) => $query->where('gold_purity_id', $purityId))
            ->when($supplierId !== null, fn (Builder $query) => $query->where('supplier_id', $supplierId))
            ->when($this->statusFilter === 'available', fn (Builder $query) => $query->where('is_active', true)->where('quantity', '>', 0))
            ->when($this->statusFilter === 'out_of_stock', fn (Builder $query) => $query->where('is_active', true)->where('quantity', 0))
            ->when($this->statusFilter === 'inactive', fn (Builder $query) => $query->where('is_active', false))
            ->when($status !== null && ! in_array($this->statusFilter, ['available', 'out_of_stock', 'inactive'], true), fn (Builder $query) => $query->where('status', $status->value))
            ->when($receivedFrom !== null, fn (Builder $query) => $query->whereDate('received_at', '>=', $receivedFrom))
            ->when($receivedTo !== null, fn (Builder $query) => $query->whereDate('received_at', '<=', $receivedTo))
            ->orderByDesc('received_at')
            ->orderByDesc('id')
            ->paginate(10);

        $items->getCollection()->each(function (InventoryItem $item) use ($inventoryService): void {
            $item->setAttribute('current_selling_price', $inventoryService->sellingPriceFor($item));
        });

        $editingItem = $this->editingId === null ? null : InventoryItem::query()->find($this->editingId);
        $statusItem = $this->statusItemId === null ? null : InventoryItem::query()->find($this->statusItemId);
        $deletingItem = $this->deletingId === null ? null : InventoryItem::query()->with('supplier:id,name')->withCount('saleItems')->find($this->deletingId);
        $allowedStatusOptions = $statusItem === null ? [] : $this->allowedNextStatuses($statusItem->status);

        return view('livewire.inventory.index', [
            'items' => $items,
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            'purities' => GoldPurity::query()->where('is_active', true)->orderByDesc('karat')->orderBy('name')->get(),
            'suppliers' => Supplier::query()->where('is_active', true)->orderBy('name')->get(),
            'statuses' => InventoryStatus::cases(),
            'units' => InventoryUnit::cases(),
            'pricingTypes' => InventoryPricingType::cases(),
            'editingItem' => $editingItem,
            'statusItem' => $statusItem,
            'deletingItem' => $deletingItem,
            'editStatusOptions' => $editingItem === null ? [] : $this->allowedNextStatuses($editingItem->status),
            'allowedStatusOptions' => $allowedStatusOptions,
            'pricePreview' => $inventoryService->pricePreview(
                $this->pricingType,
                $this->weightGrams,
                $this->goldPurityId,
                $this->fixedSellingPrice,
                $this->totalSellingPriceOverride,
                $this->makingFee,
            ),
            'isOwner' => auth()->user()->can(Ability::ViewPurchaseCosts->value),
        ]);
    }

    private function resetForm(): void
    {
        $this->reset(
            'editingId',
            'name',
            'categoryId',
            'goldPurityId',
            'supplierId',
            'weightGrams',
            'purchaseCost',
            'fixedSellingPrice',
            'totalSellingPriceOverride',
            'image',
            'removeImage',
            'notes',
            'editStatus',
            'editStatusReason',
            'stockCorrectionReason',
        );
        $this->quantity = '1';
        $this->unit = InventoryUnit::Pcs->value;
        $this->isActive = true;
        $this->pricingType = InventoryPricingType::PerGram->value;
        $this->makingFee = '0';
        $this->receivedAt = now()->format('Y-m-d\TH:i');
    }

    private function activeReferenceRule(string $table, ?int $existingId): Exists
    {
        return Rule::exists($table, 'id')->where(function (QueryBuilder $query) use ($existingId): void {
            $query->where('is_active', true);

            if ($existingId !== null) {
                $query->orWhere('id', $existingId);
            }
        });
    }

    /** @return list<InventoryStatus> */
    private function allowedNextStatuses(InventoryStatus $current): array
    {
        return match ($current) {
            InventoryStatus::Available => [InventoryStatus::Reserved, InventoryStatus::Damaged, InventoryStatus::Inactive],
            InventoryStatus::Reserved => [InventoryStatus::Available, InventoryStatus::Damaged],
            InventoryStatus::Damaged => [InventoryStatus::Available, InventoryStatus::Inactive],
            InventoryStatus::Inactive => [InventoryStatus::Available],
            InventoryStatus::Sold => [],
        };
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
