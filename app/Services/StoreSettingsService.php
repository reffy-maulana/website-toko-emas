<?php

namespace App\Services;

use App\Enums\Ability;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class StoreSettingsService
{
    public function current(): StoreSetting
    {
        $now = now();
        DB::table('store_settings')->insertOrIgnore([
            'id' => 1,
            'store_name' => 'Nama Toko',
            'invoice_prefix' => 'INV',
            'default_receipt_size' => '80',
            'default_label_layout' => 'thermal',
            'label_width_mm' => 50,
            'label_height_mm' => 25,
            'label_margin_top_mm' => 1.5,
            'label_margin_right_mm' => 1.5,
            'label_margin_bottom_mm' => 1.5,
            'label_margin_left_mm' => 1.5,
            'label_font_size_pt' => 7.5,
            'currency_display' => 'IDR',
            'timezone' => 'Asia/Jakarta',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return StoreSetting::query()->findOrFail(1);
    }

    /**
     * @param  array<string, int|float|string|null>  $attributes
     */
    public function update(
        array $attributes,
        User $actor,
        ?UploadedFile $logo,
        bool $removeLogo,
    ): StoreSetting {
        Gate::forUser($actor)->authorize(Ability::ManageStoreSettings->value);
        $this->current();
        $newLogoPath = $logo?->store('store', 'public');

        if ($logo !== null && ! is_string($newLogoPath)) {
            throw new RuntimeException('Logo toko tidak dapat disimpan.');
        }

        $oldLogoPath = null;

        try {
            $settings = DB::transaction(function () use ($actor, $attributes, $newLogoPath, $removeLogo, &$oldLogoPath): StoreSetting {
                $settings = StoreSetting::query()->whereKey(1)->lockForUpdate()->firstOrFail();
                $oldValues = $settings->only([
                    'store_name', 'logo_path', 'address', 'phone', 'receipt_footer',
                    'receipt_tagline', 'receipt_instagram', 'receipt_purchase_notes', 'receipt_sale_statement',
                    'default_receipt_size', 'default_label_layout', 'label_width_mm', 'label_height_mm',
                    'label_margin_top_mm', 'label_margin_right_mm', 'label_margin_bottom_mm',
                    'label_margin_left_mm', 'label_font_size_pt',
                ]);
                $oldLogoPath = $settings->logo_path;
                $logoPath = $newLogoPath ?? ($removeLogo ? null : $oldLogoPath);

                $settings->fill([
                    ...$attributes,
                    'logo_path' => $logoPath,
                    'updated_by' => $actor->getKey(),
                ])->save();

                app(AuditLogService::class)->record($actor, 'store-settings.updated', $settings, $oldValues, $settings->only(array_keys($oldValues)));

                return $settings->fresh() ?? $settings;
            });
        } catch (Throwable $exception) {
            if (is_string($newLogoPath)) {
                Storage::disk('public')->delete($newLogoPath);
            }

            throw $exception;
        }

        if (is_string($oldLogoPath) && $oldLogoPath !== $settings->logo_path) {
            Storage::disk('public')->delete($oldLogoPath);
        }

        return $settings;
    }
}
