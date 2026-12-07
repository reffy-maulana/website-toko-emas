# Testing Strategy

The project uses Pest and Laravel's testing tools from the official Livewire starter kit. Module 1 covers master-data CRUD, role authorization, append-only gold prices, effective-time lookup, pricing arithmetic, and category seeding. Module 2 covers inventory identifiers, role-gated pages, photo validation, pricing display, stock movements, audit records, and protection of purchase costs. Module 3 covers customer management and quick creation, POS access, exact payment, checkout snapshots, idempotency, discounts, missing-cost rejection, sales history, cancellation, stock movement, and purchase-cost privacy. Module 4 covers SVG QR generation, role-gated single/batch labels, receipt sizes and privacy, cancelled receipts, owner-only print settings, label settings validation, calibration access, and POS scanner state. Module 5 covers dashboard aggregates, role-specific gross profit visibility, date filters and limits, exact category discount allocation, completed-sale filtering, payment, inventory, movement and customer reports, plus CSV and print access.

Module 0 includes tests for the owner/admin/cashier permission matrix, registered authorization gates and user policy, and the interactive first-owner command. Module 1 and Module 2 feature tests exercise the new tables with SQLite. Module 7 covers owner-managed staff accounts, safe role assignment, audit records, password exclusion from logs, and role-gated audit history. These SQLite tests do not verify MySQL-specific migration execution or concurrency behavior.

## Test layers

- **Unit tests:** pricing, money rounding, invoice formatting, and other deterministic domain rules.
- **Feature tests:** authentication, authorization, validation, inventory CRUD, sales, payments, cancellation, printing, reports, and sensitive-data access.
- **Livewire tests:** component validation, filters, pagination, form flows, POS cart behavior, and forbidden actions.
- **MySQL integration tests:** row locks, atomic checkout, rollback, idempotency, concurrent item sales, and foreign key behavior.
- **Manual checks:** camera access over HTTPS, USB scanner input, chart lifecycle, receipt output, label calibration, and real printers.

SQLite is suitable for many fast application tests, but it does not establish correctness of MySQL locking or concurrent sales. Those cases must run against a dedicated MySQL test database.

## Useful commands

```sh
composer run lint:check
composer run types:check
php artisan test
```

The `composer run test` script combines configuration clearing, Pint, Larastan, and the Laravel test runner. Use a dedicated local or test database. Never point a test suite at production data.

### MySQL integration suite

`composer run test:mysql` uses `phpunit.mysql.xml`, which forces the connection to MySQL and the schema name `gold_shop_test`. It leaves the host and credentials to the configured environment, so confirm that `.env` points to a disposable local/test MySQL server before running it. `DB_URL` is cleared by the test configuration.

The integration test case skips before Laravel migrations unless `MYSQL_TESTS_CONFIRM` is set to the exact value below. Once enabled, Laravel prepares `gold_shop_test` with the migrations and rolls each test back to a clean state. Initial database preparation may recreate tables, so all data in that schema must be disposable.

```powershell
$env:MYSQL_TESTS_CONFIRM = 'I_HAVE_CREATED_A_DISPOSABLE_GOLD_SHOP_TEST_DATABASE'
composer run test:mysql
Remove-Item Env:MYSQL_TESTS_CONFIRM
```

Never set the confirmation value when the configured host is production or contains data that cannot be destroyed. Do not use this suite as a way to apply migrations to the application's normal database.

The suite checks InnoDB table engines, checkout rollback after payment validation fails, and successful checkout idempotency. Passing it is required before making MySQL locking or transaction claims; a skipped run is not a pass.

## Coverage priorities

Cover role permissions, server-side monetary validation, item availability, historical price snapshots, duplicate checkout prevention, transaction rollback, owner-only cancellation, receipt privacy, report accuracy, SKU and QR uniqueness, and protection of purchase cost data.

Do not claim a test passed unless it was run against the intended environment. Use MySQL rather than SQLite for concurrency claims.
