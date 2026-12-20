# Business Rules

## Scope and language

- The MVP is for one physical store.
- All user-facing interface content is in Bahasa Indonesia. Technical identifiers remain in English.
- The MVP excludes multi-branch operations, public e-commerce, customer accounts, buyback, trade-in, pawn, installments, full accounting, automated tax reporting, payment gateways, and WhatsApp integrations.

## Roles

- **Owner:** full access, including user and store settings, purchase costs, gross profit, audit logs, and cancellation of completed sales.
- **Admin:** inventory, master data, gold prices, customers, transactions, receipts, labels, and operational reports. No purchase costs, gross profit, user management, or completed-sale cancellation.
- **Cashier:** available products and selling prices, transactions, basic customer data, payments, receipts, and permitted sales history. No inventory or gold price edits, purchase costs, or permission changes.
- Enforce each permission on the server through policies, gates, and middleware. Hiding a UI control is not authorization.
- Public registration must be disabled before the app is exposed beyond local development.
- Create the first owner with `php artisan app:create-owner`; the command collects the password interactively and verifies the email. Do not seed shared credentials.
- Internal accounts do not require an email verification link to access the application or update their profile. Email addresses remain unique login identifiers and can be changed without a working mailbox.
- Do not hard-delete users who may appear in sales or audit history. Self-service account deletion is disabled.

## Inventory and QR identifiers

- Track every physical jewelry item individually, even when several items share a design.
- Each item has a generated unique SKU and immutable UUID-based opaque QR token. A QR code contains only the opaque token or an authenticated internal URL.
- Generate SKUs with the EM- prefix and a random uppercase alphanumeric suffix; database uniqueness constraints and collision retries protect concurrent creation.
- QR data must never include cost, profit, customer data, or mutable selling prices.
- Item statuses are `available`, `reserved`, `sold`, `damaged`, and `inactive`. Every transition creates a stock movement.
- Inventory creation records a `stock_in` movement. Manual status changes require a reason and an authorized user. The inventory module cannot directly mark an item as sold; sales workflows own that transition.
- A sold item cannot be edited through ordinary inventory forms. Inventory items and their movement history are never permanently deleted.
- New items must use active categories and purities. Existing items may retain a reference that was later deactivated.
- Purchase cost is optional during intake and can only be viewed or changed by the owner. Items without a purchase cost cannot be sold.
- Validate uploaded photo contents as JPG, PNG, or WebP, with a 2 MB limit. Use generated storage names and never trust an uploaded filename.

## Master data

- Seed the default categories: Cincin, Kalung, Gelang, Anting, Liontin, Emas Batangan, and Lainnya.
- Categories, gold purities, and suppliers can be deactivated or reactivated. Do not hard-delete reference data.
- A gold purity may share a nominal karat with another purity record. Leave certified purity percentage unset until it is supported by reliable data.
- Record gold-price changes as new historical rows. Never update or delete an existing price row.

## Gold pricing and monetary values

- Store weight in grams to three decimal places. Store money as whole Rupiah integers and never calculate money with binary floating-point values.
- Keep gold price updates as historical rows. Select the latest effective price for the item's purity at the relevant transaction time.
- A sale stores price, weight, fee, discount, and purchase cost snapshots. Later edits to inventory or gold prices do not change completed sales.
- Fixed-price inventory uses its configured fixed selling price, which already includes making fees.
- Weight-based pricing is `weight in grams × latest effective gold price per gram + making fee`. A total item selling-price override replaces the calculated total.
- Round to the nearest whole Rupiah; fractional values of 0.50 Rupiah or more round up. Use scaled integer arithmetic, never binary floating point.
- Do not label gross profit as net profit. Gross profit is completed net sales revenue less the historical purchase cost snapshots, excluding cancelled sales.

## Sales and payments

- Checkout revalidates item availability, authorization, price, discount, payment amounts, and customer identifiers on the server.
- Checkout locks selected inventory rows and commits the sale, sale items, payment records, stock movements, and audit log in one database transaction.
- Unique idempotency keys and database constraints prevent duplicate submissions. UI button disabling is only a usability aid.
- A physical item can belong to at most one active completed sale.
- The MVP has no tax. Each completed sale has one recorded payment using cash, bank transfer, QRIS, debit, or other.
- Payment must equal the final total exactly; partial payments and overpayments are rejected, and change is zero.
- Invoices use `INV-YYYYMMDD-0001` numbering with an atomic daily sequence.
- Recalculate the latest effective price at checkout and snapshot the result. A total selling-price override replaces the calculated per-gram amount.
- Item and order discounts are fixed Rupiah amounts. Only owner/admin can set them, and each discount is limited to its applicable subtotal.
- Only the owner may cancel a completed sale. Require a reason, confirmation that payment reversal or refund was handled, and confirmation that the physical item was returned in sellable condition.
- Preserve the original sale and payment history after cancellation. Reprint cancelled receipts with a clear cancelled mark.
- Never expose purchase costs or profit to admins or cashiers.

## Reports

- Revenue is the sum of `grand_total` for completed sales. That value already includes item and transaction discounts; do not subtract discounts again or add payment totals to revenue.
- Payment-method reports sum the single recorded payment for each completed sale. Cancelled sales and their historical payments are excluded from sales analytics.
- Category revenue distributes each transaction discount proportionally across its item categories, with whole-Rupiah remainder assigned deterministically, so the category totals match completed net revenue.
- Gross profit is completed net sales revenue minus the purchase-cost snapshots on those sale items. It is not net profit and is available to the owner only.
- Reports use the transaction's saved category and cost snapshots where historical values matter. Date filters are limited to 366 days per request.

## Localization

- Application locale: `id`.
- Business timezone: `Asia/Jakarta`.
- Currency: IDR, shown as `Rp1.250.000`.
- Weight unit: gram.
- Dates: `DD/MM/YYYY`; time: 24-hour.
- Store timestamps consistently and apply the business timezone when displaying data and generating reports.

## Buyback (Customer Gold Purchase)

- Authorized store staff (Owner, Admin, Cashier) record buyback transactions via the internal `buybacks` page (`manage-buybacks`).
- Individual sellers in buyback transactions are modeled as **Customers** (`customer_id` optional, with seller name/phone/identity snapshots kept on `buybacks`), never as Suppliers (`suppliers` are reserved for inventory procurement).
- Buyback records are standalone financial history and do not automatically add items into sellable `inventory_items`.
- `total_amount` is always calculated on the server from `weight_grams` (`DECIMAL(10,3)`) and whole-Rupiah `price_per_gram` using exact integer milligram arithmetic (rounded half-up to whole Rupiah).
- Every buyback transaction requires an uploaded proof of sale (JPG, PNG, WebP, or PDF, max 5 MB), auto-compressed for images via `ProofImageService`, stored on the private `local` disk, and served only through an authenticated, gate-authorized route.
- Buyback numbers (`BB-YYYYMMDD-NNNN`) are immutable and buyback records cannot be permanently deleted.

## Inventory Quantity, Unit & Availability (2026-12 Update)

- Each `inventory_items` record tracks `quantity` (`unsignedInteger`), `unit` (`pcs`, `pasang`, `set`, `batang`, `keping`), and `is_active` (`boolean`, toggle **Aktif dijual**).
- `weight_grams`, `purchase_cost`, and selling price are stored **per 1 unit** of the item.
- Items with `quantity = 0` or previously sold items may be restocked/corrected via the Edit modal; every quantity change appends an immutable `stock_movements` entry with `previous_quantity`, `new_quantity`, and `quantity_delta`.
- Items that already have `sale_items` history can never be permanently deleted.
- The internal `status` column is synchronized automatically (`is_active = false` → `inactive`, `quantity = 0` → `sold`, otherwise `available`).

## POS Checkout, Cash Change & Receipt Export (2026-12 Update)

- POS displays only items where `is_active = true` and `quantity > 0`. Cashiers select `quantity` per item (capped at available stock and revalidated under `lockForUpdate()`).
- Line subtotal is `(unit_price * quantity) - discount_amount`. Completing a sale decrements `inventory_items.quantity`; cancelling a sale restores `sale_items.quantity` back to stock (even for partial-stock sales).
- Cash payments accept `payment_amount >= grand_total` and store `paid_amount` and `change_amount`. Non-cash payments require exact `payment_amount === grand_total`.
- Optional transaction proof images (JPG/PNG/WebP, max 5 MB) are compressed via `ProofImageService` on save and audited as `sale.proof_uploaded`.
- Both printable A4 receipts (POS purchase & Buyback sale) lock the store name to `ANARA GOLD`, use `public/images/anara-gold-logo.png` as the header logo, and `public/images/anara-gold-mark-cream.png` as a centered watermark backdrop. Store address, phone, tagline, Instagram, notes/statement, and footer remain editable in **Nota & Label**.
- **Unduh Nota** in POS, Riwayat transaksi, and Buyback opens an A4 preview modal and directly downloads a `.pdf` file generated client-side (`html-to-image` + `jsPDF`, bundled statically into `public/build/`).
- Reports and Dashboard aggregate `purchase_cost_snapshot * quantity` for gross profit, `SUM(sale_items.quantity)` for category quantities, and `SUM(quantity)` / `SUM(weight_grams * quantity)` for active inventory.
