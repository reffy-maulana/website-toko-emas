<?php

namespace App\Http\Controllers\Printing;

use App\Enums\Ability;
use App\Models\InventoryItem;
use App\Models\StoreSetting;
use App\Services\QrCodeService;
use App\Services\StoreSettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InventoryLabelPrintController
{
    public function single(
        int $inventoryItem,
        Request $request,
        QrCodeService $qrCodeService,
        StoreSettingsService $settingsService,
    ): View {
        Gate::authorize(Ability::PrintQrLabels->value);
        $item = InventoryItem::query()
            ->select(['id', 'sku', 'qr_token', 'name', 'gold_purity_id', 'weight_grams'])
            ->with(['goldPurity:id,name'])
            ->findOrFail($inventoryItem);
        $items = collect([$item]);

        return $this->labelView($items, $this->layout($request, $settingsService->current()), $qrCodeService, $settingsService);
    }

    public function batch(
        Request $request,
        QrCodeService $qrCodeService,
        StoreSettingsService $settingsService,
    ): View {
        Gate::authorize(Ability::PrintQrLabels->value);
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['required', 'integer', 'distinct', 'min:1'],
        ]);
        $ids = array_map('intval', $validated['ids']);
        $items = InventoryItem::query()
            ->select(['id', 'sku', 'qr_token', 'name', 'gold_purity_id', 'weight_grams'])
            ->with(['category:id,name', 'goldPurity:id,name'])
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->get();

        abort_unless($items->count() === count($ids), 404);

        return $this->labelView($items, $this->layout($request, $settingsService->current()), $qrCodeService, $settingsService);
    }

    private function layout(Request $request, StoreSetting $settings): string
    {
        $layout = (string) $request->query('layout', $settings->default_label_layout);

        abort_unless(in_array($layout, ['thermal', 'a4'], true), 404);

        return $layout;
    }

    /**
     * @param  Collection<int, InventoryItem>  $items
     */
    private function labelView(
        Collection $items,
        string $layout,
        QrCodeService $qrCodeService,
        StoreSettingsService $settingsService,
    ): View {
        $settings = $settingsService->current();
        $qrCodes = [];

        foreach ($items as $item) {
            $qrCodes[$item->id] = $qrCodeService->svgForItem($item);
        }

        $columns = 1;
        $rows = 1;

        if ($layout === 'a4') {
            $availableWidth = 210 - (float) $settings->label_margin_left_mm - (float) $settings->label_margin_right_mm;
            $availableHeight = 297 - (float) $settings->label_margin_top_mm - (float) $settings->label_margin_bottom_mm;
            $columns = max(1, (int) floor($availableWidth / (float) $settings->label_width_mm));
            $rows = max(1, (int) floor($availableHeight / (float) $settings->label_height_mm));
        }

        return view('printing.inventory-labels', [
            'items' => $items,
            'pages' => $layout === 'a4' ? $items->chunk($columns * $rows) : collect([$items]),
            'qrCodes' => $qrCodes,
            'settings' => $settings,
            'layout' => $layout,
            'columns' => $columns,
            'rows' => $rows,
        ]);
    }
}
