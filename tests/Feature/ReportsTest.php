<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\ReportType;
use App\Enums\UserRole;
use App\Livewire\Reports\Index as ReportsIndex;
use App\Models\Category;
use App\Models\Customer;
use App\Models\GoldPurity;
use App\Models\InventoryItem;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Services\ReportService;
use App\Services\SalesService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_reports_cover_sales_inventory_movements_and_customer_purchase_history(): void
    {
        $owner = $this->userWithRole(UserRole::Owner);
        $categoryOne = Category::query()->create(['name' => 'Cincin Uji', 'code' => 'cincin-uji', 'is_active' => true]);
        $categoryTwo = Category::query()->create(['name' => 'Kalung Uji', 'code' => 'kalung-uji', 'is_active' => true]);
        $purity = GoldPurity::query()->create(['name' => 'Emas Uji', 'karat' => '22.00', 'is_active' => true]);
        $supplier = Supplier::query()->create(['name' => 'Pemasok Uji', 'is_active' => true]);
        $first = $this->createItem($owner, $categoryOne, $purity, $supplier, 'CINCIN', 1_000_000, 2_500_000, '2.000');
        $second = $this->createItem($owner, $categoryTwo, $purity, $supplier, 'KALUNG', 500_000, 1_500_000, '3.000');
        $customer = Customer::query()->create([
            'customer_code' => 'CUS-UJI-001',
            'name' => 'Pelanggan Laporan',
            'phone' => '081200000001',
        ]);
        $sale = app(SalesService::class)->complete(
            $owner,
            (string) Str::uuid(),
            [
                'items' => [
                    ['inventory_item_id' => $first->id, 'discount_amount' => 0],
                    ['inventory_item_id' => $second->id, 'discount_amount' => 0],
                ],
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'customer_phone' => $customer->phone,
                'order_discount_amount' => 400_000,
            ],
            PaymentMethod::Cash,
            3_600_000,
            null,
        );
        $from = CarbonImmutable::now()->startOfDay();
        $to = CarbonImmutable::now()->endOfDay();
        $reports = app(ReportService::class);

        $sales = $reports->generate(ReportType::Sales, $from, $to, 'day', $owner, paginate: false);
        $this->assertSame(3_600_000, $sales->totals['revenue']);
        $this->assertSame(400_000, $sales->totals['discounts']);
        $this->assertFalse($sales->snapshot);

        $weeklySales = $reports->generate(ReportType::Sales, $from, $to, 'week', $owner, paginate: false);
        $monthlySales = $reports->generate(ReportType::Sales, $from, $to, 'month', $owner, paginate: false);
        $this->assertSame(3_600_000, $weeklySales->totals['revenue']);
        $this->assertSame(3_600_000, $monthlySales->totals['revenue']);

        $categories = $reports->generate(ReportType::SalesByCategory, $from, $to, 'day', $owner, paginate: false);
        $this->assertSame(3_600_000, $categories->totals['net_revenue']);
        $this->assertSame(2, $categories->totals['quantity']);
        $categoryRevenues = collect($categories->rows)->keyBy('category');
        $this->assertSame(2_250_000, $categoryRevenues->get('Cincin Uji')['net_revenue']);
        $this->assertSame(1_350_000, $categoryRevenues->get('Kalung Uji')['net_revenue']);

        $paymentMethods = $reports->generate(ReportType::PaymentMethods, $from, $to, 'day', $owner, paginate: false);
        $this->assertSame(3_600_000, $paymentMethods->totals['amount']);
        $this->assertSame(1, $paymentMethods->totals['transactions']);

        $profit = $reports->generate(ReportType::GrossProfit, $from, $to, 'day', $owner, paginate: false);
        $this->assertSame(2_100_000, $profit->totals['gross_profit']);
        $this->assertSame(1_500_000, $profit->totals['acquisition_cost']);

        $inventoryByCategory = $reports->generate(ReportType::InventoryByCategory, $from, $to, 'day', $owner, paginate: false);
        $this->assertTrue($inventoryByCategory->snapshot);
        $this->assertSame(2, $inventoryByCategory->totals['sold']);
        $this->assertSame(0.0, $inventoryByCategory->totals['available_weight']);

        $movementReport = $reports->generate(ReportType::StockMovements, $from, $to, 'day', $owner, paginate: false);
        $this->assertSame(2, $movementReport->totals['movement_count']);

        $customerReport = $reports->generate(ReportType::CustomerPurchases, $from, $to, 'day', $owner, paginate: false);
        $this->assertSame('CUS-UJI-001', $customerReport->rows[0]['customer_code']);
        $this->assertSame(3_600_000, $customerReport->rows[0]['purchase_total']);
        $this->assertNotNull($sale->invoice_number);
    }

    public function test_cancelled_sales_are_excluded_and_only_owner_can_open_gross_profit_reports(): void
    {
        $owner = $this->userWithRole(UserRole::Owner);
        $admin = $this->userWithRole(UserRole::Admin);
        $item = $this->createItem($owner, null, null, null, 'BATAL', 300_000, 900_000, '1.500');
        $sale = $this->completeSale($owner, $item);
        app(SalesService::class)->cancel($sale, $owner, 'Pembatalan uji laporan.', true, true);

        $query = ['type' => 'gross-profit', 'from' => now()->format('Y-m-d'), 'to' => now()->format('Y-m-d'), 'grouping' => 'day'];
        $this->actingAs($admin)->get(route('reports.export', $query))->assertForbidden();
        $this->actingAs($owner)->get(route('reports.export', $query))->assertDownload();

        $dataset = app(ReportService::class)->generate(
            ReportType::GrossProfit,
            CarbonImmutable::now()->startOfDay(),
            CarbonImmutable::now()->endOfDay(),
            'day',
            $owner,
            paginate: false,
        );
        $this->assertSame(0, $dataset->totals['transactions']);
        $this->assertSame(0, $dataset->totals['gross_profit']);
    }

    public function test_report_filters_and_printable_output_are_available_to_admins(): void
    {
        $admin = $this->userWithRole(UserRole::Admin);
        $this->actingAs($admin);

        Livewire::test(ReportsIndex::class)
            ->assertSee('Laporan toko')
            ->assertSee('Inventaris per kadar emas')
            ->set('dateFrom', '2024-01-01')
            ->set('dateTo', '2026-11-29')
            ->call('applyFilters')
            ->assertHasErrors('dateTo');

        $this->get(route('reports.print', [
            'type' => 'inventory-by-category',
            'from' => now()->format('Y-m-d'),
            'to' => now()->format('Y-m-d'),
        ]))->assertOk()->assertSee('Inventaris per kategori')->assertSee('Snapshot stok saat ini');

        $this->get(route('reports.export', [
            'type' => 'inventory-by-purity',
            'from' => now()->format('Y-m-d'),
            'to' => now()->format('Y-m-d'),
        ]))->assertDownload();
    }

    private function createItem(
        User $actor,
        ?Category $category,
        ?GoldPurity $purity,
        ?Supplier $supplier,
        string $suffix,
        int $purchaseCost,
        int $sellingPrice,
        string $weight,
    ): InventoryItem {
        $suffix = strtoupper($suffix.'-'.Str::random(5));
        $category ??= Category::query()->create(['name' => 'Kategori '.$suffix, 'code' => 'kategori-'.strtolower($suffix), 'is_active' => true]);
        $purity ??= GoldPurity::query()->create(['name' => 'Kadar '.$suffix, 'karat' => '18.00', 'is_active' => true]);
        $supplier ??= Supplier::query()->create(['name' => 'Pemasok '.$suffix, 'is_active' => true]);

        return InventoryItem::query()->create([
            'sku' => 'EM-'.$suffix,
            'qr_token' => (string) Str::uuid(),
            'name' => 'Barang '.$suffix,
            'category_id' => $category->id,
            'gold_purity_id' => $purity->id,
            'supplier_id' => $supplier->id,
            'weight_grams' => $weight,
            'purchase_cost' => $purchaseCost,
            'pricing_type' => 'fixed',
            'fixed_selling_price' => $sellingPrice,
            'total_selling_price_override' => null,
            'making_fee' => 0,
            'received_at' => now(),
            'status' => 'available',
            'created_by' => $actor->id,
        ]);
    }

    public function test_multi_quantity_sales_are_accurately_reflected_in_profit_category_and_inventory_reports(): void
    {
        $owner = $this->userWithRole(UserRole::Owner);
        $item = $this->createItem($owner, null, null, null, 'MQ', 1_000_000, 1_500_000, '2.000');
        $item->forceFill(['quantity' => 5, 'is_active' => true])->save();

        app(SalesService::class)->complete(
            $owner,
            (string) Str::uuid(),
            ['items' => [['inventory_item_id' => $item->id, 'quantity' => 3, 'discount_amount' => 0]]],
            PaymentMethod::Cash,
            4_500_000,
            null,
        );

        $service = app(ReportService::class);
        $profit = $service->generate(ReportType::GrossProfit, now()->startOfDay(), now()->endOfDay(), 'day', $owner, paginate: false);
        $this->assertSame(4_500_000, $profit->totals['revenue']);
        $this->assertSame(3_000_000, $profit->totals['acquisition_cost']);
        $this->assertSame(1_500_000, $profit->totals['gross_profit']);

        $category = $service->generate(ReportType::SalesByCategory, now()->startOfDay(), now()->endOfDay(), 'day', $owner, paginate: false);
        $this->assertSame(3, $category->totals['quantity']);

        $inventory = $service->generate(ReportType::InventoryByCategory, now()->startOfDay(), now()->endOfDay(), 'day', $owner, paginate: false);
        $this->assertSame(2, $inventory->totals['available']);
        $this->assertSame(4.0, (float) $inventory->totals['available_weight']);

        $dashboard = app(\App\Services\DashboardService::class)->summary($owner);
        $this->assertSame(2, $dashboard['availableItems']);
        $this->assertSame(4.0, (float) $dashboard['availableGoldWeight']);
    }

    private function completeSale(User $actor, InventoryItem $item): Sale
    {
        return app(SalesService::class)->complete(
            $actor,
            (string) Str::uuid(),
            ['items' => [['inventory_item_id' => $item->id, 'discount_amount' => 0]]],
            PaymentMethod::Cash,
            (int) $item->fixed_selling_price,
            null,
        );
    }

    private function userWithRole(UserRole $role): User
    {
        $user = User::factory()->create();
        $user->role = $role;
        $user->save();

        return $user;
    }
}
