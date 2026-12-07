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

#[Title('Pengaturan toko dan cetak')]
class StoreSettings extends Component
{
    use WithFileUploads;

    public string $storeName = '';

    public string $address = '';

    public string $phone = '';

    public string $receiptFooter = '';

    public string $defaultReceiptSize = '80';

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

    public function save(StoreSettingsService $settingsService): void
    {
        $this->authorize('manage-store-settings');
        $validated = $this->validate([
            'storeName' => ['required', 'string', 'max:160'],
            'address' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:40'],
            'receiptFooter' => ['nullable', 'string', 'max:500'],
            'defaultReceiptSize' => ['required', Rule::in(['58', '80', 'a4'])],
            'defaultLabelLayout' => ['required', Rule::in(['thermal', 'a4'])],
            'labelWidthMm' => ['required', 'numeric', 'min:20', 'max:100'],
            'labelHeightMm' => ['required', 'numeric', 'min:10', 'max:60'],
            'labelMarginTopMm' => ['required', 'numeric', 'min:0', 'max:20'],
            'labelMarginRightMm' => ['required', 'numeric', 'min:0', 'max:20'],
            'labelMarginBottomMm' => ['required', 'numeric', 'min:0', 'max:20'],
            'labelMarginLeftMm' => ['required', 'numeric', 'min:0', 'max:20'],
            'labelFontSizePt' => ['required', 'numeric', 'min:5', 'max:16'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'removeLogo' => ['boolean'],
        ]);

        $settingsService->update([
            'store_name' => trim($validated['storeName']),
            'address' => trim((string) ($validated['address'] ?? '')) ?: null,
            'phone' => trim((string) ($validated['phone'] ?? '')) ?: null,
            'receipt_footer' => trim((string) ($validated['receiptFooter'] ?? '')) ?: null,
            'default_receipt_size' => $validated['defaultReceiptSize'],
            'default_label_layout' => $validated['defaultLabelLayout'],
            'label_width_mm' => $validated['labelWidthMm'],
            'label_height_mm' => $validated['labelHeightMm'],
            'label_margin_top_mm' => $validated['labelMarginTopMm'],
            'label_margin_right_mm' => $validated['labelMarginRightMm'],
            'label_margin_bottom_mm' => $validated['labelMarginBottomMm'],
            'label_margin_left_mm' => $validated['labelMarginLeftMm'],
            'label_font_size_pt' => $validated['labelFontSizePt'],
        ], auth()->user(), $this->logo, $validated['removeLogo']);

        $this->logo = null;
        $this->removeLogo = false;
        Flux::toast(variant: 'success', text: 'Pengaturan toko dan cetak berhasil disimpan.');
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
        $this->storeName = $settings->store_name;
        $this->address = $settings->address ?? '';
        $this->phone = $settings->phone ?? '';
        $this->receiptFooter = $settings->receipt_footer ?? '';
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
