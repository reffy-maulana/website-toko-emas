# Database Schema

This is the target domain schema from the project brief plus the implemented tables. Framework and starter-kit migrations, user-role, master-data, inventory, audit-log, sales/customer, and store-settings migrations are present. Apply them to the configured MySQL database before using the application.

## Conventions

- Use InnoDB foreign keys and Eloquent relationships.
- Use restrictive foreign keys for financial and historical records. Deactivate reference data instead of deleting it.
- Use `DECIMAL(10,3)` for weight in grams. Use integer columns for whole Rupiah amounts.
- Add indexes for foreign keys, status filters, search fields, and reporting timestamps.
- Keep all monetary snapshots on sales records so later catalog or price edits cannot rewrite history.

## Core tables

| Table | Purpose and key fields |
| --- | --- |
| `users` | Framework user identity plus an indexed `role` enum: `owner`, `admin`, or `cashier` (existing users default to `cashier`). Do not store role permissions in client state. |
| `categories` | `name`, unique `code`, `description`, `is_active`. Seed the default jewelry categories from the business brief. |
| `gold_purities` | Unique `name`, nominal `karat`, optional `purity_percentage`, `description`, `is_active`. Multiple records may share a karat; do not infer assay percentage from the karat label. |
| `gold_prices` | `gold_purity_id`, integer `selling_price_per_gram`, `effective_at`, and restrictive `created_by` foreign key. Keep every historical price row; `(gold_purity_id, effective_at)` is unique. |
| `suppliers` | `name`, `phone`, `address`, `notes`, and `is_active`. |
| `inventory_items` | Unique generated `sku` and immutable unique UUID `qr_token`; category, purity, optional supplier, name, weight, nullable purchase cost, pricing type, fixed selling price or total selling-price override, making fee, image path, received date, status, notes, creator, and updater. Purchase cost is visible and editable only by the owner. |
| `stock_movements` | Item, movement type, previous and new status, optional polymorphic reference, reason, creator, and creation timestamp. Append-only; record intake and every status transition. |
| `customers` | Generated unique customer code, name, phone, address, notes, and timestamps. Keep only information needed for store operations. |
| `sales` | Nullable unique invoice until completion, unique UUID idempotency key, optional customer and contact snapshots, cashier, status, totals, paid/change amounts, transaction/completion times, and owner cancellation metadata. |
| `sale_items` | Sale and unique inventory references plus snapshots of SKU, name, category, purity, weight, purchase cost, pricing type, gold price, making fee, item price, discount, and subtotal. Cost is returned to authorized users only. |
| `payments` | One payment per sale, payment method, exact integer amount, optional reference number, status, paid timestamp, and creator. Preserve payment history after cancellation. |
| `invoice_sequences` | Atomic daily counter used to allocate `INV-YYYYMMDD-0001` invoice numbers inside the checkout transaction. |
| `audit_logs` | Actor, action, entity type and ID, old/new JSON values, IP address, and timestamp. Never store passwords or tokens. |
| `store_settings` | Singleton store identity/logo/contact/footer, default receipt and label layouts, label dimensions/margins/font size, updater, and fixed invoice prefix (`INV`), currency (`IDR`), and timezone (`Asia/Jakarta`). Owner-only updates; fixed business-rule values are read-only in the UI. |

`audit_logs` is also implemented for inventory creation, edits, and status changes. Its JSON snapshots omit purchase cost and QR tokens.

## Supporting structures

- Framework tables for sessions, cache, jobs, password resets, two-factor authentication, or passkeys may be present when required by the selected starter-kit features and drivers.
- The invoice sequence table allocates daily numbers atomically; the unique invoice constraint remains authoritative.
- Use unique database constraints for SKU, QR token, invoice number, idempotency key, one payment per sale, and one occurrence of an inventory item per sale. Application checks alone are not concurrency-safe.

## Relationship and deletion rules

- A category, purity, supplier, user, or customer referenced by historical transactions must not be hard deleted.
- Inventory items and their movement history remain in the database permanently. Their current status changes through a recorded movement.
- A sale has many sale items and payments. Cancellation records metadata and additional stock movements rather than deleting the sale or its payments.
- Historical gold price rows are append-only. A new effective price creates a new row.

## Indexes to plan

- Unique `categories.code` and `gold_purities.name` indexes; active-state indexes for categories, purities, and suppliers.
- Unique `(gold_prices.gold_purity_id, gold_prices.effective_at)` index for price history and effective-time lookup.
- Unique indexes on `inventory_items.sku`, `inventory_items.qr_token`, `sales.invoice_number`, and `sales.idempotency_key`; unique `(payments.sale_id)` and `(sale_items.sale_id, sale_items.inventory_item_id)`.
- Inventory indexes on `status`, `(category_id, status)`, `(gold_purity_id, status)`, `(supplier_id, status)`, and `(received_at, status)`.
- Sales and payment indexes on `created_at` / `paid_at`, `status`, and their foreign keys.
- Gold price index on `(gold_purity_id, effective_at)` for latest-effective-price lookups.

### Buybacks

- `buybacks`: records customer gold buyback transactions (`buyback_number` unique `BB-YYYYMMDD-0001`, optional `customer_id`, `seller_name`, `seller_phone`, `seller_identity_number`, `item_name`, `gold_purity_id`, `gold_purity_snapshot`, `weight_grams` as `DECIMAL(10,3)`, `price_per_gram` and `total_amount` as unsigned big integer Rupiah, `payment_method`, `reference_number`, private proof metadata `proof_path`/`proof_original_name`/`proof_mime_type`/`proof_size_bytes`, `transaction_date`, `notes`, `handled_by`). Foreign keys use `restrictOnDelete()` to preserve financial history.
- `buyback_sequences`: daily sequence counter (`sequence_date` primary key, `next_number`) locked inside a DB transaction when allocating `buyback_number`.

## Quantity, Unit & Proof Columns (2026-12 Update)

- `inventory_items` adds `quantity` (`unsignedInteger`, default `1`), `unit` (`string(20)`, default `'pcs'`: `pcs`, `pasang`, `set`, `batang`, `keping`), and `is_active` (`boolean`, default `true`), indexed on `['is_active', 'quantity']`.
- `sale_items` adds `quantity` (`unsignedInteger`, default `1`) and `unit_snapshot` (`string(20)`, default `'pcs'`).
- `stock_movements` adds `previous_quantity` (`unsignedInteger`, nullable), `new_quantity` (`unsignedInteger`, nullable), and `quantity_delta` (`integer`, default `0`).
- `sales` adds `proof_path`, `proof_original_name`, `proof_mime_type`, and `proof_size_bytes` for optional compressed transaction proof photos stored on the private `local` disk.
- `store_settings` adds `receipt_tagline`, `receipt_instagram`, `receipt_purchase_notes`, and `receipt_sale_statement`. `store_name` and header logo are locked to `ANARA GOLD` / `public/images/anara-gold-logo.png` in the UI and receipt templates.
