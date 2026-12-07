<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\GoldPurity;
use App\Models\InventoryItem;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Services\SalesService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
    }

    public function test_dashboard_uses_completed_sales_and_only_shows_gross_profit_to_the_owner(): void
    {
        $owner = $this->userWithRole(UserRole::Owner);
        $item = $this->createItem($owner, 1_000_000, 2_500_000);
        $this->completeSale($owner, [$item]);

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Omzet hari ini')
            ->assertSee('Rp2.500.000')
            ->assertSee('Laba kotor bulan ini')
            ->assertSee('Rp1.500.000');

        $this->actingAs($this->userWithRole(UserRole::Cashier))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Berat emas tersedia')
            ->assertDontSee('Laba kotor bulan ini')
            ->assertDontSee('Rp1.500.000');
    }

    private function createItem(User $actor, int $purchaseCost, int $sellingPrice): InventoryItem
    {
        $suffix = strtoupper(Str::random(8));
        $category = Category::query()->create(['name' => 'Kategori '.$suffix, 'code' => 'kategori-'.$suffix, 'is_active' => true]);
        $purity = GoldPurity::query()->create(['name' => 'Kadar '.$suffix, 'karat' => '22.00', 'is_active' => true]);
        $supplier = Supplier::query()->create(['name' => 'Pemasok '.$suffix, 'is_active' => true]);

        return InventoryItem::query()->create([
            'sku' => 'EM-'.$suffix,
            'qr_token' => (string) Str::uuid(),
            'name' => 'Cincin '.$suffix,
            'category_id' => $category->id,
            'gold_purity_id' => $purity->id,
            'supplier_id' => $supplier->id,
            'weight_grams' => '2.000',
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

    /** @param list<InventoryItem> $items */
    private function completeSale(User $actor, array $items): Sale
    {
        return app(SalesService::class)->complete(
            $actor,
            (string) Str::uuid(),
            ['items' => array_map(static fn (InventoryItem $item): array => ['inventory_item_id' => $item->id, 'discount_amount' => 0], $items)],
            PaymentMethod::Cash,
            array_sum(array_map(static fn (InventoryItem $item): int => (int) $item->fixed_selling_price, $items)),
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
