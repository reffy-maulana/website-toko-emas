# Project Plan

## Current state

Laravel 13 and the official Laravel Livewire Starter Kit are installed, along with Chart.js, `chillerlan/php-qrcode`, and `html5-qrcode`. Modules 0–7 implement the foundation, master data and pricing, inventory, sales and customers, QR/printing, dashboard/report workflows, QA and deployment preparation, and owner account/audit administration. Development tests use SQLite; migrations in the repository need to be applied to the configured MySQL database before use.

## Module 0: Foundation

- [x] Initialize a Laravel 13 application from the official Livewire Starter Kit.
- [x] Use class-based Livewire components, Blade, Tailwind CSS 4, Flux UI Free, and built-in session authentication.
- [x] Add chart, QR generation, and browser QR scanning dependencies.
- [x] Set Indonesian locale, `Asia/Jakarta` timezone, MySQL defaults, and local asset tooling requirements.
- [x] Initialize Git and write the project documentation set.
- [x] Disable public registration in the Fortify starter-kit configuration.
- [x] Translate the starter-kit authentication, dashboard, account, and welcome screens to Bahasa Indonesia.
- [x] Finish the application's role authorization and owner account bootstrap setup.
- [ ] Configure and verify a dedicated local MySQL database before running migrations.

## Module 1: Master data

- [x] Category management with the default jewelry categories from the project brief.
- [x] Configurable gold purities with optional certified percentages.
- [x] Supplier management with deactivate/reactivate instead of hard delete.
- [x] Append-only historical gold prices with effective-time selection.
- [x] Fixed-price and weight-based pricing service using whole Rupiah and half-up rounding.

## Module 2: Inventory

- [x] Individual inventory item CRUD, generated unique SKU and immutable opaque QR token.
- [x] Stock movement history for initial intake and every allowed status transition.
- [x] Safe image upload and preview with inventory search, filters, and pagination.
- [x] Inventory detail page and owner-only purchase-cost visibility.
- [x] Audit log records for inventory creation, edits, and status changes.

## Module 3: Sales and customers

- [x] Customer management with quick POS creation, guest checkout, customer snapshots, and purchase history.
- [x] POS product search, category/purity filters, SKU or QR-token lookup, cart validation, and draft resume.
- [x] Draft orders do not reserve inventory; checkout rechecks availability and locks inventory rows in a consistent order.
- [x] Cashiers can discard their own unpaid drafts. Discarded drafts retain their records and idempotency keys for audit and cannot be resumed; completed sales leave the draft list automatically.
- [x] Checkout snapshots prices and costs, creates an invoice and exact payment, updates stock, and records audit/movement history atomically.
- [x] Idempotency protection, payment method validation, fixed Rupiah discounts, and server-side role authorization.
- [x] Searchable and filterable sales history, detailed sales view, and owner-only cancellation with refund and returned-item confirmation.

## Module 4: QR and printing

- [x] Camera QR scanning in POS with permission/error feedback and stream cleanup; keep SKU/manual token entry available.
- [x] Individual and batch jewelry labels with opaque-token QR SVGs, thermal and A4 layouts, and no selling-price field.
- [x] Reprintable 58 mm, 80 mm, and A4 receipt templates based on sale snapshots; cancelled receipts are marked and purchase cost is excluded.
- [x] Owner-only store print settings, label dimensions/margins, and a physical calibration page.

## Module 5: Dashboard and reports

- [x] Database-backed dashboard cards and a responsive seven-day Chart.js sales chart.
- [x] Daily, weekly, monthly, and custom-range sales reports with category, payment, inventory, movement, best-selling category, and customer purchase views.
- [x] Owner-only gross profit reports from completed net sales and historical purchase-cost snapshots; cancelled sales are excluded.
- [x] CSV export and printable reports with server-side role checks, bounded date ranges, and paginated report tables.

## Module 6: Quality assurance and deployment

- [x] Run unit, feature, and Livewire tests on the SQLite suite; 82 tests and 364 assertions passed.
- [x] Add an opt-in MySQL suite for InnoDB checks, checkout rollback, and checkout idempotency; it targets only `gold_shop_test`.
- [ ] Run that suite against an isolated MySQL service; it has not been run because no dedicated test database is available.
- [x] Review role and sensitive-data coverage in dashboard, sales, reports, and printing tests.
- [x] Review the dashboard query shape for SQL aggregates, six recent rows, and eager-loaded cashier data.
- [ ] Review report query performance with a representative MySQL dataset; no benchmark has been run.
- [ ] Complete responsive, keyboard, zoom, and screen-reader review using [the release QA checklist](QA_CHECKLIST.md).
- [x] Document shared-host deployment, backup, and isolated restore procedures.
- [ ] Rehearse a restore with an isolated database and matching uploaded files.

## Module 7: User management and audit history

- [x] Add owner-only creation and role updates for admin and cashier accounts; keep the primary owner account read-only and account deletion disabled.
- [x] Write audit records for user creation and role/profile changes without storing passwords.
- [x] Add an owner-only searchable, paginated audit history with sensitive field names hidden.
- [x] Verify role-gated account and audit routes for owner, admin, and cashier in feature tests.
- [ ] Complete the manual responsive and keyboard review; the in-app browser could not reach the local preview server.

## Confirmed checkout rules

- No tax is charged in the MVP.
- Checkout requires exact full payment. Partial payment, overpayment, and change are not supported.
- Accepted payment methods are cash, bank transfer, QRIS, debit, and other.
- Invoices use `INV-YYYYMMDD-0001` numbering with a per-day sequence.
- Checkout recalculates the latest effective selling price and saves that price as a transaction snapshot.
- A total selling-price override replaces the calculated per-gram amount.
- Items without a recorded purchase cost cannot be sold.
- Fixed Rupiah discounts may be applied per item and per transaction by owner/admin only; neither may exceed its applicable subtotal.
