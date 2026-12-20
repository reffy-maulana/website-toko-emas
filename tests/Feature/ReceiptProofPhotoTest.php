<?php

use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Http\Controllers\Printing\ReceiptPrintController;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\GoldPurity;
use App\Models\User;
use App\Services\BuybackService;
use App\Services\InventoryService;
use App\Services\ProofImageService;
use App\Services\SalesService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

test('cashier can attach a proof photo to a sales receipt and toggle it on print view', function (): void {
    Storage::fake(ReceiptPrintController::PROOF_DISK);

    $owner = User::factory()->create(['role' => UserRole::Owner]);
    $cashier = User::factory()->create(['role' => UserRole::Cashier]);
    $category = Category::query()->create(['name' => 'Cincin', 'code' => 'cincin', 'is_active' => true]);
    $purity = GoldPurity::query()->create(['name' => '22K', 'karat' => 22.00, 'is_active' => true]);

    $item = app(InventoryService::class)->create([
        'name' => 'Cincin Emas',
        'category_id' => $category->id,
        'gold_purity_id' => $purity->id,
        'weight_grams' => '2.000',
        'purchase_cost' => 2_500_000,
        'pricing_type' => 'fixed',
        'fixed_selling_price' => 3_000_000,
        'received_at' => now(),
    ], null, $owner);

    $sale = app(SalesService::class)->complete($cashier, (string) Str::uuid(), [
        'items' => [['inventory_item_id' => $item->id, 'discount_amount' => 0]],
        'customer_id' => null,
        'customer_name' => 'Pelanggan Nota',
        'customer_phone' => '',
        'order_discount_amount' => 0,
        'notes' => '',
    ], PaymentMethod::Cash, 3_000_000, null);

    $proof = UploadedFile::fake()->image('bukti-nota.jpg', 2400, 1600);

    $this->actingAs($cashier)
        ->post(route('sales.proof.store', $sale), ['proof_photo' => $proof, 'size' => '80'])
        ->assertRedirect(route('sales.receipt', ['sale' => $sale->id, 'proof' => '1', 'size' => '80']));

    $sale->refresh();
    expect($sale->proof_path)->not->toBeNull();
    Storage::disk(ReceiptPrintController::PROOF_DISK)->assertExists($sale->proof_path);
    expect(AuditLog::query()->where('action', 'sale.proof_uploaded')->where('entity_id', $sale->id)->exists())->toBeTrue();

    $this->actingAs($cashier)
        ->get(route('sales.receipt', ['sale' => $sale->id, 'proof' => '1']))
        ->assertOk()
        ->assertSee('BUKTI TRANSAKSI')
        ->assertSee('PEMBELIAN EMAS')
        ->assertSee('Unduh Gambar (PNG)')
        ->assertSee(route('sales.proof', $sale), false);

    $this->actingAs($cashier)
        ->get(route('sales.receipt', ['sale' => $sale->id, 'proof' => '0']))
        ->assertOk()
        ->assertDontSee('<img src="'.route('sales.proof', $sale).'"', false);

    $this->actingAs($cashier)
        ->get(route('sales.proof', $sale))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});

test('buyback receipt renders Penjualan Emas template with attached proof image toggle', function (): void {
    Storage::fake(BuybackService::PROOF_DISK);

    $cashier = User::factory()->create(['role' => UserRole::Cashier]);
    $purity = GoldPurity::query()->create(['name' => '24K', 'karat' => 24.00, 'is_active' => true]);

    $buyback = app(BuybackService::class)->record([
        'seller_name' => 'Siti Rahma',
        'item_name' => 'Kalung Emas',
        'gold_purity_id' => $purity->id,
        'weight_grams' => '3.000',
        'price_per_gram' => 1_500_000,
        'payment_method' => PaymentMethod::BankTransfer->value,
        'transaction_date' => now(),
    ], UploadedFile::fake()->image('bukti-buyback.jpg', 500, 300), $cashier);

    $this->actingAs($cashier)
        ->get(route('buybacks.receipt', ['buyback' => $buyback->id, 'size' => 'a4', 'proof' => '1']))
        ->assertOk()
        ->assertSee($buyback->buyback_number)
        ->assertSee('PENJUALAN EMAS')
        ->assertSee('PERNYATAAN')
        ->assertSee('Unduh Gambar (PNG)')
        ->assertSee(route('buybacks.proof', $buyback), false);

    $this->actingAs($cashier)
        ->get(route('buybacks.receipt', ['buyback' => $buyback->id, 'size' => 'a4', 'proof' => '0']))
        ->assertOk()
        ->assertDontSee(route('buybacks.proof', $buyback), false);
});

test('ProofImageService gently resizes oversized images to 1920px max without exceeding original size', function (): void {
    Storage::fake('local');

    $tmp = tempnam(sys_get_temp_dir(), 'gold-proof-');
    $img = imagecreatetruecolor(2600, 1800);
    imagejpeg($img, $tmp, 98);
    imagedestroy($img);

    $file = new UploadedFile($tmp, 'large-photo.jpg', 'image/jpeg', null, true);
    $originalSize = filesize($tmp);

    $stored = app(ProofImageService::class)->store($file, 'buybacks/proofs', 'local');

    Storage::disk('local')->assertExists($stored['path']);
    expect($stored['size_bytes'])->toBeLessThanOrEqual($originalSize);

    $savedBytes = Storage::disk('local')->get($stored['path']);
    $dimensions = getimagesizefromstring($savedBytes);
    expect($dimensions[0])->toBeLessThanOrEqual(ProofImageService::MAX_DIMENSION);
    expect($dimensions[1])->toBeLessThanOrEqual(ProofImageService::MAX_DIMENSION);

    @unlink($tmp);
});
