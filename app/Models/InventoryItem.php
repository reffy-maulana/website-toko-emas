<?php

namespace App\Models;

use App\Enums\InventoryPricingType;
use App\Enums\InventoryStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * @property string $sku
 * @property string $qr_token
 * @property string $name
 * @property int $category_id
 * @property int $gold_purity_id
 * @property int|null $supplier_id
 * @property numeric-string $weight_grams
 * @property int|null $purchase_cost
 * @property InventoryPricingType $pricing_type
 * @property int|null $fixed_selling_price
 * @property int|null $total_selling_price_override
 * @property int $making_fee
 * @property string|null $image_path
 * @property CarbonInterface $received_at
 * @property InventoryStatus $status
 * @property string|null $notes
 * @property int $created_by
 * @property int|null $updated_by
 */
#[Fillable([
    'sku',
    'qr_token',
    'name',
    'category_id',
    'gold_purity_id',
    'supplier_id',
    'weight_grams',
    'purchase_cost',
    'pricing_type',
    'fixed_selling_price',
    'total_selling_price_override',
    'making_fee',
    'image_path',
    'received_at',
    'status',
    'notes',
    'created_by',
    'updated_by',
])]
class InventoryItem extends Model
{
    protected function casts(): array
    {
        return [
            'weight_grams' => 'decimal:3',
            'purchase_cost' => 'integer',
            'pricing_type' => InventoryPricingType::class,
            'fixed_selling_price' => 'integer',
            'total_selling_price_override' => 'integer',
            'making_fee' => 'integer',
            'received_at' => 'datetime',
            'status' => InventoryStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::updating(static function (self $item): void {
            if ($item->isDirty(['sku', 'qr_token'])) {
                throw new LogicException('Inventory SKU and QR token are immutable.');
            }
        });

        static::deleting(static function (): void {
            throw new LogicException('Inventory items cannot be permanently deleted.');
        });
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<GoldPurity, $this> */
    public function goldPurity(): BelongsTo
    {
        return $this->belongsTo(GoldPurity::class);
    }

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** @return HasMany<StockMovement, $this> */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
