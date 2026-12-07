<?php

namespace Tests\Feature\Auth;

use App\Enums\Ability;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class UserAuthorizationTest extends TestCase
{
    public function test_role_abilities_are_registered_as_gates(): void
    {
        $admin = User::factory()->make();
        $admin->role = UserRole::Admin;
        $cashier = User::factory()->make();
        $cashier->role = UserRole::Cashier;

        $this->assertTrue(Gate::forUser($admin)->allows(Ability::ManageGoldPrices->value));
        $this->assertFalse(Gate::forUser($admin)->allows(Ability::ManageUsers->value));
        $this->assertTrue(Gate::forUser($cashier)->allows(Ability::CreateSales->value));
        $this->assertFalse(Gate::forUser($cashier)->allows(Ability::ManageInventory->value));
    }

    public function test_only_owner_can_manage_user_accounts_and_account_deletion_is_disabled(): void
    {
        $owner = User::factory()->make();
        $owner->role = UserRole::Owner;
        $admin = User::factory()->make();
        $admin->role = UserRole::Admin;
        $target = User::factory()->make();

        $this->assertTrue(Gate::forUser($owner)->allows('viewAny', User::class));
        $this->assertFalse(Gate::forUser($admin)->allows('viewAny', User::class));
        $this->assertFalse(Gate::forUser($owner)->allows('delete', $target));
    }
}
