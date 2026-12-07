<?php

namespace App\Models;

use App\Enums\InventoryStatus;
use App\Enums\StockMovementType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

/**
 * @property StockMovementType $movement_type
 * @property InventoryStatus|null $previous_status
 * @property InventoryStatus $new_status
 * @property string|null $notes
 */
#[Fillable([
    'inventory_item_id',
    'movement_type',
    'previous_status',
    'new_status',
    'reference_type',
    'reference_id',
    'notes',
    'created_by',
])]
class StockMovement extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'movement_type' => StockMovementType::class,
            'previous_status' => InventoryStatus::class,
            'new_status' => InventoryStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::updating(static function (): void {
            throw new LogicException('Stock movement records are append-only.');
        });

        static::deleting(static function (): void {
            throw new LogicException('Stock movement records are append-only.');
        });
    }

    /** @return BelongsTo<InventoryItem, $this> */
    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return MorphTo<Model, $this> */
    public function reference(): MorphTo
    {
        return $this->morphTo();
    }
}
