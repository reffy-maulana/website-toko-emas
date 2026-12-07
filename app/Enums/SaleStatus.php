<?php

namespace App\Enums;

enum SaleStatus: string
{
    case Draft = 'draft';
    case Discarded = 'discarded';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Discarded => 'Draft dihapus',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }
}
