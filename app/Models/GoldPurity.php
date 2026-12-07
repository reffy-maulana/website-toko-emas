<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'karat', 'purity_percentage', 'description', 'is_active'])]
class GoldPurity extends Model
{
    protected function casts(): array
    {
        return [
            'karat' => 'decimal:2',
            'purity_percentage' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<GoldPrice, $this>
     */
    public function goldPrices(): HasMany
    {
        return $this->hasMany(GoldPrice::class);
    }
}
