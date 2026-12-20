<?php

namespace App\Enums;

enum UserRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Cashier = 'cashier';

    /**
     * @return list<Ability>
     */
    public function abilities(): array
    {
        return match ($this) {
            self::Owner => Ability::cases(),
            self::Admin => [
                Ability::AccessDashboard,
                Ability::ManageInventory,
                Ability::ManageMasterData,
                Ability::ManageGoldPrices,
                Ability::ManageCustomers,
                Ability::ViewProducts,
                Ability::CreateSales,
                Ability::RecordPayments,
                Ability::PrintReceipts,
                Ability::PrintQrLabels,
                Ability::ViewSalesHistory,
                Ability::ManageBuybacks,
                Ability::ViewOperationalReports,
            ],
            self::Cashier => [
                Ability::AccessDashboard,
                Ability::ManageBasicCustomers,
                Ability::ViewProducts,
                Ability::CreateSales,
                Ability::RecordPayments,
                Ability::PrintReceipts,
                Ability::ViewSalesHistory,
                Ability::ManageBuybacks,
            ],
        };
    }

    public function allows(Ability $ability): bool
    {
        return in_array($ability, $this->abilities(), true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Pemilik',
            self::Admin => 'Admin',
            self::Cashier => 'Kasir',
        };
    }
}
