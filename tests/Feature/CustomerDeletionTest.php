<?php

use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Livewire\Customers\Index as CustomerIndex;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\GoldPurity;
use App\Models\User;
use App\Services\BuybackService;
use App\Services\CustomerService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

test('admin can delete a customer without transaction history and audit log is recorded', function (): void {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $customer = app(CustomerService::class)->create([
        'name' => 'Rina Wijaya',
        'phone' => '081234567899',
        'address' => 'Bandung',
    ], $admin);

    Livewire::actingAs($admin)
        ->test(CustomerIndex::class)
        ->call('confirmDelete', $customer->id)
        ->assertSet('showDeleteModal', true)
        ->call('deleteCustomer')
        ->assertHasNoErrors()
        ->assertSet('showDeleteModal', false);

    expect(Customer::query()->find($customer->id))->toBeNull();
    expect(AuditLog::query()->where('action', 'customer.deleted')->where('entity_id', $customer->id)->exists())->toBeTrue();
});

test('customer with buyback history cannot be deleted', function (): void {
    Storage::fake(BuybackService::PROOF_DISK);

    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $customer = app(CustomerService::class)->create([
        'name' => 'Siti Aminah',
        'phone' => '081299990000',
    ], $admin);
    $purity = GoldPurity::query()->create([
        'name' => '22K (91.6%)',
        'karat' => 22.00,
        'purity_percentage' => 91.60,
        'is_active' => true,
    ]);

    app(BuybackService::class)->record([
        'customer_id' => $customer->id,
        'seller_name' => $customer->name,
        'item_name' => 'Cincin Emas',
        'gold_purity_id' => $purity->id,
        'weight_grams' => '1.500',
        'price_per_gram' => 1300000,
        'payment_method' => PaymentMethod::Cash->value,
        'transaction_date' => now(),
    ], UploadedFile::fake()->image('nota.jpg'), $admin);

    Livewire::actingAs($admin)
        ->test(CustomerIndex::class)
        ->call('confirmDelete', $customer->id)
        ->call('deleteCustomer')
        ->assertHasErrors(['delete']);

    expect(Customer::query()->find($customer->id))->not->toBeNull();
    expect(fn () => $customer->delete())->toThrow(LogicException::class);
});

test('cashier cannot delete customers', function (): void {
    $owner = User::factory()->create(['role' => UserRole::Owner]);
    $cashier = User::factory()->create(['role' => UserRole::Cashier]);
    $customer = app(CustomerService::class)->create(['name' => 'Budi'], $owner);

    Livewire::actingAs($cashier)
        ->test(CustomerIndex::class)
        ->assertForbidden();

    expect(Customer::query()->find($customer->id))->not->toBeNull();
});
