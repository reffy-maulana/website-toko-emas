<?php

namespace App\Livewire\Inventory;

use App\Enums\Ability;
use App\Models\InventoryItem;
use App\Services\InventoryService;
use App\Services\QrCodeService;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Detail barang')]
class Show extends Component
{
    public int $inventoryItemId;

    public function mount(int $inventoryItem): void
    {
        $this->authorize('manage-inventory');
        $this->inventoryItemId = $inventoryItem;
    }

    public function render(): View
    {
        $this->authorize('manage-inventory');
        $inventoryService = app(InventoryService::class);
        $columns = [
            'id', 'sku', 'qr_token', 'name', 'category_id', 'gold_purity_id', 'supplier_id', 'weight_grams',
            'quantity', 'unit', 'is_active',
            'pricing_type', 'fixed_selling_price', 'total_selling_price_override', 'making_fee', 'image_path',
            'received_at', 'status', 'notes', 'created_by', 'updated_by', 'created_at', 'updated_at',
        ];

        if (auth()->user()->can(Ability::ViewPurchaseCosts->value)) {
            $columns[] = 'purchase_cost';
        }

        $item = InventoryItem::query()
            ->select($columns)
            ->with(['category', 'goldPurity', 'supplier', 'creator', 'updater', 'stockMovements.creator'])
            ->findOrFail($this->inventoryItemId);

        $qrSvg = null;
        try {
            $qrSvg = app(QrCodeService::class)->svgForItem($item);
        } catch (InvalidArgumentException) {
            $qrSvg = null;
        }

        return view('livewire.inventory.show', [
            'item' => $item,
            'currentSellingPrice' => $inventoryService->sellingPriceFor($item),
            'imageUrl' => $item->image_path === null ? null : Storage::disk('public')->url($item->image_path),
            'isOwner' => auth()->user()->can(Ability::ViewPurchaseCosts->value),
            'qrSvg' => $qrSvg,
        ]);
    }
}
