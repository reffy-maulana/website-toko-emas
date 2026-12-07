<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Users\Index as UserIndex;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_create_and_update_staff_accounts_with_audit_records(): void
    {
        $owner = $this->userWithRole(UserRole::Owner);
        $this->actingAs($owner)->get(route('users.index'))->assertOk();

        Livewire::test(UserIndex::class)
            ->call('create')
            ->set('name', 'Kasir Toko')
            ->set('email', 'KASIR@example.test')
            ->set('role', UserRole::Cashier->value)
            ->set('password', 'KasirEmas123!')
            ->set('password_confirmation', 'KasirEmas123!')
            ->call('save')
            ->assertHasNoErrors();

        $staff = User::query()->where('email', 'kasir@example.test')->firstOrFail();

        $this->assertSame(UserRole::Cashier, $staff->role);
        $this->assertNotNull($staff->email_verified_at);
        $this->assertTrue(Hash::check('KasirEmas123!', $staff->password));

        $createdEntry = AuditLog::query()
            ->where('entity_type', User::class)
            ->where('entity_id', $staff->id)
            ->where('action', 'user.created')
            ->firstOrFail();

        $this->assertSame('kasir@example.test', $createdEntry->new_values['email']);
        $this->assertArrayNotHasKey('password', $createdEntry->new_values);
        $this->assertStringNotContainsString('KasirEmas123!', json_encode($createdEntry->new_values));

        Livewire::test(UserIndex::class)
            ->call('edit', $staff->id)
            ->set('name', 'Kasir Senior')
            ->set('role', UserRole::Admin->value)
            ->call('save')
            ->assertHasNoErrors();

        $staff->refresh();

        $this->assertSame('Kasir Senior', $staff->name);
        $this->assertSame(UserRole::Admin, $staff->role);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $owner->id,
            'action' => 'user.updated',
            'entity_type' => User::class,
            'entity_id' => $staff->id,
        ]);
    }

    public function test_owner_cannot_create_a_second_owner_or_edit_the_primary_owner(): void
    {
        $owner = $this->userWithRole(UserRole::Owner);

        Livewire::actingAs($owner)
            ->test(UserIndex::class)
            ->call('create')
            ->set('name', 'Pemilik Kedua')
            ->set('email', 'owner-lain@example.test')
            ->set('role', UserRole::Owner->value)
            ->set('password', 'OwnerEmas123!')
            ->set('password_confirmation', 'OwnerEmas123!')
            ->call('save')
            ->assertHasErrors('role');

        Livewire::actingAs($owner)
            ->test(UserIndex::class)
            ->call('edit', $owner->id)
            ->assertForbidden();

        $this->assertSame(1, User::query()->where('role', UserRole::Owner->value)->count());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_admin_and_cashier_cannot_open_account_management(): void
    {
        foreach ([UserRole::Admin, UserRole::Cashier] as $role) {
            $this->actingAs($this->userWithRole($role))
                ->get(route('users.index'))
                ->assertForbidden();
        }
    }

    private function userWithRole(UserRole $role): User
    {
        $user = User::factory()->create();
        $user->role = $role;
        $user->save();

        return $user;
    }
}
