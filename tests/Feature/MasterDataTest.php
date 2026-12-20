<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\MasterData\Categories;
use App\Livewire\MasterData\GoldPrices;
use App\Livewire\MasterData\Purities;
use App\Livewire\MasterData\Suppliers;
use App\Models\Category;
use App\Models\GoldPrice;
use App\Models\GoldPurity;
use App\Models\Supplier;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use LogicException;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_master_data_pages_and_cashier_cannot(): void
    {
        $admin = $this->userWithRole(UserRole::Admin);
        $this->actingAs($admin);

        $this->get(route('master-data.categories'))->assertOk();
        $this->get(route('master-data.purities'))->assertOk();
        $this->get(route('master-data.suppliers'))->assertOk();
        $this->get(route('gold-prices.index'))->assertOk();

        $this->actingAs($this->userWithRole(UserRole::Cashier));

        $this->get(route('master-data.categories'))->assertForbidden();
        $this->get(route('master-data.purities'))->assertForbidden();
        $this->get(route('master-data.suppliers'))->assertForbidden();
        $this->get(route('gold-prices.index'))->assertForbidden();
    }

    public function test_categories_can_be_created_updated_and_deactivated(): void
    {
        $this->actingAs($this->userWithRole(UserRole::Admin));

        Livewire::test(Categories::class)
            ->call('create')
            ->set('name', 'Cincin klasik')
            ->set('code', 'Cincin Klasik')
            ->set('description', 'Koleksi cincin')
            ->call('save')
            ->assertHasNoErrors();

        $category = Category::query()->where('code', 'cincin-klasik')->firstOrFail();

        Livewire::test(Categories::class)
            ->call('edit', $category->id)
            ->set('name', 'Cincin klasik premium')
            ->call('save')
            ->assertHasNoErrors();

        Livewire::test(Categories::class)
            ->call('toggleStatus', $category->id)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Cincin klasik premium',
            'code' => 'cincin-klasik',
            'is_active' => false,
        ]);
        $this->assertSame(1, Category::query()->count());
    }

    public function test_category_code_must_be_unique(): void
    {
        $this->actingAs($this->userWithRole(UserRole::Admin));
        Category::query()->create(['name' => 'Kalung', 'code' => 'kalung']);

        Livewire::test(Categories::class)
            ->call('create')
            ->set('name', 'Kalung kedua')
            ->set('code', 'kalung')
            ->call('save')
            ->assertHasErrors(['code']);
    }

    public function test_purities_allow_optional_certified_percentage_and_same_karat(): void
    {
        $this->actingAs($this->userWithRole(UserRole::Admin));

        Livewire::test(Purities::class)
            ->call('create')
            ->set('name', '18K uji A')
            ->set('karat', '18')
            ->set('purityPercentage', '75.12')
            ->call('save')
            ->assertHasNoErrors();

        Livewire::test(Purities::class)
            ->call('create')
            ->set('name', '18K uji B')
            ->set('karat', '18')
            ->set('purityPercentage', null)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('gold_purities', 2);
        $this->assertDatabaseHas('gold_purities', ['name' => '18K uji A', 'purity_percentage' => '75.12']);
        $this->assertDatabaseHas('gold_purities', ['name' => '18K uji B', 'purity_percentage' => null]);
    }

    public function test_suppliers_can_be_created_and_deactivated(): void
    {
        $this->actingAs($this->userWithRole(UserRole::Admin));

        Livewire::test(Suppliers::class)
            ->call('create')
            ->set('name', 'Pemasok Contoh')
            ->set('phone', '081234567890')
            ->set('address', 'Bandung')
            ->set('notes', 'Hubungi saat jam kerja')
            ->call('save')
            ->assertHasNoErrors();

        $supplier = Supplier::query()->firstOrFail();

        Livewire::test(Suppliers::class)
            ->call('toggleStatus', $supplier->id)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('suppliers', [
            'id' => $supplier->id,
            'name' => 'Pemasok Contoh',
            'is_active' => false,
        ]);
    }

    public function test_gold_prices_are_append_only_and_latest_effective_price_is_selected(): void
    {
        $admin = $this->userWithRole(UserRole::Admin);
        $purity = GoldPurity::query()->create([
            'name' => 'Emas 22K',
            'karat' => '22.00',
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        Livewire::test(GoldPrices::class)
            ->call('create')
            ->set('goldPurityId', (string) $purity->id)
            ->set('sellingPricePerGram', '1400000')
            ->set('effectiveAt', '2026-11-29T09:00')
            ->call('save')
            ->assertHasNoErrors();

        Livewire::test(GoldPrices::class)
            ->call('create')
            ->set('goldPurityId', (string) $purity->id)
            ->set('sellingPricePerGram', '1450000')
            ->set('effectiveAt', '2026-12-01T09:00')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(2, GoldPrice::query()->count());
        $current = GoldPrice::latestEffectiveFor($purity->id, CarbonImmutable::parse('2026-11-30 12:00'));
        $future = GoldPrice::latestEffectiveFor($purity->id, CarbonImmutable::parse('2026-12-02 12:00'));

        $this->assertSame(1_400_000, $current?->selling_price_per_gram);
        $this->assertSame(1_450_000, $future?->selling_price_per_gram);
        $this->assertDatabaseHas('gold_prices', ['created_by' => $admin->id]);
    }

    public function test_gold_price_cannot_be_updated_but_can_be_deleted_with_audit_log(): void
    {
        $admin = $this->userWithRole(UserRole::Admin);
        $purity = GoldPurity::query()->create(['name' => 'Emas 24K', 'karat' => '24.00', 'is_active' => true]);
        $price = GoldPrice::query()->create([
            'gold_purity_id' => $purity->id,
            'selling_price_per_gram' => 1_500_000,
            'effective_at' => CarbonImmutable::parse('2026-11-29 08:00'),
            'created_by' => $admin->id,
        ]);

        try {
            $price->selling_price_per_gram = 1_600_000;
            $price->save();
            $this->fail('Expected historical price update to be rejected.');
        } catch (LogicException) {
            $this->assertSame(1_500_000, $price->fresh()->selling_price_per_gram);
        }

        $this->actingAs($admin);

        Livewire::test(GoldPrices::class)
            ->call('confirmDelete', $price->id)
            ->assertSet('showDeleteModal', true)
            ->call('deletePrice')
            ->assertHasNoErrors()
            ->assertSet('showDeleteModal', false);

        $this->assertDatabaseMissing('gold_prices', ['id' => $price->id]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'gold-price.deleted',
            'entity_id' => $price->id,
            'user_id' => $admin->id,
        ]);
    }

    public function test_database_seeder_creates_default_categories_without_default_users(): void
    {
        $this->seed();
        $this->seed();

        $this->assertDatabaseCount('categories', 7);
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseHas('categories', ['name' => 'Emas Batangan', 'code' => 'emas-batangan']);
    }

    private function userWithRole(UserRole $role): User
    {
        $user = User::factory()->create();
        $user->role = $role;
        $user->save();

        return $user;
    }
}
