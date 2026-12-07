<?php

namespace App\Http\Controllers\Printing;

use App\Enums\Ability;
use App\Enums\SaleStatus;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Services\StoreSettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ReceiptPrintController
{
    public function show(Sale $sale, Request $request, StoreSettingsService $settingsService): View
    {
        Gate::authorize(Ability::PrintReceipts->value);
        abort_unless(in_array($sale->status, [SaleStatus::Completed, SaleStatus::Cancelled], true), 404);

        $settings = $settingsService->current();
        $paperSize = (string) $request->query('size', $settings->default_receipt_size);
        abort_unless(in_array($paperSize, ['58', '80', 'a4'], true), 404);

        $sale->load(['cashier:id,name', 'payment']);
        $sale->setRelation('items', SaleItem::query()
            ->select([
                'id', 'sale_id', 'inventory_item_id', 'sku_snapshot', 'item_name_snapshot', 'gold_purity_snapshot',
                'weight_grams_snapshot', 'pricing_type_snapshot', 'making_fee_snapshot', 'unit_price', 'discount_amount', 'subtotal',
            ])
            ->where('sale_id', $sale->id)
            ->orderBy('id')
            ->get());

        return view('printing.receipt', [
            'sale' => $sale,
            'settings' => $settings,
            'logoUrl' => $settings->logo_path !== null ? Storage::disk('public')->url($settings->logo_path) : null,
            'paperSize' => $paperSize,
            'paperWidth' => $paperSize === 'a4' ? 210 : (int) $paperSize,
        ]);
    }
}
