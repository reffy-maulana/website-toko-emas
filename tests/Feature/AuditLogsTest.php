<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\AuditLogs\Index as AuditLogIndex;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AuditLogsTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_search_audit_records_and_sensitive_fields_are_hidden(): void
    {
        $owner = $this->userWithRole(UserRole::Owner);
        $entry = AuditLog::query()->create([
            'user_id' => $owner->id,
            'action' => 'user.created',
            'entity_type' => User::class,
            'entity_id' => 55,
            'old_values' => null,
            'new_values' => [
                'name' => 'Kasir Baru',
                'email' => 'kasir@example.test',
                'role' => UserRole::Cashier->value,
                'password' => 'DoNotRender123!',
                'remember_token' => 'hidden-token-value',
            ],
        ]);
        AuditLog::query()->create([
            'user_id' => $owner->id,
            'action' => 'sale.completed',
            'entity_type' => 'App\\Models\\Sale',
            'entity_id' => 90,
            'old_values' => null,
            'new_values' => ['grand_total' => 2_500_000],
        ]);

        $this->actingAs($owner)->get(route('audit-logs.index'))
            ->assertOk()
            ->assertSee('Akun pengguna dibuat')
            ->assertSee('Kasir Baru')
            ->assertDontSee('DoNotRender123!')
            ->assertDontSee('hidden-token-value');

        $component = Livewire::actingAs($owner)
            ->test(AuditLogIndex::class)
            ->assertSee('Akun pengguna dibuat')
            ->assertDontSee('DoNotRender123!')
            ->assertDontSee('hidden-token-value');

        $component->set('search', 'user.created')
            ->assertSee('Akun pengguna dibuat')
            ->assertDontSee('Penjualan selesai');

        $this->assertNotNull($entry->fresh());
    }

    public function test_admin_and_cashier_cannot_view_audit_records(): void
    {
        foreach ([UserRole::Admin, UserRole::Cashier] as $role) {
            $this->actingAs($this->userWithRole($role))
                ->get(route('audit-logs.index'))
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
