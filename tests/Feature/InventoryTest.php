<?php

namespace Tests\Feature;

use App\Enums\InventoryStatus;
use App\Enums\StockMovementType;
use App\Enums\UserRole;
use App\Livewire\Inventory\Index;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\GoldPrice;
use App\Models\GoldPurity;
use App\Models\InventoryItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use LogicException;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_inventory_pages_and_cashier_cannot(): void
    {
        $admin = $this->userWithRole(UserRole::Admin);
        $this->actingAs($admin);

        $this->get(route('inventory.index'))->assertOk();

        $item = $this->createItem($admin);
        $this->get(route('inventory.show', $item->id))->assertOk();

        $this->actingAs($this->userWithRole(UserRole::Cashier));
        $this->get(route('inventory.index'))->assertForbidden();
        $this->get(route('inventory.show', $item->id))->assertForbidden();
    }

    public function test_inventory_creation_generates_identifiers_and_records_initial_stock_and_audit(): void
    {
        Storage::fake('public');
        $owner = $this->userWithRole(UserRole::Owner);
        $this->actingAs($owner);
        [$category, $purity, $supplier] = $this->references();

        Livewire::test(Index::class)
            ->call('create')
            ->set('name', 'Cincin Emas Polos')
            ->set('categoryId', (string) $category->id)
            ->set('goldPurityId', (string) $purity->id)
            ->set('supplierId', (string) $supplier->id)
            ->set('weightGrams', '2.350')
            ->set('purchaseCost', '2100000')
            ->set('pricingType', 'per_gram')
            ->set('totalSellingPriceOverride', '2600000')
            ->set('makingFee', '50000')
            ->set('receivedAt', now()->format('Y-m-d\\TH:i'))
            ->set('image', UploadedFile::fake()->image('ring.jpg', 300, 300))
            ->call('save')
            ->assertHasNoErrors();

        $item = InventoryItem::query()->firstOrFail();

        $this->assertMatchesRegularExpression('/^EM-[A-Z0-9]{12}$/', $item->sku);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $item->qr_token);
        $this->assertSame(InventoryStatus::Available, $item->status);
        $this->assertSame(2_100_000, $item->purchase_cost);
        $this->assertSame(1, InventoryItem::query()->distinct('sku')->count('sku'));
        $this->assertSame(1, InventoryItem::query()->distinct('qr_token')->count('qr_token'));
        Storage::disk('public')->assertExists($item->image_path);

        $this->assertDatabaseHas('stock_movements', [
            'inventory_item_id' => $item->id,
            'movement_type' => StockMovementType::StockIn->value,
            'previous_status' => null,
            'new_status' => InventoryStatus::Available->value,
            'created_by' => $owner->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $owner->id,
            'action' => 'inventory.created',
            'entity_type' => InventoryItem::class,
            'entity_id' => $item->id,
        ]);
        $this->assertArrayNotHasKey('purchase_cost', AuditLog::query()->firstOrFail()->new_values ?? []);
    }

    public function test_admin_cannot_write_or_view_purchase_cost(): void
    {
        $owner = $this->userWithRole(UserRole::Owner);
        $item = $this->createItem($owner, ['purchase_cost' => 1_234_567]);
        $admin = $this->userWithRole(UserRole::Admin);
        $this->actingAs($admin);

        $this->get(route('inventory.show', $item->id))->assertOk()->assertDontSee('Rp1.234.567');

        Livewire::test(Index::class)
            ->call('edit', $item->id)
            ->set('purchaseCost', '9999999')
            ->set('name', 'Cincin Diperbarui')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(1_234_567, $item->fresh()->purchase_cost);
    }

    public function test_price_uses_effective_gold_price_and_total_override(): void
    {
        $admin = $this->userWithRole(UserRole::Admin);
        [$category, $purity] = $this->references();
        GoldPrice::query()->create([
            'gold_purity_id' => $purity->id,
            'selling_price_per_gram' => 1_500_000,
            'effective_at' => now()->subHour(),
            'created_by' => $admin->id,
        ]);
        $this->actingAs($admin);

        Livewire::test(Index::class)
            ->call('create')
            ->set('name', 'Gelang Emas')
            ->set('categoryId', (string) $category->id)
            ->set('goldPurityId', (string) $purity->id)
            ->set('weightGrams', '2.000')
            ->set('pricingType', 'per_gram')
            ->set('makingFee', '10000')
            ->set('totalSellingPriceOverride', null)
            ->set('receivedAt', now()->format('Y-m-d\\TH:i'))
            ->call('save')
            ->assertHasNoErrors();

        Livewire::test(Index::class)->assertSee('Rp3.010.000');

        $item = InventoryItem::query()->firstOrFail();
        Livewire::test(Index::class)
            ->call('edit', $item->id)
            ->set('totalSellingPriceOverride', '2800000')
            ->call('save')
            ->assertHasNoErrors();

        Livewire::test(Index::class)->assertSee('Rp2.800.000');
    }

    public function test_status_changes_record_append_only_movements_and_do_not_allow_sold(): void
    {
        $admin = $this->userWithRole(UserRole::Admin);
        $item = $this->createItem($admin);
        $this->actingAs($admin);

        Livewire::test(Index::class)
            ->call('beginStatusChange', $item->id)
            ->set('newStatus', InventoryStatus::Reserved->value)
            ->set('statusReason', 'Ditahan untuk pelanggan.')
            ->call('saveStatusChange')
            ->assertHasNoErrors();

        $this->assertSame(InventoryStatus::Reserved, $item->fresh()->status);
        $this->assertDatabaseHas('stock_movements', [
            'inventory_item_id' => $item->id,
            'movement_type' => StockMovementType::Reservation->value,
            'previous_status' => InventoryStatus::Available->value,
            'new_status' => InventoryStatus::Reserved->value,
        ]);

        Livewire::test(Index::class)
            ->call('beginStatusChange', $item->id)
            ->set('newStatus', InventoryStatus::Sold->value)
            ->set('statusReason', 'Penjualan manual.')
            ->call('saveStatusChange')
            ->assertHasErrors('status');

        $this->assertSame(InventoryStatus::Reserved, $item->fresh()->status);
        $this->assertSame(1, StockMovement::query()->where('inventory_item_id', $item->id)->count());
    }

    public function test_manual_status_adjustment_requires_a_reason(): void
    {
        $admin = $this->userWithRole(UserRole::Admin);
        $item = $this->createItem($admin);
        $this->actingAs($admin);

        Livewire::test(Index::class)
            ->call('beginStatusChange', $item->id)
            ->set('newStatus', InventoryStatus::Inactive->value)
            ->set('statusReason', '')
            ->call('saveStatusChange')
            ->assertHasErrors('statusReason');

        $this->assertSame(InventoryStatus::Available, $item->fresh()->status);
    }

    public function test_stock_movement_history_cannot_be_updated_or_deleted(): void
    {
        $admin = $this->userWithRole(UserRole::Admin);
        $item = $this->createItem($admin);
        $movement = StockMovement::query()->create([
            'inventory_item_id' => $item->id,
            'movement_type' => StockMovementType::Adjustment,
            'previous_status' => InventoryStatus::Available,
            'new_status' => InventoryStatus::Inactive,
            'notes' => 'Penyesuaian uji.',
            'created_by' => $admin->id,
        ]);

        try {
            $movement->notes = 'Catatan diubah.';
            $movement->save();
            $this->fail('Expected stock movement update to be rejected.');
        } catch (LogicException) {
            $this->assertSame('Penyesuaian uji.', $movement->fresh()->notes);
        }

        try {
            $movement->delete();
            $this->fail('Expected stock movement deletion to be rejected.');
        } catch (LogicException) {
            $this->assertDatabaseHas('stock_movements', ['id' => $movement->id]);
        }
    }

    public function test_inventory_sku_and_qr_token_are_immutable(): void
    {
        $admin = $this->userWithRole(UserRole::Admin);
        $item = $this->createItem($admin);
        $originalSku = $item->sku;
        $originalQrToken = $item->qr_token;

        try {
            $item->sku = 'EM-OTHER-123456';
            $item->save();
            $this->fail('Expected SKU update to be rejected.');
        } catch (LogicException) {
            $this->assertSame($originalSku, $item->fresh()->sku);
        }

        $item = $item->fresh();

        try {
            $item->qr_token = (string) fake()->uuid();
            $item->save();
            $this->fail('Expected QR token update to be rejected.');
        } catch (LogicException) {
            $this->assertSame($originalQrToken, $item->fresh()->qr_token);
        }
    }

    public function test_inventory_with_zero_stock_can_be_restocked_and_sales_history_prevents_deletion(): void
    {
        $admin = $this->userWithRole(UserRole::Admin);
        $item = $this->createItem($admin, [
            'status' => InventoryStatus::Sold,
            'quantity' => 0,
            'unit' => 'pasang',
            'is_active' => true,
        ]);
        $this->actingAs($admin);

        Livewire::test(Index::class)
            ->call('edit', $item->id)
            ->assertSet('quantity', '0')
            ->assertSet('unit', 'pasang')
            ->set('quantity', '4')
            ->set('stockCorrectionReason', 'Restok barang dari pemasok')
            ->call('save')
            ->assertHasNoErrors();

        $item->refresh();
        $this->assertSame(4, $item->quantity);
        $this->assertTrue($item->is_active);
        $this->assertSame(InventoryStatus::Available, $item->status);
        $this->assertDatabaseHas('stock_movements', [
            'inventory_item_id' => $item->id,
            'previous_quantity' => 0,
            'new_quantity' => 4,
            'quantity_delta' => 4,
        ]);

        // Items with sales history must still never be permanently deleted.
        $sale = \App\Models\Sale::query()->create([
            'idempotency_key' => (string) fake()->uuid(),
            'cashier_id' => $admin->id,
            'status' => 'completed',
            'subtotal' => 2_500_000,
            'discount_amount' => 0,
            'order_discount_amount' => 0,
            'grand_total' => 2_500_000,
            'paid_amount' => 2_500_000,
            'change_amount' => 0,
        ]);
        $sale->items()->create([
            'inventory_item_id' => $item->id,
            'sku_snapshot' => $item->sku,
            'item_name_snapshot' => $item->name,
            'category_snapshot' => $item->category->name,
            'gold_purity_snapshot' => $item->goldPurity->name,
            'weight_grams_snapshot' => (string) $item->weight_grams,
            'quantity' => 1,
            'unit_snapshot' => 'pasang',
            'pricing_type_snapshot' => $item->pricing_type->value,
            'unit_price' => 2_500_000,
            'discount_amount' => 0,
            'subtotal' => 2_500_000,
        ]);

        try {
            $item->delete();
            $this->fail('Expected permanent inventory deletion to be rejected.');
        } catch (LogicException) {
            $this->assertDatabaseHas('inventory_items', ['id' => $item->id]);
        }
    }

    public function test_image_upload_rejects_non_image_content(): void
    {
        Storage::fake('public');
        $admin = $this->userWithRole(UserRole::Admin);
        [$category, $purity] = $this->references();
        $this->actingAs($admin);

        Livewire::test(Index::class)
            ->call('create')
            ->set('name', 'Anting Uji')
            ->set('categoryId', (string) $category->id)
            ->set('goldPurityId', (string) $purity->id)
            ->set('weightGrams', '1.000')
            ->set('pricingType', 'fixed')
            ->set('fixedSellingPrice', '1500000')
            ->set('receivedAt', now()->format('Y-m-d\\TH:i'))
            ->set('image', UploadedFile::fake()->create('bukan-gambar.svg', 10, 'image/svg+xml'))
            ->call('save')
            ->assertHasErrors('image');

        $this->assertDatabaseCount('inventory_items', 0);
    }

    /** @return array{Category, GoldPurity, Supplier} */
    private function references(): array
    {
        return [
            Category::query()->create(['name' => 'Cincin', 'code' => 'cincin', 'is_active' => true]),
            GoldPurity::query()->create(['name' => 'Emas 22K', 'karat' => '22.00', 'is_active' => true]),
            Supplier::query()->create(['name' => 'Pemasok Uji', 'is_active' => true]),
        ];
    }

    /** @param array<string, mixed> $overrides */
    private function createItem(User $actor, array $overrides = []): InventoryItem
    {
        [$category, $purity, $supplier] = $this->references();

        return InventoryItem::query()->create([
            'sku' => 'EM-'.strtoupper(fake()->unique()->bothify('????????????')),
            'qr_token' => (string) fake()->unique()->uuid(),
            'name' => 'Cincin Emas',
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
            ...$overrides,
        ]);
    }

    private function userWithRole(UserRole $role): User
    {
        $user = User::factory()->create();
        $user->role = $role;
        $user->save();

        return $user;
    }
}
