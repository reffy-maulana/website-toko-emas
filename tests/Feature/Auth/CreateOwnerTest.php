<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateOwnerTest extends TestCase
{
    use RefreshDatabase;

    public function test_initial_owner_is_created_with_verified_email_and_hashed_password(): void
    {
        $this->artisan('app:create-owner')
            ->expectsQuestion('Nama pemilik', 'Pemilik Toko')
            ->expectsQuestion('Alamat email', 'pemilik@example.test')
            ->expectsQuestion('Kata sandi (minimal 12 karakter)', 'EmasKuat123!Satu')
            ->expectsQuestion('Konfirmasi kata sandi', 'EmasKuat123!Satu')
            ->assertSuccessful();

        $owner = User::query()->where('email', 'pemilik@example.test')->firstOrFail();

        $this->assertSame(UserRole::Owner, $owner->role);
        $this->assertNotNull($owner->email_verified_at);
        $this->assertTrue(Hash::check('EmasKuat123!Satu', $owner->password));
    }

    public function test_command_refuses_to_create_a_second_owner(): void
    {
        $existingOwner = User::factory()->create();
        $existingOwner->role = UserRole::Owner;
        $existingOwner->save();

        $this->artisan('app:create-owner')
            ->expectsOutput('Akun owner sudah tersedia.')
            ->assertFailed();

        $this->assertSame(1, User::query()->where('role', UserRole::Owner->value)->count());
    }
}
