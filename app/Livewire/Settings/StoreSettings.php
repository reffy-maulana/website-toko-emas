<?php

namespace App\Livewire\Settings;

use App\Models\StoreSetting;
use App\Services\StoreSettingsService;
use Flux\Flux;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Title('Nota & Label')]
class StoreSettings extends Component
{
    use WithFileUploads;

    public string $storeName = '';

    public string $address = '';

    public string $phone = '';

    public string $receiptFooter = '';

    public string $receiptTagline = '';

    public string $receiptInstagram = '';

    public string $receiptPurchaseNotes = '';

    public string $receiptSaleStatement = '';

    public string $defaultReceiptSize = 'a4';

    public string $defaultLabelLayout = 'thermal';

    public string $labelWidthMm = '50';

    public string $labelHeightMm = '25';

    public string $labelMarginTopMm = '1.5';

    public string $labelMarginRightMm = '1.5';

    public string $labelMarginBottomMm = '1.5';

    public string $labelMarginLeftMm = '1.5';

    public string $labelFontSizePt = '7.5';

    public ?TemporaryUploadedFile $logo = null;

    public bool $removeLogo = false;

    public function mount(StoreSettingsService $settingsService): void
    {
        $this->authorize('manage-store-settings');
        $this->fillFrom($settingsService->current());
    }

    public function applyLabelPreset(string $width, string $height, string $fontSize): void
    {
        $this->authorize('manage-store-settings');
        $this->labelWidthMm = $width;
        $this->labelHeightMm = $height;
        $this->labelFontSizePt = $fontSize;
    }

    public function save(StoreSettingsService $settingsService): void
    {
        $this->authorize('manage-store-settings');
        $validated = $this->validate([
            'address' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:40'],
            'receiptFooter' => ['nullable', 'string', 'max:500'],
            'receiptTagline' => ['nullable', 'string', 'max:160'],
            'receiptInstagram' => ['nullable', 'string', 'max:80'],
            'receiptPurchaseNotes' => ['nullable', 'string', 'max:2000'],
            'receiptSaleStatement' => ['nullable', 'string', 'max:2000'],
            'defaultLabelLayout' => ['required', Rule::in(['thermal', 'a4'])],
            'labelWidthMm' => ['required', 'numeric', 'min:20', 'max:100'],
            'labelHeightMm' => ['required', 'numeric', 'min:10', 'max:60'],
            'labelMarginTopMm' => ['required', 'numeric', 'min:0', 'max:20'],
            'labelMarginRightMm' => ['required', 'numeric', 'min:0', 'max:20'],
            'labelMarginBottomMm' => ['required', 'numeric', 'min:0', 'max:20'],
            'labelMarginLeftMm' => ['required', 'numeric', 'min:0', 'max:20'],
            'labelFontSizePt' => ['required', 'numeric', 'min:5', 'max:16'],
        ]);

        $settingsService->update([
            'store_name' => 'ANARA GOLD',
            'address' => trim((string) ($validated['address'] ?? '')) ?: null,
            'phone' => trim((string) ($validated['phone'] ?? '')) ?: null,
            'receipt_footer' => trim((string) ($validated['receiptFooter'] ?? '')) ?: null,
            'receipt_tagline' => trim((string) ($validated['receiptTagline'] ?? '')) ?: null,
            'receipt_instagram' => trim((string) ($validated['receiptInstagram'] ?? '')) ?: null,
            'receipt_purchase_notes' => trim((string) ($validated['receiptPurchaseNotes'] ?? '')) ?: null,
            'receipt_sale_statement' => trim((string) ($validated['receiptSaleStatement'] ?? '')) ?: null,
            'default_receipt_size' => in_array($this->defaultReceiptSize, ['58', '80', 'a4'], true) ? $this->defaultReceiptSize : 'a4',
            'default_label_layout' => $validated['defaultLabelLayout'],
            'label_width_mm' => $validated['labelWidthMm'],
            'label_height_mm' => $validated['labelHeightMm'],
            'label_margin_top_mm' => $validated['labelMarginTopMm'],
            'label_margin_right_mm' => $validated['labelMarginRightMm'],
            'label_margin_bottom_mm' => $validated['labelMarginBottomMm'],
            'label_margin_left_mm' => $validated['labelMarginLeftMm'],
            'label_font_size_pt' => $validated['labelFontSizePt'],
        ], auth()->user(), null, false);

        $this->storeName = 'ANARA GOLD';
        $this->logo = null;
        $this->removeLogo = false;
        Flux::toast(variant: 'success', text: 'Pengaturan Nota & Label berhasil disimpan.');
    }

    public function render(StoreSettingsService $settingsService): View
    {
        $this->authorize('manage-store-settings');
        $settings = $settingsService->current();

        return view('livewire.settings.store', [
            'settings' => $settings,
            'logoUrl' => $settings->logo_path !== null ? Storage::disk('public')->url($settings->logo_path) : null,
        ]);
    }

    private function fillFrom(StoreSetting $settings): void
    {
        $this->storeName = 'ANARA GOLD';
        $this->address = $settings->address ?? '';
        $this->phone = $settings->phone ?? '';
        $this->receiptFooter = $settings->receipt_footer ?? '';
        $this->receiptTagline = $settings->receipt_tagline ?? '';
        $this->receiptInstagram = $settings->receipt_instagram ?? '';
        $this->receiptPurchaseNotes = $settings->receipt_purchase_notes ?? '';
        $this->receiptSaleStatement = $settings->receipt_sale_statement ?? '';
        $this->defaultReceiptSize = $settings->default_receipt_size;
        $this->defaultLabelLayout = $settings->default_label_layout;
        $this->labelWidthMm = $settings->label_width_mm;
        $this->labelHeightMm = $settings->label_height_mm;
        $this->labelMarginTopMm = $settings->label_margin_top_mm;
        $this->labelMarginRightMm = $settings->label_margin_right_mm;
        $this->labelMarginBottomMm = $settings->label_margin_bottom_mm;
        $this->labelMarginLeftMm = $settings->label_margin_left_mm;
        $this->labelFontSizePt = $settings->label_font_size_pt;
    }
}
