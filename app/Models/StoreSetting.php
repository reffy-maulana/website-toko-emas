<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $store_name
 * @property string|null $logo_path
 * @property string|null $address
 * @property string|null $phone
 * @property string|null $receipt_footer
 * @property string|null $receipt_tagline
 * @property string|null $receipt_instagram
 * @property string|null $receipt_purchase_notes
 * @property string|null $receipt_sale_statement
 * @property string $invoice_prefix
 * @property string $default_receipt_size
 * @property string $default_label_layout
 * @property numeric-string $label_width_mm
 * @property numeric-string $label_height_mm
 * @property numeric-string $label_margin_top_mm
 * @property numeric-string $label_margin_right_mm
 * @property numeric-string $label_margin_bottom_mm
 * @property numeric-string $label_margin_left_mm
 * @property numeric-string $label_font_size_pt
 * @property string $currency_display
 * @property string $timezone
 */
#[Fillable([
    'store_name',
    'logo_path',
    'address',
    'phone',
    'receipt_footer',
    'receipt_tagline',
    'receipt_instagram',
    'receipt_purchase_notes',
    'receipt_sale_statement',
    'invoice_prefix',
    'default_receipt_size',
    'default_label_layout',
    'label_width_mm',
    'label_height_mm',
    'label_margin_top_mm',
    'label_margin_right_mm',
    'label_margin_bottom_mm',
    'label_margin_left_mm',
    'label_font_size_pt',
    'currency_display',
    'timezone',
    'updated_by',
])]
class StoreSetting extends Model
{
    protected function casts(): array
    {
        return [
            'label_width_mm' => 'decimal:2',
            'label_height_mm' => 'decimal:2',
            'label_margin_top_mm' => 'decimal:2',
            'label_margin_right_mm' => 'decimal:2',
            'label_margin_bottom_mm' => 'decimal:2',
            'label_margin_left_mm' => 'decimal:2',
            'label_font_size_pt' => 'decimal:1',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
