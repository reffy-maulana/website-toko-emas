<?php

namespace App\Enums;

enum StockMovementType: string
{
    case StockIn = 'stock_in';
    case Sold = 'sold';
    case Reservation = 'reservation';
    case ReservationRelease = 'reservation_release';
    case Adjustment = 'adjustment';
    case Damaged = 'damaged';
    case SaleCancelled = 'sale_cancelled';

    public function label(): string
    {
        return match ($this) {
            self::StockIn => 'Barang masuk',
            self::Sold => 'Penjualan',
            self::Reservation => 'Pemesanan',
            self::ReservationRelease => 'Pembatalan pesanan',
            self::Adjustment => 'Penyesuaian stok',
            self::Damaged => 'Barang rusak',
            self::SaleCancelled => 'Pembatalan penjualan',
        };
    }
}
