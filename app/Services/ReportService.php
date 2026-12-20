<?php

namespace App\Services;

use App\Data\ReportDataset;
use App\Enums\Ability;
use App\Enums\InventoryStatus;
use App\Enums\PaymentMethod;
use App\Enums\ReportType;
use App\Enums\SaleStatus;
use App\Enums\StockMovementType;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use stdClass;

class ReportService
{
    private const PAGE_SIZE = 25;

    public function generate(
        ReportType $type,
        CarbonImmutable $dateFrom,
        CarbonImmutable $dateTo,
        string $grouping,
        User $actor,
        int $page = 1,
        bool $paginate = true,
    ): ReportDataset {
        Gate::forUser($actor)->authorize(Ability::ViewOperationalReports->value);

        if ($type === ReportType::GrossProfit) {
            Gate::forUser($actor)->authorize(Ability::ViewGrossProfit->value);
        }

        $dateFrom = $dateFrom->startOfDay();
        $dateTo = $dateTo->startOfDay();

        if ($dateFrom->greaterThan($dateTo) || $dateFrom->diffInDays($dateTo) > 365) {
            throw ValidationException::withMessages([
                'dateTo' => 'Rentang laporan maksimal 366 hari dan tanggal akhir harus setelah tanggal awal.',
            ]);
        }

        if (! in_array($grouping, ['day', 'week', 'month'], true)) {
            throw ValidationException::withMessages(['grouping' => 'Pengelompokan periode tidak valid.']);
        }

        $start = $dateFrom;
        $end = $dateTo->endOfDay();

        return match ($type) {
            ReportType::Sales => $this->sales($start, $end, $grouping, $page, $paginate),
            ReportType::SalesByCategory => $this->salesByCategory($start, $end, false, $page, $paginate),
            ReportType::PaymentMethods => $this->paymentMethods($start, $end, $page, $paginate),
            ReportType::InventoryByCategory => $this->inventoryByDimension(true, $page, $paginate),
            ReportType::InventoryByPurity => $this->inventoryByDimension(false, $page, $paginate),
            ReportType::StockMovements => $this->stockMovements($start, $end, $page, $paginate),
            ReportType::BestSellingCategories => $this->salesByCategory($start, $end, true, $page, $paginate),
            ReportType::CustomerPurchases => $this->customerPurchases($start, $end, $page, $paginate),
            ReportType::Buybacks => $this->buybacks($start, $end, $grouping, $page, $paginate),
            ReportType::GrossProfit => $this->grossProfit($start, $end, $grouping, $page, $paginate),
        };
    }

    private function sales(CarbonImmutable $start, CarbonImmutable $end, string $grouping, int $page, bool $paginate): ReportDataset
    {
        $daily = DB::table('sales')
            ->selectRaw('DATE(transaction_date) as period, COUNT(*) as transactions, SUM(grand_total) as revenue, SUM(discount_amount) as discounts')
            ->where('status', SaleStatus::Completed->value)
            ->whereBetween('transaction_date', [$start, $end])
            ->groupByRaw('DATE(transaction_date)')
            ->orderBy('period')
            ->get();
        $rows = $this->rollupPeriods($daily, ['transactions', 'revenue', 'discounts'], $grouping);
        $totals = $this->sumColumns($rows, ['transactions', 'revenue', 'discounts']);

        return $this->dataset(
            'Ringkasan penjualan',
            [
                ['key' => 'period', 'label' => 'Periode', 'format' => 'text'],
                ['key' => 'transactions', 'label' => 'Transaksi selesai', 'format' => 'count'],
                ['key' => 'revenue', 'label' => 'Omzet bersih', 'format' => 'money'],
                ['key' => 'discounts', 'label' => 'Total diskon', 'format' => 'money'],
            ],
            $rows,
            [
                ['label' => 'Transaksi selesai', 'value' => $totals['transactions'], 'format' => 'count'],
                ['label' => 'Omzet bersih', 'value' => $totals['revenue'], 'format' => 'money'],
                ['label' => 'Diskon tercatat', 'value' => $totals['discounts'], 'format' => 'money'],
            ],
            $totals,
            $page,
            $paginate,
        );
    }

    private function buybacks(CarbonImmutable $start, CarbonImmutable $end, string $grouping, int $page, bool $paginate): ReportDataset
    {
        $daily = DB::table('buybacks')
            ->selectRaw('DATE(transaction_date) as period, COUNT(*) as transactions, SUM(ROUND(weight_grams * 1000)) as total_milligrams, SUM(total_amount) as total_paid')
            ->whereBetween('transaction_date', [$start, $end])
            ->groupByRaw('DATE(transaction_date)')
            ->orderBy('period')
            ->get();

        $groups = [];
        foreach ($daily as $record) {
            $date = CarbonImmutable::parse((string) $record->period, config('app.timezone'));
            $period = match ($grouping) {
                'week' => $date->startOfWeek(),
                'month' => $date->startOfMonth(),
                default => $date,
            };
            $key = $period->format('Y-m-d');
            $groups[$key] ??= [
                'period' => match ($grouping) {
                    'week' => 'Minggu '.$period->format('d/m/Y'),
                    'month' => $period->format('m/Y'),
                    default => $period->format('d/m/Y'),
                },
                'transactions' => 0,
                'total_milligrams' => 0,
                'total_paid' => 0,
            ];
            $groups[$key]['transactions'] += (int) $record->transactions;
            $groups[$key]['total_milligrams'] += (int) $record->total_milligrams;
            $groups[$key]['total_paid'] += (int) $record->total_paid;
        }

        ksort($groups);
        $rows = [];
        $totalTransactions = 0;
        $totalMilligrams = 0;
        $totalPaid = 0;

        foreach ($groups as $group) {
            $totalTransactions += $group['transactions'];
            $totalMilligrams += $group['total_milligrams'];
            $totalPaid += $group['total_paid'];

            $rows[] = [
                'period' => $group['period'],
                'transactions' => $group['transactions'],
                'total_weight' => number_format($group['total_milligrams'] / 1000, 3, '.', ''),
                'total_paid' => $group['total_paid'],
            ];
        }

        $totalWeightGrams = $totalMilligrams / 1000;

        return $this->dataset(
            'Laporan pembelian emas (Buyback)',
            [
                ['key' => 'period', 'label' => 'Periode', 'format' => 'text'],
                ['key' => 'transactions', 'label' => 'Transaksi buyback', 'format' => 'count'],
                ['key' => 'total_weight', 'label' => 'Total berat (g)', 'format' => 'weight'],
                ['key' => 'total_paid', 'label' => 'Total dibayarkan', 'format' => 'money'],
            ],
            $rows,
            [
                ['label' => 'Transaksi buyback', 'value' => $totalTransactions, 'format' => 'count'],
                ['label' => 'Total berat dibeli', 'value' => $totalWeightGrams, 'format' => 'weight'],
                ['label' => 'Total dibayarkan', 'value' => $totalPaid, 'format' => 'money'],
            ],
            [
                'transactions' => $totalTransactions,
                'total_weight' => $totalWeightGrams,
                'total_paid' => $totalPaid,
            ],
            $page,
            $paginate,
        );
    }

    private function grossProfit(CarbonImmutable $start, CarbonImmutable $end, string $grouping, int $page, bool $paginate): ReportDataset
    {
        $purchaseCosts = DB::table('sale_items')
            ->select('sale_id')
            ->selectRaw('SUM(purchase_cost_snapshot * quantity) as purchase_cost')
            ->groupBy('sale_id');

        $daily = DB::table('sales')
            ->joinSub($purchaseCosts, 'item_costs', static fn ($join) => $join->on('item_costs.sale_id', '=', 'sales.id'))
            ->selectRaw('DATE(sales.transaction_date) as period, COUNT(*) as transactions, SUM(sales.grand_total) as revenue, SUM(item_costs.purchase_cost) as acquisition_cost, SUM(sales.grand_total - item_costs.purchase_cost) as gross_profit')
            ->where('sales.status', SaleStatus::Completed->value)
            ->whereBetween('sales.transaction_date', [$start, $end])
            ->groupByRaw('DATE(sales.transaction_date)')
            ->orderBy('period')
            ->get();
        $rows = $this->rollupPeriods($daily, ['transactions', 'revenue', 'acquisition_cost', 'gross_profit'], $grouping);
        $totals = $this->sumColumns($rows, ['transactions', 'revenue', 'acquisition_cost', 'gross_profit']);

        return $this->dataset(
            'Laporan laba kotor',
            [
                ['key' => 'period', 'label' => 'Periode', 'format' => 'text'],
                ['key' => 'transactions', 'label' => 'Transaksi selesai', 'format' => 'count'],
                ['key' => 'revenue', 'label' => 'Omzet bersih', 'format' => 'money'],
                ['key' => 'acquisition_cost', 'label' => 'Biaya perolehan historis', 'format' => 'money'],
                ['key' => 'gross_profit', 'label' => 'Laba kotor', 'format' => 'money'],
            ],
            $rows,
            [
                ['label' => 'Omzet bersih', 'value' => $totals['revenue'], 'format' => 'money'],
                ['label' => 'Biaya perolehan historis', 'value' => $totals['acquisition_cost'], 'format' => 'money'],
                ['label' => 'Laba kotor', 'value' => $totals['gross_profit'], 'format' => 'money'],
            ],
            $totals,
            $page,
            $paginate,
        );
    }

    private function salesByCategory(CarbonImmutable $start, CarbonImmutable $end, bool $sortByQuantity, int $page, bool $paginate): ReportDataset
    {
        $saleCategories = DB::table('sale_items as items')
            ->join('sales', 'sales.id', '=', 'items.sale_id')
            ->select('sales.id as sale_id', 'items.category_snapshot')
            ->selectRaw('SUM(items.quantity) as quantity, SUM(items.subtotal) as line_subtotal, MAX(sales.order_discount_amount) as order_discount')
            ->where('sales.status', SaleStatus::Completed->value)
            ->whereBetween('sales.transaction_date', [$start, $end])
            ->groupBy('sales.id', 'items.category_snapshot')
            ->orderBy('sales.id')
            ->orderBy('items.category_snapshot')
            ->get();

        $categoryTotals = [];

        foreach ($saleCategories->groupBy('sale_id') as $categories) {
            $shares = $this->allocatedCategoryShares($categories);
            foreach ($shares as $share) {
                $name = $share['name'];
                $categoryTotals[$name] ??= ['category' => $name, 'quantity' => 0, 'net_revenue' => 0];
                $categoryTotals[$name]['quantity'] += $share['quantity'];
                $categoryTotals[$name]['net_revenue'] += $share['subtotal'] - $share['discount_share'];
            }
        }

        $rows = array_values($categoryTotals);
        usort($rows, static fn (array $left, array $right): int => $sortByQuantity
            ? (($right['quantity'] <=> $left['quantity']) ?: ($right['net_revenue'] <=> $left['net_revenue']))
            : (($right['net_revenue'] <=> $left['net_revenue']) ?: ($right['quantity'] <=> $left['quantity'])));
        $totals = $this->sumColumns($rows, ['quantity', 'net_revenue']);

        return $this->dataset(
            $sortByQuantity ? 'Kategori terlaris' : 'Penjualan per kategori',
            [
                ['key' => 'category', 'label' => 'Kategori saat transaksi', 'format' => 'text'],
                ['key' => 'quantity', 'label' => 'Barang terjual', 'format' => 'count'],
                ['key' => 'net_revenue', 'label' => 'Omzet bersih kategori', 'format' => 'money'],
            ],
            $rows,
            [
                ['label' => 'Barang terjual', 'value' => $totals['quantity'], 'format' => 'count'],
                ['label' => 'Omzet bersih', 'value' => $totals['net_revenue'], 'format' => 'money'],
            ],
            $totals,
            $page,
            $paginate,
        );
    }

    /**
     * @param  Collection<int, stdClass>  $categories
     * @return list<array{name: string, quantity: int, subtotal: int, discount_share: int, remainder: int}>
     */
    private function allocatedCategoryShares(Collection $categories): array
    {
        $lineTotal = (int) $categories->sum('line_subtotal');
        $orderDiscount = (int) $categories->first()->order_discount;
        $shares = [];
        $allocated = 0;

        foreach ($categories as $category) {
            $lineSubtotal = (int) $category->line_subtotal;
            $numerator = $lineTotal > 0 ? $orderDiscount * $lineSubtotal : 0;
            $share = $lineTotal > 0 ? intdiv($numerator, $lineTotal) : 0;
            $allocated += $share;
            $shares[] = [
                'name' => (string) $category->category_snapshot,
                'quantity' => (int) $category->quantity,
                'subtotal' => $lineSubtotal,
                'discount_share' => $share,
                'remainder' => $lineTotal > 0 ? $numerator % $lineTotal : 0,
            ];
        }

        $remaining = max(0, $orderDiscount - $allocated);
        usort($shares, static fn (array $left, array $right): int => ($right['remainder'] <=> $left['remainder']) ?: strcmp($left['name'], $right['name']));

        foreach ($shares as $index => $share) {
            if ($index < $remaining) {
                $shares[$index] = [
                    'name' => $share['name'],
                    'quantity' => $share['quantity'],
                    'subtotal' => $share['subtotal'],
                    'discount_share' => $share['discount_share'] + 1,
                    'remainder' => $share['remainder'],
                ];
            }
        }

        return $shares;
    }

    private function paymentMethods(CarbonImmutable $start, CarbonImmutable $end, int $page, bool $paginate): ReportDataset
    {
        $rows = DB::table('payments')
            ->join('sales', 'sales.id', '=', 'payments.sale_id')
            ->select('payments.payment_method')
            ->selectRaw('COUNT(*) as transactions, SUM(payments.amount) as amount')
            ->where('sales.status', SaleStatus::Completed->value)
            ->whereBetween('sales.transaction_date', [$start, $end])
            ->groupBy('payments.payment_method')
            ->orderBy('payments.payment_method')
            ->get()
            ->map(static fn (object $row): array => [
                'method' => PaymentMethod::tryFrom((string) $row->payment_method)?->label() ?? (string) $row->payment_method,
                'transactions' => (int) $row->transactions,
                'amount' => (int) $row->amount,
            ])
            ->all();
        $rows = array_values($rows);
        $totals = $this->sumColumns($rows, ['transactions', 'amount']);

        return $this->dataset(
            'Penjualan per metode pembayaran',
            [
                ['key' => 'method', 'label' => 'Metode pembayaran', 'format' => 'text'],
                ['key' => 'transactions', 'label' => 'Transaksi selesai', 'format' => 'count'],
                ['key' => 'amount', 'label' => 'Jumlah pembayaran', 'format' => 'money'],
            ],
            $rows,
            [
                ['label' => 'Transaksi selesai', 'value' => $totals['transactions'], 'format' => 'count'],
                ['label' => 'Pembayaran tercatat', 'value' => $totals['amount'], 'format' => 'money'],
            ],
            $totals,
            $page,
            $paginate,
        );
    }

    private function inventoryByDimension(bool $byCategory, int $page, bool $paginate): ReportDataset
    {
        $table = $byCategory ? 'categories' : 'gold_purities';
        $dimension = $byCategory ? 'categories.name' : 'gold_purities.name';
        $query = DB::table('inventory_items')
            ->leftJoin($table, 'inventory_items.'.($byCategory ? 'category_id' : 'gold_purity_id'), '=', "$table.id")
            ->selectRaw("COALESCE($dimension, 'Tidak diketahui') as dimension")
            ->selectRaw('COUNT(*) as item_count')
            ->selectRaw('SUM(CASE WHEN inventory_items.is_active = 1 AND inventory_items.quantity > 0 THEN inventory_items.quantity ELSE 0 END) as available')
            ->selectRaw('0 as reserved')
            ->selectRaw('SUM(CASE WHEN inventory_items.is_active = 1 AND inventory_items.quantity = 0 THEN 1 ELSE 0 END) as sold')
            ->selectRaw('0 as damaged')
            ->selectRaw('SUM(CASE WHEN inventory_items.is_active = 0 THEN 1 ELSE 0 END) as inactive')
            ->selectRaw('SUM(CASE WHEN inventory_items.is_active = 1 AND inventory_items.quantity > 0 THEN inventory_items.weight_grams * inventory_items.quantity ELSE 0 END) as available_weight')
            ->groupBy($dimension)
            ->orderBy($dimension);

        $rows = array_values($query->get()->map(static fn (object $row): array => [
            'dimension' => (string) $row->dimension,
            'item_count' => (int) $row->item_count,
            'available' => (int) $row->available,
            'reserved' => (int) $row->reserved,
            'sold' => (int) $row->sold,
            'damaged' => (int) $row->damaged,
            'inactive' => (int) $row->inactive,
            'available_weight' => (float) $row->available_weight,
        ])->all());
        $totals = $this->sumColumns($rows, ['item_count', 'available', 'reserved', 'sold', 'damaged', 'inactive', 'available_weight']);

        return $this->dataset(
            $byCategory ? 'Inventaris per kategori' : 'Inventaris per kadar emas',
            [
                ['key' => 'dimension', 'label' => $byCategory ? 'Kategori' : 'Kadar emas', 'format' => 'text'],
                ['key' => 'item_count', 'label' => 'Total barang', 'format' => 'count'],
                ['key' => 'available', 'label' => 'Tersedia', 'format' => 'count'],
                ['key' => 'reserved', 'label' => 'Dipesan', 'format' => 'count'],
                ['key' => 'sold', 'label' => 'Terjual', 'format' => 'count'],
                ['key' => 'damaged', 'label' => 'Rusak', 'format' => 'count'],
                ['key' => 'inactive', 'label' => 'Nonaktif', 'format' => 'count'],
                ['key' => 'available_weight', 'label' => 'Berat tersedia', 'format' => 'weight'],
            ],
            $rows,
            [
                ['label' => 'Barang tersedia', 'value' => $totals['available'], 'format' => 'count'],
                ['label' => 'Berat emas tersedia', 'value' => $totals['available_weight'], 'format' => 'weight'],
            ],
            $totals,
            $page,
            $paginate,
            snapshot: true,
        );
    }

    private function stockMovements(CarbonImmutable $start, CarbonImmutable $end, int $page, bool $paginate): ReportDataset
    {
        $rows = DB::table('stock_movements')
            ->select('movement_type')
            ->selectRaw('COUNT(*) as movement_count')
            ->whereBetween('created_at', [$start, $end])
            ->groupBy('movement_type')
            ->orderBy('movement_type')
            ->get()
            ->map(static fn (object $row): array => [
                'movement_type' => StockMovementType::tryFrom((string) $row->movement_type)?->label() ?? (string) $row->movement_type,
                'movement_count' => (int) $row->movement_count,
            ])
            ->all();
        $rows = array_values($rows);
        $totals = $this->sumColumns($rows, ['movement_count']);

        return $this->dataset(
            'Mutasi stok',
            [
                ['key' => 'movement_type', 'label' => 'Jenis mutasi', 'format' => 'text'],
                ['key' => 'movement_count', 'label' => 'Jumlah mutasi', 'format' => 'count'],
            ],
            $rows,
            [['label' => 'Total mutasi', 'value' => $totals['movement_count'], 'format' => 'count']],
            $totals,
            $page,
            $paginate,
        );
    }

    private function customerPurchases(CarbonImmutable $start, CarbonImmutable $end, int $page, bool $paginate): ReportDataset
    {
        $query = $this->customerPurchaseQuery($start, $end);
        $countQuery = (clone $query)->reorder();
        $rowCount = (int) DB::query()->fromSub($countQuery, 'customer_report')->count();

        if ($paginate) {
            $query->forPage($page, self::PAGE_SIZE);
            $perPage = self::PAGE_SIZE;
        } else {
            $perPage = max(1, $rowCount);
        }
        $rows = array_values($query->get()->map(fn (object $row): array => $this->customerPurchaseRow($row))->all());

        return new ReportDataset(
            'Riwayat belanja pelanggan',
            [
                ['key' => 'customer_code', 'label' => 'Kode pelanggan', 'format' => 'text'],
                ['key' => 'name', 'label' => 'Nama pelanggan', 'format' => 'text'],
                ['key' => 'transactions', 'label' => 'Transaksi selesai', 'format' => 'count'],
                ['key' => 'purchase_total', 'label' => 'Total belanja', 'format' => 'money'],
                ['key' => 'last_purchase', 'label' => 'Pembelian terakhir', 'format' => 'text'],
            ],
            $rows,
            [],
            [],
            $rowCount,
            $paginate ? max(1, $page) : 1,
            $perPage,
        );
    }

    private function customerPurchaseQuery(CarbonImmutable $start, CarbonImmutable $end): Builder
    {
        return DB::table('customers')
            ->join('sales', 'sales.customer_id', '=', 'customers.id')
            ->select('customers.customer_code', 'customers.name')
            ->selectRaw('COUNT(sales.id) as transactions, SUM(sales.grand_total) as purchase_total, MAX(sales.transaction_date) as last_purchase')
            ->where('sales.status', SaleStatus::Completed->value)
            ->whereBetween('sales.transaction_date', [$start, $end])
            ->groupBy('customers.id', 'customers.customer_code', 'customers.name')
            ->orderByDesc('purchase_total')
            ->orderBy('customers.name');
    }

    /** @return array<string, int|string> */
    private function customerPurchaseRow(stdClass $row): array
    {
        return [
            'customer_code' => (string) $row->customer_code,
            'name' => (string) $row->name,
            'transactions' => (int) $row->transactions,
            'purchase_total' => (int) $row->purchase_total,
            'last_purchase' => CarbonImmutable::parse((string) $row->last_purchase)->timezone(config('app.timezone'))->format('d/m/Y H:i'),
        ];
    }

    /**
     * @param  Collection<int, stdClass>  $raw
     * @param  list<'transactions'|'revenue'|'discounts'|'acquisition_cost'|'gross_profit'>  $metrics
     * @return list<array{period: string, transactions: int, revenue: int, discounts: int, acquisition_cost: int, gross_profit: int}>
     */
    private function rollupPeriods(Collection $raw, array $metrics, string $grouping): array
    {
        $groups = [];

        foreach ($raw as $record) {
            $date = CarbonImmutable::parse((string) $record->period, config('app.timezone'));
            $period = match ($grouping) {
                'week' => $date->startOfWeek(),
                'month' => $date->startOfMonth(),
                default => $date,
            };
            $key = $period->format('Y-m-d');
            $groups[$key] ??= $this->emptyPeriodRow(match ($grouping) {
                'week' => $period->format('d/m/Y').' – '.$period->endOfWeek()->format('d/m/Y'),
                'month' => $period->isoFormat('MMMM YYYY'),
                default => $period->format('d/m/Y'),
            });

            foreach ($metrics as $metric) {
                $groups[$key][$metric] += (int) $record->{$metric};
            }
        }

        return array_values($groups);
    }

    /** @return array{period: string, transactions: int, revenue: int, discounts: int, acquisition_cost: int, gross_profit: int} */
    private function emptyPeriodRow(string $period): array
    {
        return [
            'period' => $period,
            'transactions' => 0,
            'revenue' => 0,
            'discounts' => 0,
            'acquisition_cost' => 0,
            'gross_profit' => 0,
        ];
    }

    /**
     * @param  list<array<string, int|float|string>>  $rows
     * @param  list<string>  $columns
     * @return array<string, int|float>
     */
    private function sumColumns(array $rows, array $columns): array
    {
        $totals = array_fill_keys($columns, 0);

        foreach ($rows as $row) {
            foreach ($columns as $column) {
                $value = $row[$column] ?? 0;
                $totals[$column] += is_float($value) ? $value : (int) $value;
            }
        }

        return $totals;
    }

    /**
     * @param  list<array{key: string, label: string, format: 'text'|'count'|'money'|'weight'}>  $columns
     * @param  list<array<string, int|float|string>>  $rows
     * @param  list<array{label: string, value: int|float|string, format: 'text'|'count'|'money'|'weight'}>  $summary
     * @param  array<string, int|float>  $totals
     */
    private function dataset(string $title, array $columns, array $rows, array $summary, array $totals, int $page, bool $paginate, bool $snapshot = false): ReportDataset
    {
        $rowCount = count($rows);

        if ($paginate) {
            $rows = array_slice($rows, max(0, $page - 1) * self::PAGE_SIZE, self::PAGE_SIZE);
        }

        return new ReportDataset($title, $columns, $rows, $summary, $totals, $rowCount, max(1, $page), $paginate ? self::PAGE_SIZE : max(1, $rowCount), $snapshot);
    }
}
