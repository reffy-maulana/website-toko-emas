<?php

namespace Tests\Feature;

use App\Enums\InventoryStatus;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Livewire\Inventory\Index as InventoryIndex;
use App\Livewire\Sales\PointOfSale;
use App\Livewire\Settings\StoreSettings as StoreSettingsPage;
use App\Models\Category;
use App\Models\GoldPurity;
use App\Models\InventoryItem;
use App\Models\Sale;
use App\Models\StoreSetting;
use App\Models\Supplier;
use App\Models\User;
use App\Services\QrCodeService;
use App\Services\SalesService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class PrintingTest extends TestCase
{
    use RefreshDatabase;

    public function test_qr_code_svg_encodes_only_the_opaque_item_token(): void
    {
        $owner = $this->userWithRole(UserRole::Owner);
        $item = $this->createItem($owner, 1_234_567);
        $svg = app(QrCodeService::class)->svgForItem($item);

        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringNotContainsString($item->qr_token, $svg);
        $this->assertStringNotContainsString('1.234.567', $svg);
    }

    public function test_owner_and_admin_can_print_individual_and_batch_labels_but_cashier_cannot(): void
    {
        $admin = $this->userWithRole(UserRole::Admin);
        $firstItem = $this->createItem($admin, 1_234_567);
        $secondItem = $this->createItem($admin, 2_345_678);

        $this->actingAs($admin);
        $this->get(route('inventory.labels.single', $firstItem->id))
            ->assertOk()
            ->assertSee($firstItem->sku)
            ->assertSee($firstItem->name)
            ->assertSee('Emas Uji')
            ->assertDontSee('Rp2.500.000')
            ->assertDontSee('1.234.567');

        $this->get(route('inventory.labels.batch', ['ids' => [$firstItem->id, $secondItem->id], 'layout' => 'a4']))
            ->assertOk()
            ->assertSee($firstItem->sku)
            ->assertSee($secondItem->sku)
            ->assertSee('Susunan label A4');

        $cashier = $this->userWithRole(UserRole::Cashier);
        $this->actingAs($cashier)
            ->get(route('inventory.labels.single', $firstItem->id))
            ->assertForbidden();
    }

    public function test_receipt_can_be_reprinted_in_each_size_and_never_exposes_purchase_cost(): void
    {
        Storage::fake('public');
        $owner = $this->userWithRole(UserRole::Owner);
        $item = $this->createItem($owner, 1_234_567);
        StoreSetting::query()->create([
            'id' => 1,
            'store_name' => 'Toko Melati',
            'receipt_footer' => 'Terima kasih sudah berbelanja.',
        ]);
        $sale = $this->completeSale($owner, $item);
        $cashier = $this->userWithRole(UserRole::Cashier);
        $this->actingAs($cashier);

        foreach (['58', '80', 'a4'] as $size) {
            $this->get(route('sales.receipt', ['sale' => $sale->id, 'size' => $size]))
                ->assertOk()
                ->assertSee($sale->invoice_number)
                ->assertSee($item->name)
                ->assertSee('ANARA GOLD')
                ->assertSee('images/anara-gold-logo.png')
                ->assertSee('Terima kasih sudah berbelanja.')
                ->assertDontSee('1.234.567');
        }

        $this->get(route('sales.receipt', ['sale' => $sale->id, 'size' => 'legal']))->assertNotFound();
    }

    public function test_cancelled_sale_receipt_is_clearly_marked_and_admin_cannot_change_store_settings(): void
    {
        $owner = $this->userWithRole(UserRole::Owner);
        $item = $this->createItem($owner, 1_000_000);
        $sale = $this->completeSale($owner, $item);
        app(SalesService::class)->cancel($sale, $owner, 'Transaksi dikembalikan.', true, true);

        $this->actingAs($owner);
        $this->get(route('sales.receipt', $sale->id))->assertOk()->assertSee('TRANSAKSI DIBATALKAN');
        $this->get(route('store-settings.edit'))->assertOk();
        $this->get(route('store-settings.calibration'))->assertOk()->assertSee('100 mm');

        $this->actingAs($this->userWithRole(UserRole::Admin));
        $this->get(route('store-settings.edit'))->assertForbidden();
        $this->get(route('store-settings.calibration'))->assertForbidden();
    }

    public function test_owner_can_update_print_settings_and_store_identity_stays_locked(): void
    {
        Storage::fake('public');
        $owner = $this->userWithRole(UserRole::Owner);
        $this->actingAs($owner);

        Livewire::test(StoreSettingsPage::class)
            ->set('storeName', 'Toko Lain')
            ->set('address', 'Jl. Pajajaran No. 10, Bogor')
            ->set('phone', '081234567890')
            ->set('receiptFooter', 'Terima kasih telah bertransaksi.')
            ->set('defaultReceiptSize', '58')
            ->set('defaultLabelLayout', 'a4')
            ->set('labelWidthMm', '45')
            ->set('labelHeightMm', '22')
            ->set('logo', UploadedFile::fake()->image('logo.png', 160, 80))
            ->call('save')
            ->assertHasNoErrors();

        $settings = StoreSetting::query()->findOrFail(1);
        $this->assertSame('ANARA GOLD', $settings->store_name);
        $this->assertSame('Jl. Pajajaran No. 10, Bogor', $settings->address);
        $this->assertSame('081234567890', $settings->phone);
        $this->assertSame('Terima kasih telah bertransaksi.', $settings->receipt_footer);
        $this->assertSame('58', $settings->default_receipt_size);
        $this->assertSame('a4', $settings->default_label_layout);
        $this->assertSame('45.00', $settings->label_width_mm);
        $this->assertSame('INV', $settings->invoice_prefix);
        $this->assertSame('IDR', $settings->currency_display);
        $this->assertSame('Asia/Jakarta', $settings->timezone);
        $this->assertNull($settings->logo_path);
        $this->assertDatabaseHas('audit_logs', ['action' => 'store-settings.updated', 'user_id' => $owner->id]);

        Livewire::test(StoreSettingsPage::class)
            ->set('labelWidthMm', '10')
            ->call('save')
            ->assertHasErrors('labelWidthMm');

        $this->assertSame('45.00', $settings->fresh()->label_width_mm);
    }

    public function test_inventory_page_can_open_camera_scanner_and_select_a_batch_of_labels(): void
    {
        $admin = $this->userWithRole(UserRole::Admin);
        $firstItem = $this->createItem($admin, 500_000);
        $secondItem = $this->createItem($admin, 600_000);
        $this->actingAs($admin);

        Livewire::test(PointOfSale::class)
            ->call('openQrScanner')
            ->assertSet('showQrScanner', true)
            ->call('closeQrScanner')
            ->assertSet('showQrScanner', false);

        Livewire::test(InventoryIndex::class)
            ->set('selectedIds', [(string) $firstItem->id, (string) $secondItem->id])
            ->call('printSelectedLabels')
            ->assertRedirectContains('inventory/labels/batch');
    }

    private function createItem(User $actor, int $purchaseCost): InventoryItem
    {
        $suffix = strtoupper(Str::random(8));
        $category = Category::query()->create(['name' => 'Cincin '.$suffix, 'code' => 'cincin-'.$suffix, 'is_active' => true]);
        $purity = GoldPurity::query()->create(['name' => 'Emas Uji '.$suffix, 'karat' => '22.00', 'is_active' => true]);
        $supplier = Supplier::query()->create(['name' => 'Pemasok '.$suffix, 'is_active' => true]);

        return InventoryItem::query()->create([
            'sku' => 'EM-'.$suffix,
            'qr_token' => (string) Str::uuid(),
            'name' => 'Cincin Contoh '.$suffix,
            'category_id' => $category->id,
            'gold_purity_id' => $purity->id,
            'supplier_id' => $supplier->id,
            'weight_grams' => '2.000',
            'purchase_cost' => $purchaseCost,
            'pricing_type' => 'fixed',
            'fixed_selling_price' => 2_500_000,
            'total_selling_price_override' => null,
            'making_fee' => 0,
            'received_at' => now(),
            'status' => InventoryStatus::Available,
            'created_by' => $actor->id,
        ]);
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
