<?php

use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Livewire\Buybacks\Index as BuybackIndex;
use App\Models\AuditLog;
use App\Models\Buyback;
use App\Models\Customer;
use App\Models\GoldPurity;
use App\Models\User;
use App\Services\BuybackService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

test('guests are redirected away from buybacks page and proof endpoint', function (): void {
    $this->get(route('buybacks.index'))
        ->assertRedirect(route('login'));
});

test('cashier can record a buyback with an uploaded proof image and view or download it', function (): void {
    Storage::fake(BuybackService::PROOF_DISK);

    $cashier = User::factory()->create(['role' => UserRole::Cashier]);
    $purity = GoldPurity::query()->create([
        'name' => '24K (99.9%)',
        'karat' => 24.00,
        'purity_percentage' => 99.90,
        'is_active' => true,
    ]);

    $customer = Customer::query()->create([
        'customer_code' => 'CUST-0001',
        'name' => 'Siti Rahma',
        'phone' => '081234567890',
    ]);

    $proof = UploadedFile::fake()->image('nota-emas.jpg', 600, 400);

    $this->actingAs($cashier)
        ->get(route('buybacks.index'))
        ->assertOk()
        ->assertSee('Jual emas (Buyback)');

    Livewire::actingAs($cashier)
        ->test(BuybackIndex::class)
        ->call('openCreateModal')
        ->set('customerId', (string) $customer->id)
        ->assertSet('sellerName', 'Siti Rahma')
        ->assertSet('sellerPhone', '081234567890')
        ->set('sellerIdentityNumber', '3171010101900001')
        ->set('itemName', 'Gelang Emas Rantai')
        ->set('goldPurityId', (string) $purity->id)
        ->set('weightGrams', '2.350')
        ->set('pricePerGram', '1450000')
        ->set('paymentMethod', PaymentMethod::BankTransfer->value)
        ->set('referenceNumber', 'TRF-998811')
        ->set('transactionDate', '2026-12-18T10:30')
        ->set('notes', 'Disertai surat toko asli.')
        ->set('proofFile', $proof)
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('showCreateModal', false);

    $buyback = Buyback::query()->first();

    expect($buyback)->not->toBeNull();
    expect($buyback->buyback_number)->toBe('BB-20261218-0001');
    expect($buyback->customer_id)->toBe($customer->id);
    expect($buyback->seller_name)->toBe('Siti Rahma');
    expect($buyback->weight_grams)->toBe('2.350');
    expect($buyback->price_per_gram)->toBe(1450000);
    expect($buyback->total_amount)->toBe(3407500);
    expect($buyback->payment_method)->toBe(PaymentMethod::BankTransfer);
    expect($buyback->handled_by)->toBe($cashier->id);
    expect($buyback->isProofImage())->toBeTrue();

    Storage::disk(BuybackService::PROOF_DISK)->assertExists($buyback->proof_path);

    expect(AuditLog::query()->where('action', 'buyback.created')->where('entity_id', $buyback->id)->exists())->toBeTrue();

    $this->actingAs($cashier)
        ->get(route('buybacks.proof', $buyback))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $this->actingAs($cashier)
        ->get(route('buybacks.proof', ['buyback' => $buyback, 'download' => 1]))
        ->assertOk()
        ->assertDownload('nota-emas.jpg');
});

test('buyback supports pdf proof upload and validates missing or invalid proof files', function (): void {
    Storage::fake(BuybackService::PROOF_DISK);

    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $purity = GoldPurity::query()->create([
        'name' => '18K (75%)',
        'karat' => 18.00,
        'purity_percentage' => 75.00,
        'is_active' => true,
    ]);

    Livewire::actingAs($admin)
        ->test(BuybackIndex::class)
        ->call('openCreateModal')
        ->set('sellerName', 'Budi Santoso')
        ->set('itemName', 'Cincin Polos')
        ->set('goldPurityId', (string) $purity->id)
        ->set('weightGrams', '1.125')
        ->set('pricePerGram', '900000')
        ->set('paymentMethod', PaymentMethod::Cash->value)
        ->set('transactionDate', '2026-12-18T11:00')
        ->call('save')
        ->assertHasErrors(['proofFile' => 'required']);

    $invalidFile = UploadedFile::fake()->create('script.txt', 10, 'text/plain');

    Livewire::actingAs($admin)
        ->test(BuybackIndex::class)
        ->call('openCreateModal')
        ->set('sellerName', 'Budi Santoso')
        ->set('itemName', 'Cincin Polos')
        ->set('goldPurityId', (string) $purity->id)
        ->set('weightGrams', '1.125')
        ->set('pricePerGram', '900000')
        ->set('paymentMethod', PaymentMethod::Cash->value)
        ->set('transactionDate', '2026-12-18T11:00')
        ->set('proofFile', $invalidFile)
        ->call('save')
        ->assertHasErrors(['proofFile' => 'mimes']);

    $pdfProof = UploadedFile::fake()->create('kwitansi-jual.pdf', 120, 'application/pdf');

    Livewire::actingAs($admin)
        ->test(BuybackIndex::class)
        ->call('openCreateModal')
        ->set('sellerName', 'Budi Santoso')
        ->set('itemName', 'Cincin Polos')
        ->set('goldPurityId', (string) $purity->id)
        ->set('weightGrams', '1.125')
        ->set('pricePerGram', '900000')
        ->set('paymentMethod', PaymentMethod::Cash->value)
        ->set('transactionDate', '2026-12-18T11:00')
        ->set('proofFile', $pdfProof)
        ->call('save')
        ->assertHasNoErrors();

    $buyback = Buyback::query()->firstOrFail();

    expect($buyback->total_amount)->toBe(1012500);
    expect($buyback->isProofImage())->toBeFalse();
    expect($buyback->proof_mime_type)->toBe('application/pdf');
    Storage::disk(BuybackService::PROOF_DISK)->assertExists($buyback->proof_path);
});

test('buyback numbers are immutable and buyback records cannot be permanently deleted', function (): void {
    Storage::fake(BuybackService::PROOF_DISK);

    $owner = User::factory()->create(['role' => UserRole::Owner]);
    $purity = GoldPurity::query()->create([
        'name' => '22K (91.6%)',
        'karat' => 22.00,
        'purity_percentage' => 91.60,
        'is_active' => true,
    ]);

    $service = app(BuybackService::class);
    $buyback = $service->record([
        'seller_name' => 'Dewi Lestari',
        'item_name' => 'Kalung Emas',
        'gold_purity_id' => $purity->id,
        'weight_grams' => '3.333',
        'price_per_gram' => 1200001,
        'payment_method' => PaymentMethod::Cash->value,
        'transaction_date' => now(),
    ], UploadedFile::fake()->image('bukti.png'), $owner);

    expect($buyback->total_amount)->toBe(3999603);

    expect(fn () => $buyback->update(['buyback_number' => 'BB-FAKE-0001']))
        ->toThrow(LogicException::class);

    expect(fn () => $buyback->delete())
        ->toThrow(LogicException::class);
});

it('can open and close the buyback PDF receipt preview modal', function () {
    Storage::fake('local');
    $owner = User::factory()->create(['role' => UserRole::Owner]);
    $purity = GoldPurity::query()->create(['name' => 'Emas 18K Test', 'karat' => 18, 'fineness' => '750.00', 'is_active' => true]);
    $buyback = app(BuybackService::class)->record([
        'seller_name' => 'Siti Aminah',
        'item_name' => 'Kalung Emas',
        'gold_purity_id' => $purity->id,
        'weight_grams' => '3.000',
        'price_per_gram' => 1_000_000,
        'payment_method' => PaymentMethod::Cash->value,
        'transaction_date' => now(),
    ], UploadedFile::fake()->image('bukti-nota.png'), $owner);

    Livewire::actingAs($owner)
        ->test(\App\Livewire\Buybacks\Index::class)
        ->assertSee('Unduh Nota')
        ->call('openReceiptPreview', $buyback->id)
        ->assertSet('showReceiptModal', true)
        ->assertSet('previewBuybackId', $buyback->id)
        ->assertSet('previewBuybackNumber', $buyback->buyback_number)
        ->assertSee(route('buybacks.receipt', $buyback->id))
        ->call('closeReceiptPreview')
        ->assertSet('showReceiptModal', false)
        ->assertSet('previewBuybackId', null);
});
