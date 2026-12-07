<?php

namespace App\Enums;

enum InventoryStatus: string
{
    case Available = 'available';
    case Reserved = 'reserved';
    case Sold = 'sold';
    case Damaged = 'damaged';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Tersedia',
            self::Reserved => 'Dipesan',
            self::Sold => 'Terjual',
            self::Damaged => 'Rusak',
            self::Inactive => 'Nonaktif',
        };
    }
}
