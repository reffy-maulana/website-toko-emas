<?php

namespace App\Enums;

enum InventoryUnit: string
{
    case Pcs = 'pcs';
    case Pair = 'pasang';
    case Set = 'set';
    case Bar = 'batang';
    case Piece = 'keping';

    public function label(): string
    {
        return match ($this) {
            self::Pcs => 'pcs',
            self::Pair => 'pasang',
            self::Set => 'set',
            self::Bar => 'batang',
            self::Piece => 'keping',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $unit): string => $unit->value, self::cases());
    }
}
