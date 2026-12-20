<?php

namespace App\Enums;

enum Ability: string
{
    case AccessDashboard = 'access-dashboard';
    case ManageUsers = 'manage-users';
    case ManageInventory = 'manage-inventory';
    case ManageMasterData = 'manage-master-data';
    case ManageGoldPrices = 'manage-gold-prices';
    case ManageCustomers = 'manage-customers';
    case ManageBasicCustomers = 'manage-basic-customers';
    case ViewProducts = 'view-products';
    case CreateSales = 'create-sales';
    case RecordPayments = 'record-payments';
    case PrintReceipts = 'print-receipts';
    case PrintQrLabels = 'print-qr-labels';
    case ViewSalesHistory = 'view-sales-history';
    case ViewOperationalReports = 'view-operational-reports';
    case ViewPurchaseCosts = 'view-purchase-costs';
    case ViewGrossProfit = 'view-gross-profit';
    case CancelSales = 'cancel-sales';
    case ManageBuybacks = 'manage-buybacks';
    case ManageStoreSettings = 'manage-store-settings';
    case ManageDatabaseBackups = 'manage-database-backups';
    case ViewAuditLogs = 'view-audit-logs';
}
