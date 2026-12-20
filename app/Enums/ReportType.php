<?php

namespace App\Enums;

enum ReportType: string
{
    case Sales = 'sales';
    case SalesByCategory = 'sales-by-category';
    case PaymentMethods = 'payment-methods';
    case InventoryByCategory = 'inventory-by-category';
    case InventoryByPurity = 'inventory-by-purity';
    case StockMovements = 'stock-movements';
    case BestSellingCategories = 'best-selling-categories';
    case CustomerPurchases = 'customer-purchases';
    case Buybacks = 'buybacks';
    case GrossProfit = 'gross-profit';

    public function label(): string
    {
        return match ($this) {
            self::Sales => 'Penjualan harian, mingguan, dan bulanan',
            self::SalesByCategory => 'Penjualan per kategori',
            self::PaymentMethods => 'Penjualan per metode pembayaran',
            self::InventoryByCategory => 'Inventaris per kategori',
            self::InventoryByPurity => 'Inventaris per kadar emas',
            self::StockMovements => 'Mutasi stok',
            self::BestSellingCategories => 'Kategori terlaris',
            self::CustomerPurchases => 'Riwayat belanja pelanggan',
            self::Buybacks => 'Pembelian emas (Buyback)',
            self::GrossProfit => 'Laba kotor',
        };
    }
}
