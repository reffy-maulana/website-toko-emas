<?php

use App\Http\Controllers\BuybackProofController;
use App\Http\Controllers\DatabaseBackupController;
use App\Http\Controllers\Printing\BuybackReceiptPrintController;
use App\Http\Controllers\Printing\InventoryLabelPrintController;
use App\Http\Controllers\Printing\PrintCalibrationController;
use App\Http\Controllers\Printing\ReceiptPrintController;
use App\Http\Controllers\Reports\ReportOutputController;
use App\Livewire\AuditLogs\Index as AuditLogIndex;
use App\Livewire\Buybacks\Index as BuybackIndex;
use App\Livewire\Customers\Index as CustomerIndex;
use App\Livewire\Customers\Show as CustomerShow;
use App\Livewire\Dashboard\Index as DashboardIndex;
use App\Livewire\Inventory\Index as InventoryIndex;
use App\Livewire\Inventory\Show as InventoryShow;
use App\Livewire\MasterData\Categories;
use App\Livewire\MasterData\GoldPrices;
use App\Livewire\MasterData\Index as MasterDataIndex;
use App\Livewire\MasterData\Purities;
use App\Livewire\MasterData\Suppliers;
use App\Livewire\Reports\Index as ReportsIndex;
use App\Livewire\Sales\History as SalesHistory;
use App\Livewire\Sales\PointOfSale;
use App\Livewire\Sales\Show as SalesShow;
use App\Livewire\Settings\DatabaseBackup;
use App\Livewire\Settings\StoreSettings;
use App\Livewire\Users\Index as UsersIndex;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'))->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('dashboard', DashboardIndex::class)
        ->middleware('can:access-dashboard')
        ->name('dashboard');

    Route::livewire('reports', ReportsIndex::class)
        ->middleware('can:view-operational-reports')
        ->name('reports.index');

    Route::get('reports/export', [ReportOutputController::class, 'csv'])
        ->middleware('can:view-operational-reports')
        ->name('reports.export');

    Route::get('reports/print', [ReportOutputController::class, 'print'])
        ->middleware('can:view-operational-reports')
        ->name('reports.print');

    Route::livewire('inventory', InventoryIndex::class)
        ->middleware('can:manage-inventory')
        ->name('inventory.index');

    Route::get('inventory/labels/batch', [InventoryLabelPrintController::class, 'batch'])
        ->middleware('can:print-qr-labels')
        ->name('inventory.labels.batch');

    Route::get('inventory/{inventoryItem}/label', [InventoryLabelPrintController::class, 'single'])
        ->whereNumber('inventoryItem')
        ->middleware('can:print-qr-labels')
        ->name('inventory.labels.single');

    Route::livewire('inventory/{inventoryItem}', InventoryShow::class)
        ->whereNumber('inventoryItem')
        ->middleware('can:manage-inventory')
        ->name('inventory.show');

    Route::livewire('customers', CustomerIndex::class)
        ->middleware('can:manage-customers')
        ->name('customers.index');

    Route::livewire('customers/{customer}', CustomerShow::class)
        ->whereNumber('customer')
        ->middleware('can:manage-customers')
        ->name('customers.show');

    Route::livewire('sales/pos', PointOfSale::class)
        ->middleware(['can:create-sales', 'can:record-payments'])
        ->name('sales.pos');

    Route::livewire('sales', SalesHistory::class)
        ->middleware('can:view-sales-history')
        ->name('sales.history');

    Route::get('sales/{sale}/receipt', [ReceiptPrintController::class, 'show'])
        ->whereNumber('sale')
        ->middleware('can:print-receipts')
        ->name('sales.receipt');

    Route::get('sales/{sale}/proof', [ReceiptPrintController::class, 'proof'])
        ->whereNumber('sale')
        ->name('sales.proof');

    Route::post('sales/{sale}/proof', [ReceiptPrintController::class, 'uploadProof'])
        ->whereNumber('sale')
        ->middleware('can:print-receipts')
        ->name('sales.proof.store');

    Route::livewire('sales/{sale}', SalesShow::class)
        ->whereNumber('sale')
        ->middleware('can:view-sales-history')
        ->name('sales.show');

    Route::livewire('buybacks', BuybackIndex::class)
        ->middleware('can:manage-buybacks')
        ->name('buybacks.index');

    Route::get('buybacks/{buyback}/proof', BuybackProofController::class)
        ->whereNumber('buyback')
        ->middleware('can:manage-buybacks')
        ->name('buybacks.proof');

    Route::get('buybacks/{buyback}/receipt', [BuybackReceiptPrintController::class, 'show'])
        ->whereNumber('buyback')
        ->middleware('can:manage-buybacks')
        ->name('buybacks.receipt');

    Route::livewire('master-data', MasterDataIndex::class)
        ->name('master-data.index');

    Route::middleware('can:manage-master-data')->prefix('master-data')->name('master-data.')->group(function (): void {
        Route::livewire('categories', Categories::class)->name('categories');
        Route::livewire('purities', Purities::class)->name('purities');
        Route::livewire('suppliers', Suppliers::class)->name('suppliers');
    });

    Route::livewire('gold-prices', GoldPrices::class)
        ->middleware('can:manage-gold-prices')
        ->name('gold-prices.index');

    Route::livewire('settings/store', StoreSettings::class)
        ->middleware('can:manage-store-settings')
        ->name('store-settings.edit');

    Route::livewire('backups', DatabaseBackup::class)
        ->middleware('can:manage-database-backups')
        ->name('backups.index');

    Route::post('backups/download', DatabaseBackupController::class)
        ->middleware('can:manage-database-backups')
        ->name('backups.download');

    Route::livewire('users', UsersIndex::class)
        ->middleware('can:manage-users')
        ->name('users.index');

    Route::livewire('audit-logs', AuditLogIndex::class)
        ->middleware('can:view-audit-logs')
        ->name('audit-logs.index');

    Route::get('settings/store/print-calibration', PrintCalibrationController::class)
        ->middleware('can:manage-store-settings')
        ->name('store-settings.calibration');
});

require __DIR__.'/settings.php';
