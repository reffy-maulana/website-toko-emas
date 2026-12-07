<?php

namespace App\Enums;

enum InventoryPricingType: string
{
    case Fixed = 'fixed';
    case PerGram = 'per_gram';

    public function label(): string
    {
        return match ($this) {
            self::Fixed => 'Harga tetap',
            self::PerGram => 'Berat × harga emas',
        };
    }
}
