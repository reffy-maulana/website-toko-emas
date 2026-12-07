# Component Architecture

Use a modular monolith. Laravel owns routing, persistence, authorization, and transactions. Livewire handles interactive page state while Blade owns reusable and print-oriented presentation.

## Layers

- **Livewire components:** domain screens and user interaction. Use class-based components with separate Blade templates.
- **Livewire Form Objects:** complex forms shared by create and edit flows.
- **Blade components:** layouts, navigation, breadcrumbs, buttons, cards, badges, empty states, receipts, and jewelry labels.
- **Services:** framework-independent business operations that can later be reused by HTTP controllers or APIs.
- **Eloquent models:** persistence, relationships, casts, and query scopes.
- **Policies and gates:** server-side permissions for each protected resource and action.
- **Form Requests:** validation for conventional controller requests.
- **Controllers:** standard HTTP actions such as print views, downloads, and CSV export.
- **Enums:** inventory and sale statuses, payment methods, pricing types, and movement types.

Do not place financial rules directly in Livewire components. Avoid repository patterns unless a concrete need appears.

## Planned Livewire domains

```text
app/Livewire/
  Dashboard/
  AuditLogs/
  Inventory/
  MasterData/
  Sales/
  Customers/
  Reports/
  Settings/
  Users/
  Forms/
```

Keep one authoritative POS component for the server-side cart. Use Alpine.js, bundled by Livewire, for small local interactions such as dropdowns, modal state, and sidebar toggles. Do not initialize Alpine a second time.

The `MasterData` pages are `Categories`, `Purities`, `Suppliers`, and `GoldPrices`. The inventory pages are `Inventory\\Index` and `Inventory\\Show`; they use `InventoryService` for item writes and transitions and `StockMovementService` for append-only stock history. Sales use `Sales\\PointOfSale`, `Sales\\History`, and `Sales\\Show`; customer pages use `Customers\\Index` and `Customers\\Show`. `SalesService` owns draft, checkout, idempotency, inventory locking, payment, and cancellation invariants. `CustomerService` owns customer creation and update authorization. `Dashboard\\Index` uses `DashboardService` for scoped summary queries and Chart.js data; `Reports\\Index` uses `ReportService` to build role-gated aggregate datasets. Report output controllers reuse those datasets for CSV and print views. Printing controllers build authenticated receipt, label, and calibration views; `QrCodeService` creates SVGs from opaque inventory tokens, and `StoreSettingsService` owns singleton print settings and audit records. Protect each route and each write action with the matching role gate. Gold prices are append-only; `PricingService` handles fixed and weight-based prices without floating-point arithmetic.

## Planned services

- `InventoryService`
- `SalesService`
- `PricingService`
- `PaymentService`
- `CustomerService`
- `StockMovementService`
- `QrCodeService`
- `ReportService`
- `InvoiceNumberService`
- `AuditLogService`
- `DashboardService`
- `ReportService`

Services receive validated inputs and enforce invariants inside database transactions. Inventory creation, changes, and status updates also produce audit entries. Sensitive actions are authorized server-side. A Livewire property or locked property is never a substitute for validation or authorization.

## JavaScript integrations

- Import Chart.js through Vite. Keep its DOM under `wire:ignore` where appropriate and destroy chart instances before reinitializing.
- Integrate `html5-qrcode` through explicit Livewire events. Use `wire:ignore` for scanner-owned DOM, stop camera streams when leaving the scanner, and handle denied permissions.
- Load the camera scanner on demand so POS users who use manual entry do not load the scanner bundle.
- Browser camera access requires HTTPS in production.
- Use Livewire navigation only where it does not break third-party JavaScript lifecycle handling.

## Printing

Use dedicated authenticated Blade templates for receipts and labels, separate from interactive Livewire pages. Native CSS print rules and `window.print()` provide printing without proprietary SDKs or a background print server.
## User and audit administration

- `app/Livewire/Users/Index.php` presents the owner-only account list and create/update form.
- `app/Services/UserAccountService.php` validates staff accounts, enforces the fixed admin/cashier roles, and records safe account audit values.
- `app/Livewire/AuditLogs/Index.php` provides an owner-only, paginated view of audit entries. It excludes password, token, secret, and key fields from change details.
- `app/Services/AuditLogService.php` remains the single writer for append-only audit rows.

The primary owner account stays read-only in the account page. Account deletion is disabled by `UserPolicy`; the initial owner continues to use `php artisan app:create-owner`.
