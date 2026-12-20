<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * @property string $customer_code
 * @property string $name
 * @property string|null $phone
 * @property string|null $address
 * @property string|null $notes
 */
#[Fillable(['customer_code', 'name', 'phone', 'address', 'notes'])]
class Customer extends Model
{
    protected static function booted(): void
    {
        static::updating(static function (self $customer): void {
            if ($customer->isDirty('customer_code')) {
                throw new LogicException('Customer codes are immutable.');
            }
        });

        static::deleting(static function (self $customer): void {
            if ($customer->sales()->exists() || $customer->buybacks()->exists()) {
                throw new LogicException('Customer records with transaction or buyback history cannot be deleted.');
            }
        });
    }

    /** @return HasMany<Sale, $this> */
    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    /** @return HasMany<Buyback, $this> */
    public function buybacks(): HasMany
    {
        return $this->hasMany(Buyback::class);
    }
}
