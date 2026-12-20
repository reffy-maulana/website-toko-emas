<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * @property int $sale_id
 * @property int $inventory_item_id
 * @property string $sku_snapshot
 * @property string $item_name_snapshot
 * @property string $category_snapshot
 * @property string $gold_purity_snapshot
 * @property numeric-string $weight_grams_snapshot
 * @property int $quantity
 * @property string $unit_snapshot
 * @property int|null $purchase_cost_snapshot
 * @property string $pricing_type_snapshot
 * @property int|null $gold_price_per_gram_snapshot
 * @property int $making_fee_snapshot
 * @property int $unit_price
 * @property int $discount_amount
 * @property int $subtotal
 */
#[Fillable([
    'sale_id',
    'inventory_item_id',
    'sku_snapshot',
    'item_name_snapshot',
    'category_snapshot',
    'gold_purity_snapshot',
    'weight_grams_snapshot',
    'quantity',
    'unit_snapshot',
    'purchase_cost_snapshot',
    'pricing_type_snapshot',
    'gold_price_per_gram_snapshot',
    'making_fee_snapshot',
    'unit_price',
    'discount_amount',
    'subtotal',
])]
class SaleItem extends Model
{
    protected function casts(): array
    {
        return [
            'weight_grams_snapshot' => 'decimal:3',
            'quantity' => 'integer',
            'purchase_cost_snapshot' => 'integer',
            'gold_price_per_gram_snapshot' => 'integer',
            'making_fee_snapshot' => 'integer',
            'unit_price' => 'integer',
            'discount_amount' => 'integer',
            'subtotal' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::updating(static function (self $item): void {
            if ($item->sale()->value('status') !== 'draft') {
                throw new LogicException('Completed sale item snapshots are immutable.');
            }
        });

        static::deleting(static function (self $item): void {
            if ($item->sale()->value('status') !== 'draft') {
                throw new LogicException('Completed sale item snapshots are immutable.');
            }
        });
    }

    /** @return BelongsTo<Sale, $this> */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    /** @return BelongsTo<InventoryItem, $this> */
    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }
}
