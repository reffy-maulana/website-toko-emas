<?php

namespace Tests\Integration\MySql;

use App\Enums\InventoryStatus;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\GoldPurity;
use App\Models\InventoryItem;
use App\Models\Supplier;
use App\Models\User;
use App\Services\SalesService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

final class MySqlTransactionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        if (getenv('MYSQL_TESTS_CONFIRM') !== 'I_HAVE_CREATED_A_DISPOSABLE_GOLD_SHOP_TEST_DATABASE') {
            $this->markTestSkipped('Set MYSQL_TESTS_CONFIRM only after creating a disposable gold_shop_test database.');
        }

        if (getenv('DB_DATABASE') !== 'gold_shop_test') {
            throw new RuntimeException('MySQL integration tests require the isolated gold_shop_test schema.');
        }

        parent::setUp();
    }

    public function test_all_application_tables_use_innodb(): void
    {
        $this->assertSame('mysql', DB::connection()->getDriverName());

        $nonInnoDbTables = DB::select(
            'select TABLE_NAME from information_schema.tables where table_schema = ? and table_type = ? and ENGINE <> ?',
            [DB::connection()->getDatabaseName(), 'BASE TABLE', 'InnoDB'],
        );

        $this->assertSame([], $nonInnoDbTables);
    }

    public function test_checkout_rollback_keeps_inventory_available_and_creates_no_payment(): void
    {
        $admin = $this->admin();
        $item = $this->item($admin);

        try {
            app(SalesService::class)->complete(
                $admin,
                (string) Str::uuid(),
                ['items' => [['inventory_item_id' => $item->id, 'discount_amount' => 0]]],
                PaymentMethod::Cash,
                1,
                null,
            );
            $this->fail('Checkout with an incorrect payment amount must fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('paymentAmount', $exception->errors());
        }

        $this->assertSame(InventoryStatus::Available, $item->fresh()->status);
        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('sale_items', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_successful_checkout_is_idempotent_on_mysql(): void
    {
        $admin = $this->admin();
        $item = $this->item($admin);
        $idempotencyKey = (string) Str::uuid();
        $payload = ['items' => [['inventory_item_id' => $item->id, 'discount_amount' => 0]]];
        $sales = app(SalesService::class);

        $sale = $sales->complete($admin, $idempotencyKey, $payload, PaymentMethod::Cash, 2_500_000, null);
        $duplicate = $sales->complete($admin, $idempotencyKey, ['items' => []], PaymentMethod::Cash, 1, null);

        $this->assertSame($sale->id, $duplicate->id);
        $this->assertSame(InventoryStatus::Sold, $item->fresh()->status);
        $this->assertDatabaseCount('sales', 1);
        $this->assertDatabaseCount('sale_items', 1);
        $this->assertDatabaseCount('payments', 1);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->role = UserRole::Admin;
        $user->save();

        return $user;
    }

    private function item(User $actor): InventoryItem
    {
        $suffix = strtoupper(Str::random(8));
        $category = Category::query()->create([
            'name' => 'Cincin '.$suffix,
            'code' => 'cincin-'.$suffix,
            'is_active' => true,
        ]);
        $purity = GoldPurity::query()->create([
            'name' => 'Emas 22K '.$suffix,
            'karat' => '22.00',
            'is_active' => true,
        ]);
        $supplier = Supplier::query()->create([
            'name' => 'Pemasok '.$suffix,
            'is_active' => true,
        ]);

        return InventoryItem::query()->create([
            'sku' => 'EM-'.$suffix,
            'qr_token' => (string) Str::uuid(),
            'name' => 'Cincin '.$suffix,
            'category_id' => $category->id,
            'gold_purity_id' => $purity->id,
            'supplier_id' => $supplier->id,
            'weight_grams' => '2.000',
            'purchase_cost' => 100_000,
            'pricing_type' => 'fixed',
            'fixed_selling_price' => 2_500_000,
            'making_fee' => 0,
            'received_at' => now(),
            'status' => InventoryStatus::Available,
            'created_by' => $actor->id,
        ]);
    }
}
