<?php

namespace Tests\Feature;

use App\Enums\InventoryStatus;
use App\Enums\PaymentMethod;
use App\Enums\SaleStatus;
use App\Enums\StockMovementType;
use App\Enums\UserRole;
use App\Livewire\Customers\Index;
use App\Livewire\Sales\History;
use App\Livewire\Sales\PointOfSale;
use App\Models\Category;
use App\Models\Customer;
use App\Models\GoldPrice;
use App\Models\GoldPurity;
use App\Models\InventoryItem;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Services\CustomerService;
use App\Services\SalesService;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class SalesTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_cashier_can_use_pos_and_quick_create_customer_but_cannot_open_customer_management(): void
    {
        $cashier = $this->userWithRole(UserRole::Cashier);
        $this->actingAs($cashier);

        $this->get(route('sales.pos'))->assertOk();
        $this->get(route('sales.history'))->assertOk();
        $this->get(route('customers.index'))->assertForbidden();

        Livewire::test(PointOfSale::class)
            ->call('openQuickCustomerForm')
            ->set('quickCustomerName', 'Dina Pembeli')
            ->set('quickCustomerPhone', '081234567890')
            ->call('createQuickCustomer')
            ->assertHasNoErrors()
            ->assertSet('customerName', 'Dina Pembeli');

        $customer = Customer::query()->firstOrFail();
        $this->assertSame('081234567890', $customer->phone);
        $this->assertStringStartsWith('CUS-', $customer->customer_code);
    }

    public function test_admin_can_manage_customer_and_view_completed_purchase_history(): void
    {
        $admin = $this->userWithRole(UserRole::Admin);
        $customer = app(CustomerService::class)->create(['name' => 'Ayu Pelanggan'], $admin);
        $item = $this->createItem($admin, ['purchase_cost' => 1_000_000]);
        $sale = $this->completeSale($admin, $item, ['customer_id' => $customer->id]);
        $this->actingAs($admin);

        $this->get(route('customers.index'))->assertOk();
        $this->get(route('customers.show', $customer->id))
            ->assertOk()
            ->assertSee('Ayu Pelanggan')
            ->assertSee('Pembelian selesai')
            ->assertSee('Rp2.500.000');

        Livewire::test(Index::class)
            ->call('edit', $customer->id)
            ->set('name', 'Ayu Pembeli')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Ayu Pelanggan', $sale->customer_name_snapshot);
        $this->assertSame('Ayu Pembeli', $customer->fresh()->name);
    }

    public function test_checkout_uses_current_price_snapshots_exact_payment_and_is_idempotent(): void
    {
        CarbonImmutable::setTestNow('2026-11-29 10:00:00');
        $admin = $this->userWithRole(UserRole::Admin);
        $item = $this->createItem($admin, [
            'weight_grams' => '2.000',
            'purchase_cost' => 1_900_000,
            'pricing_type' => 'per_gram',
            'fixed_selling_price' => null,
            'making_fee' => 50_000,
        ]);
        GoldPrice::query()->create([
            'gold_purity_id' => $item->gold_purity_id,
            'selling_price_per_gram' => 1_500_000,
            'effective_at' => now()->subHour(),
            'created_by' => $admin->id,
        ]);
        GoldPrice::query()->create([
            'gold_purity_id' => $item->gold_purity_id,
            'selling_price_per_gram' => 1_600_000,
            'effective_at' => now()->subMinute(),
            'created_by' => $admin->id,
        ]);
        $customer = app(CustomerService::class)->create(['name' => 'Rani'], $admin);
        $idempotencyKey = (string) Str::uuid();
        $payload = [
            'items' => [['inventory_item_id' => $item->id, 'discount_amount' => 100_000]],
            'customer_id' => $customer->id,
            'customer_name' => '',
            'customer_phone' => '',
            'order_discount_amount' => 50_000,
            'notes' => 'Pembelian langsung',
        ];

        $sales = app(SalesService::class);
        $sales->saveDraft($admin, $idempotencyKey, $payload);
        $sale = $sales->complete($admin, $idempotencyKey, $payload, PaymentMethod::BankTransfer, 3_100_000, 'TRX-081');

        $this->assertSame(SaleStatus::Completed, $sale->status);
        $this->assertNotContains($sale->id, array_map(fn (Sale $draft) => $draft->id, $sales->draftsFor($admin)));
        $this->assertSame('INV-20261129-0001', $sale->invoice_number);
        $this->assertSame(3_250_000, $sale->subtotal);
        $this->assertSame(150_000, $sale->discount_amount);
        $this->assertSame(3_100_000, $sale->grand_total);
        $this->assertSame(3_100_000, $sale->paid_amount);
        $this->assertSame(0, $sale->change_amount);
        $this->assertSame('Rani', $sale->customer_name_snapshot);
        $this->assertSame(1_600_000, $sale->items->firstOrFail()->gold_price_per_gram_snapshot);
        $this->assertSame(3_250_000, $sale->items->firstOrFail()->unit_price);
        $this->assertSame(1_900_000, $sale->items->firstOrFail()->purchase_cost_snapshot);
        $this->assertSame(InventoryStatus::Sold, $item->fresh()->status);
        $this->assertSame(PaymentMethod::BankTransfer, $sale->payment->payment_method);
        $this->assertSame('TRX-081', $sale->payment->reference_number);

        $duplicate = $sales->complete($admin, $idempotencyKey, ['items' => []], PaymentMethod::Cash, 1, null);

        $this->assertSame($sale->id, $duplicate->id);
        $this->assertSame(1, Sale::query()->count());
        $this->assertSame(1, Payment::query()->count());
        $this->assertDatabaseHas('stock_movements', [
            'inventory_item_id' => $item->id,
            'movement_type' => StockMovementType::Sold->value,
            'reference_type' => Sale::class,
            'reference_id' => $sale->id,
        ]);
    }

    public function test_cashier_can_discard_own_draft_without_affecting_inventory(): void
    {
        $cashier = $this->userWithRole(UserRole::Cashier);
        $item = $this->createItem($cashier, ['purchase_cost' => 100_000]);
        $sales = app(SalesService::class);
        $draft = $sales->saveDraft($cashier, (string) Str::uuid(), [
            'items' => [['inventory_item_id' => $item->id, 'discount_amount' => 0]],
        ]);

        $this->actingAs($cashier);
        Livewire::test(PointOfSale::class)->call('resumeDraft', $draft->id)->call('discardDraft', $draft->id)
            ->assertHasNoErrors()->assertSet('cart', []);

        $this->assertSame(SaleStatus::Discarded, $draft->fresh()->status);
        $this->assertSame([], $sales->draftsFor($cashier));
        $this->assertSame(InventoryStatus::Available, $item->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'sale.draft_discarded', 'entity_id' => $draft->id]);
    }

    public function test_discard_rejects_another_cashiers_draft_and_completed_sales(): void
    {
        $cashier = $this->userWithRole(UserRole::Cashier);
        $other = $this->userWithRole(UserRole::Cashier);
        $item = $this->createItem($cashier, ['purchase_cost' => 100_000]);
        $sales = app(SalesService::class);
        $key = (string) Str::uuid();
        $payload = ['items' => [['inventory_item_id' => $item->id, 'discount_amount' => 0]]];
        $draft = $sales->saveDraft($cashier, $key, $payload);

        try {
            $sales->discardDraft($other, $draft->id);
            $this->fail('A cashier cannot discard another cashier’s draft.');
        } catch (ValidationException) {
            $this->assertSame(SaleStatus::Draft, $draft->fresh()->status);
        }

        $sale = $sales->complete($cashier, $key, $payload, PaymentMethod::Cash, 2_500_000, null);
        try {
            $sales->discardDraft($cashier, $sale->id);
            $this->fail('Completed sales cannot be discarded.');
        } catch (ValidationException) {
            $this->assertSame(SaleStatus::Completed, $sale->fresh()->status);
            $this->assertDatabaseHas('payments', ['sale_id' => $sale->id]);
        }
    }

    public function test_checkout_rejects_underpayment_non_cash_overpayment_and_items_without_cost(): void
    {
        $admin = $this->userWithRole(UserRole::Admin);
        $item = $this->createItem($admin, ['purchase_cost' => 100_000]);
        $sales = app(SalesService::class);
        $payload = ['items' => [['inventory_item_id' => $item->id, 'discount_amount' => 0]]];

        try {
            $sales->complete($admin, (string) Str::uuid(), $payload, PaymentMethod::Cash, 2_499_999, null);
            $this->fail('Cash checkout must reject underpayment.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('paymentAmount', $exception->errors());
        }

        foreach ([2_499_999, 2_500_001] as $amount) {
            try {
                $sales->complete($admin, (string) Str::uuid(), $payload, PaymentMethod::BankTransfer, $amount, null);
                $this->fail('Non-cash checkout must require exact payment.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('paymentAmount', $exception->errors());
            }
        }

        $itemWithoutCost = $this->createItem($admin);

        try {
            $sales->complete(
                $admin,
                (string) Str::uuid(),
                ['items' => [['inventory_item_id' => $itemWithoutCost->id, 'discount_amount' => 0]]],
                PaymentMethod::Cash,
                2_500_000,
                null,
            );
            $this->fail('Checkout must reject inventory without a purchase cost.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('cart', $exception->errors());
        }

        $this->assertSame(InventoryStatus::Available, $item->fresh()->status);
        $this->assertSame(InventoryStatus::Available, $itemWithoutCost->fresh()->status);
        $this->assertSame(0, Sale::query()->count());
        $this->assertSame(0, Payment::query()->count());

        $cashSale = $sales->complete($admin, (string) Str::uuid(), $payload, PaymentMethod::Cash, 2_600_000, null);
        $this->assertSame(2_500_000, $cashSale->grand_total);
        $this->assertSame(2_600_000, $cashSale->paid_amount);
        $this->assertSame(100_000, $cashSale->change_amount);
        $this->assertSame(InventoryStatus::Sold, $item->fresh()->status);
    }

    public function test_pos_checkout_uploads_compressed_proof_and_opens_receipt_modal(): void
    {
        Storage::fake('local');
        $cashier = $this->userWithRole(UserRole::Cashier);
        $item = $this->createItem($cashier, ['purchase_cost' => 1_800_000]);
        $proof = UploadedFile::fake()->image('bukti-bayar.jpg', 2400, 1800);

        $component = Livewire::actingAs($cashier)
            ->test(PointOfSale::class)
            ->call('addItem', $item->id)
            ->call('startCheckout')
            ->set('paymentMethod', PaymentMethod::Cash->value)
            ->set('paymentAmount', '2600000')
            ->set('paymentProof', $proof)
            ->call('completeSale')
            ->assertHasNoErrors()
            ->assertSet('showCheckout', false)
            ->assertSet('showReceiptModal', true);

        $saleId = $component->get('completedSaleId');
        $sale = Sale::query()->findOrFail($saleId);

        $this->assertSame(2_500_000, $sale->grand_total);
        $this->assertSame(2_600_000, $sale->paid_amount);
        $this->assertSame(100_000, $sale->change_amount);
        $this->assertNotNull($sale->proof_path);
        Storage::disk('local')->assertExists($sale->proof_path);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'sale.proof_uploaded',
            'entity_type' => Sale::class,
            'entity_id' => $sale->id,
        ]);
    }

    public function test_cashier_cannot_apply_discounts_even_when_request_is_tampered(): void
    {
        $cashier = $this->userWithRole(UserRole::Cashier);
        $item = $this->createItem($cashier, ['purchase_cost' => 100_000]);

        try {
            app(SalesService::class)->saveDraft($cashier, (string) Str::uuid(), [
                'items' => [['inventory_item_id' => $item->id, 'discount_amount' => 1]],
            ]);
            $this->fail('Cashiers cannot apply a discount.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('discount', $exception->errors());
        }

        $this->assertSame(0, Sale::query()->count());
    }

    public function test_only_owner_can_cancel_and_cancellation_preserves_sale_and_payment(): void
    {
        $owner = $this->userWithRole(UserRole::Owner);
        $cashier = $this->userWithRole(UserRole::Cashier);
        $item = $this->createItem($owner, ['purchase_cost' => 1_000_000]);
        $sale = $this->completeSale($owner, $item);

        try {
            app(SalesService::class)->cancel($sale, $cashier, 'Tidak jadi.', true, true);
            $this->fail('Cashiers cannot cancel completed sales.');
        } catch (AuthorizationException) {
            $this->assertSame(SaleStatus::Completed, $sale->fresh()->status);
        }

        try {
            app(SalesService::class)->cancel($sale, $owner, 'Pengembalian diproses.', false, true);
            $this->fail('Cancellation requires refund confirmation.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('cancellationConfirmation', $exception->errors());
        }

        app(SalesService::class)->cancel($sale, $owner, 'Pengembalian diproses.', true, true);

        $this->assertSame(SaleStatus::Cancelled, $sale->fresh()->status);
        $this->assertSame(InventoryStatus::Available, $item->fresh()->status);
        $this->assertSame(1, Payment::query()->where('sale_id', $sale->id)->count());
        $this->assertSame(2, StockMovement::query()->where('inventory_item_id', $item->id)->count());
        $this->assertDatabaseHas('stock_movements', [
            'inventory_item_id' => $item->id,
            'movement_type' => StockMovementType::SaleCancelled->value,
            'previous_status' => InventoryStatus::Sold->value,
            'new_status' => InventoryStatus::Available->value,
        ]);
    }

    public function test_purchase_cost_is_hidden_from_admin_sale_detail(): void
    {
        $owner = $this->userWithRole(UserRole::Owner);
        $item = $this->createItem($owner, ['purchase_cost' => 1_234_567]);
        $sale = $this->completeSale($owner, $item);

        $this->actingAs($this->userWithRole(UserRole::Admin));
        $this->get(route('sales.show', $sale->id))->assertOk()->assertDontSee('Rp1.234.567');

        $this->actingAs($owner);
        $this->get(route('sales.show', $sale->id))->assertOk()->assertSee('Rp1.234.567');
    }

    /** @param array<string, mixed> $attributes */
    private function createItem(User $actor, array $attributes = []): InventoryItem
    {
        $suffix = strtoupper(Str::random(8));
        $category = Category::query()->create(['name' => 'Cincin '.$suffix, 'code' => 'cincin-'.$suffix, 'is_active' => true]);
        $purity = GoldPurity::query()->create(['name' => 'Emas 22K '.$suffix, 'karat' => '22.00', 'is_active' => true]);
        $supplier = Supplier::query()->create(['name' => 'Pemasok '.$suffix, 'is_active' => true]);

        return InventoryItem::query()->create([
            'sku' => 'EM-'.$suffix,
            'qr_token' => (string) Str::uuid(),
            'name' => 'Cincin '.$suffix,
            'category_id' => $category->id,
            'gold_purity_id' => $purity->id,
            'supplier_id' => $supplier->id,
            'weight_grams' => '2.000',
            'purchase_cost' => null,
            'pricing_type' => 'fixed',
            'fixed_selling_price' => 2_500_000,
            'total_selling_price_override' => null,
            'making_fee' => 0,
            'received_at' => now(),
            'status' => InventoryStatus::Available,
            'created_by' => $actor->id,
            ...$attributes,
        ]);
    }

    public function test_sales_history_can_open_and_close_pdf_receipt_preview_modal(): void
    {
        $cashier = $this->userWithRole(UserRole::Cashier);
        $item = $this->createItem($cashier, ['purchase_cost' => 1_800_000]);
        $sale = $this->completeSale($cashier, $item);

        Livewire::actingAs($cashier)
            ->test(History::class)
            ->assertSee($sale->invoice_number)
            ->assertSee('Unduh Nota')
            ->call('openReceiptPreview', $sale->id)
            ->assertSet('showReceiptModal', true)
            ->assertSet('previewSaleId', $sale->id)
            ->assertSet('previewInvoiceNumber', $sale->invoice_number)
            ->assertSee(route('sales.receipt', $sale->id))
            ->call('closeReceiptPreview')
            ->assertSet('showReceiptModal', false)
            ->assertSet('previewSaleId', null);
    }

    public function test_multi_quantity_pos_sale_decrements_stock_and_cancel_restores_it(): void
    {
        $owner = $this->userWithRole(UserRole::Owner);
        $item = $this->createItem($owner, [
            'purchase_cost' => 1_800_000,
            'fixed_selling_price' => 2_500_000,
            'quantity' => 5,
            'unit' => 'pasang',
            'is_active' => true,
        ]);

        $component = Livewire::actingAs($owner)
            ->test(PointOfSale::class)
            ->call('addItem', $item->id)
            ->call('incrementItem', $item->id)
            ->call('startCheckout')
            ->set('paymentMethod', PaymentMethod::Cash->value)
            ->set('paymentAmount', '5000000')
            ->call('completeSale')
            ->assertHasNoErrors();

        $sale = Sale::query()->findOrFail($component->get('completedSaleId'));
        $this->assertSame(5_000_000, $sale->grand_total);
        $this->assertSame(2, $sale->items()->first()->quantity);
        $this->assertSame('pasang', $sale->items()->first()->unit_snapshot);
        $this->assertSame(3, $item->fresh()->quantity);
        $this->assertSame(InventoryStatus::Available, $item->fresh()->status);

        app(SalesService::class)->cancel($sale, $owner, 'Pelanggan batal beli', true, true);
        $this->assertSame(5, $item->fresh()->quantity);
        $this->assertDatabaseHas('stock_movements', [
            'inventory_item_id' => $item->id,
            'movement_type' => StockMovementType::SaleCancelled->value,
            'previous_quantity' => 3,
            'new_quantity' => 5,
            'quantity_delta' => 2,
        ]);
    }

    /** @param array<string, mixed> $payload */
    private function completeSale(User $actor, InventoryItem $item, array $payload = []): Sale
    {
        $data = array_replace_recursive([
            'items' => [['inventory_item_id' => $item->id, 'discount_amount' => 0]],
            'customer_id' => null,
            'customer_name' => '',
            'customer_phone' => '',
            'order_discount_amount' => 0,
            'notes' => '',
        ], $payload);

        return app(SalesService::class)->complete(
            $actor,
            (string) Str::uuid(),
            $data,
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
