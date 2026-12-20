<?php

use App\Enums\UserRole;
use App\Livewire\Inventory\Index as InventoryIndex;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\GoldPurity;
use App\Models\InventoryItem;
use App\Models\Supplier;
use App\Models\User;
use App\Services\InventoryService;
use Livewire\Livewire;

test('owner sees supplier and purchase cost columns while admin only sees supplier column', function (): void {
    $owner = User::factory()->create(['role' => UserRole::Owner]);
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $category = Category::query()->create(['name' => 'Cincin', 'code' => 'cincin', 'is_active' => true]);
    $purity = GoldPurity::query()->create(['name' => '22K', 'karat' => 22.00, 'is_active' => true]);
    $supplier = Supplier::query()->create(['name' => 'PT Emas Mulia', 'is_active' => true]);

    app(InventoryService::class)->create([
        'name' => 'Cincin Solitaire',
        'category_id' => $category->id,
        'gold_purity_id' => $purity->id,
        'supplier_id' => $supplier->id,
        'weight_grams' => '2.500',
        'purchase_cost' => 3_150_000,
        'pricing_type' => 'fixed',
        'fixed_selling_price' => 3_900_000,
        'received_at' => now(),
    ], null, $owner);

    $this->actingAs($owner)
        ->get(route('inventory.index'))
        ->assertOk()
        ->assertSee('Dibeli dari')
        ->assertSee('PT Emas Mulia')
        ->assertSee('Harga beli awal')
        ->assertSee('Rp3.150.000');

    $this->actingAs($admin)
        ->get(route('inventory.index'))
        ->assertOk()
        ->assertSee('Dibeli dari')
        ->assertSee('PT Emas Mulia')
        ->assertDontSee('Harga beli awal')
        ->assertDontSee('Rp3.150.000');
});

test('owner can delete an unsold inventory item via confirmation modal with audit log', function (): void {
    $owner = User::factory()->create(['role' => UserRole::Owner]);
    $category = Category::query()->create(['name' => 'Gelang', 'code' => 'gelang', 'is_active' => true]);
    $purity = GoldPurity::query()->create(['name' => '18K', 'karat' => 18.00, 'is_active' => true]);

    $item = app(InventoryService::class)->create([
        'name' => 'Gelang Polos',
        'category_id' => $category->id,
        'gold_purity_id' => $purity->id,
        'weight_grams' => '3.000',
        'purchase_cost' => 2_700_000,
        'pricing_type' => 'fixed',
        'fixed_selling_price' => 3_400_000,
        'received_at' => now(),
    ], null, $owner);

    Livewire::actingAs($owner)
        ->test(InventoryIndex::class)
        ->call('confirmDelete', $item->id)
        ->assertSet('showDeleteModal', true)
        ->call('deleteItem')
        ->assertHasNoErrors()
        ->assertSet('showDeleteModal', false);

    expect(InventoryItem::query()->find($item->id))->toBeNull();
    expect(AuditLog::query()->where('action', 'inventory.deleted')->where('entity_id', $item->id)->exists())->toBeTrue();
});
