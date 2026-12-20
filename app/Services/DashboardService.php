<?php

namespace App\Services;

use App\Enums\Ability;
use App\Enums\ReportType;
use App\Enums\SaleStatus;
use App\Models\Buyback;
use App\Models\InventoryItem;
use App\Models\Sale;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DashboardService
{
    public function __construct(private readonly ReportService $reportService) {}

    /** @return array<string, mixed> */
    public function summary(User $actor): array
    {
        Gate::forUser($actor)->authorize(Ability::AccessDashboard->value);
        $now = CarbonImmutable::now(config('app.timezone'));
        $todayStart = $now->startOfDay();
        $todayEnd = $now->endOfDay();
        $completedToday = Sale::query()
            ->where('status', SaleStatus::Completed->value)
            ->whereBetween('transaction_date', [$todayStart, $todayEnd]);
        $availableItems = InventoryItem::query()
            ->where('is_active', true)
            ->where('quantity', '>', 0);
        $todayBuybacks = $actor->can(Ability::ManageBuybacks->value)
            ? Buyback::query()->whereBetween('transaction_date', [$todayStart, $todayEnd])
            : null;
        $trendStart = $now->subDays(6)->startOfDay();
        $dailySales = DB::table('sales')
            ->selectRaw('DATE(transaction_date) as period, SUM(grand_total) as revenue')
            ->where('status', SaleStatus::Completed->value)
            ->whereBetween('transaction_date', [$trendStart, $todayEnd])
            ->groupByRaw('DATE(transaction_date)')
            ->orderBy('period')
            ->get()
            ->keyBy('period');
        $labels = [];
        $revenues = [];

        for ($daysAgo = 6; $daysAgo >= 0; $daysAgo--) {
            $date = $now->subDays($daysAgo);
            $key = $date->format('Y-m-d');
            $labels[] = $date->isoFormat('ddd DD/MM');
            $revenues[] = (int) ($dailySales->get($key)->revenue ?? 0);
        }

        $monthlyGrossProfit = null;

        if ($actor->can(Ability::ViewGrossProfit->value)) {
            $grossProfit = $this->reportService->generate(
                ReportType::GrossProfit,
                $now->startOfMonth(),
                $now,
                'day',
                $actor,
                paginate: false,
            );
            $monthlyGrossProfit = $grossProfit->totals['gross_profit'] ?? 0;
        }

        return [
            'todayRevenue' => (int) (clone $completedToday)->sum('grand_total'),
            'todayTransactions' => (int) (clone $completedToday)->count(),
            'todayBuybackTotal' => $todayBuybacks !== null ? (int) (clone $todayBuybacks)->sum('total_amount') : null,
            'todayBuybackCount' => $todayBuybacks !== null ? (int) (clone $todayBuybacks)->count() : null,
            'availableItems' => (int) (clone $availableItems)->sum('quantity'),
            'availableGoldWeight' => (float) ((clone $availableItems)->selectRaw('COALESCE(SUM(weight_grams * quantity), 0) as total_weight')->value('total_weight') ?? 0),
            'monthlyGrossProfit' => $monthlyGrossProfit,
            'chartLabels' => $labels,
            'chartRevenues' => $revenues,
            'recentSales' => Sale::query()
                ->select(['id', 'invoice_number', 'customer_name_snapshot', 'cashier_id', 'transaction_date', 'grand_total'])
                ->with('cashier:id,name')
                ->where('status', SaleStatus::Completed->value)
                ->orderByDesc('transaction_date')
                ->orderByDesc('id')
                ->limit(6)
                ->get(),
            'generatedAt' => $now,
        ];
    }
}
