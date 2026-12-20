<?php

namespace Tests\Unit;

use App\Enums\Ability;
use App\Enums\UserRole;
use PHPUnit\Framework\TestCase;

class UserRoleTest extends TestCase
{
    public function test_owner_has_every_ability(): void
    {
        $this->assertSame(Ability::cases(), UserRole::Owner->abilities());
    }

    public function test_admin_cannot_manage_accounts_or_see_financial_costs(): void
    {
        $this->assertTrue(UserRole::Admin->allows(Ability::ManageInventory));
        $this->assertTrue(UserRole::Admin->allows(Ability::ManageCustomers));
        $this->assertTrue(UserRole::Admin->allows(Ability::ManageBuybacks));
        $this->assertTrue(UserRole::Admin->allows(Ability::ViewOperationalReports));
        $this->assertFalse(UserRole::Admin->allows(Ability::ManageUsers));
        $this->assertFalse(UserRole::Admin->allows(Ability::ViewPurchaseCosts));
        $this->assertFalse(UserRole::Admin->allows(Ability::ViewGrossProfit));
        $this->assertFalse(UserRole::Admin->allows(Ability::CancelSales));
        $this->assertFalse(UserRole::Admin->allows(Ability::ManageDatabaseBackups));
    }

    public function test_cashier_can_sell_without_inventory_or_financial_permissions(): void
    {
        $this->assertTrue(UserRole::Cashier->allows(Ability::ViewProducts));
        $this->assertTrue(UserRole::Cashier->allows(Ability::CreateSales));
        $this->assertTrue(UserRole::Cashier->allows(Ability::RecordPayments));
        $this->assertTrue(UserRole::Cashier->allows(Ability::ManageBasicCustomers));
        $this->assertTrue(UserRole::Cashier->allows(Ability::ManageBuybacks));
        $this->assertFalse(UserRole::Cashier->allows(Ability::ManageInventory));
        $this->assertFalse(UserRole::Cashier->allows(Ability::ManageGoldPrices));
        $this->assertFalse(UserRole::Cashier->allows(Ability::ViewPurchaseCosts));
        $this->assertFalse(UserRole::Cashier->allows(Ability::ViewGrossProfit));
        $this->assertFalse(UserRole::Cashier->allows(Ability::ManageDatabaseBackups));
    }
}
