# Project Instructions

## Product scope

- Build a single-store gold and jewelry management system for Indonesian retail.
- Keep user-facing text in Bahasa Indonesia. Use English for source names, database identifiers, and technical documentation.
- Follow the requirements and decisions recorded in `docs/`. Update the documents when a business rule or schema decision changes.
- Do not expand the MVP into multi-branch management, e-commerce, installment credit, accounting, tax automation, or pawn workflows.

## Application structure

- Follow `DESIGN.md` for UI design, color, responsive layouts, and shared surface styles across the application.
- Use Laravel 13, Blade, and class-based Livewire 4 components. Keep the application a modular monolith.
- Keep business rules in service classes and authorization in policies or gates. Livewire is an interaction layer, not the home of transaction logic.
- Use Eloquent models and explicit foreign keys. Avoid unnecessary repository abstractions.
- Use Livewire's bundled Alpine.js only. Do not add a second Alpine initialization.
- Treat Livewire public state and action arguments as untrusted input. Revalidate prices, permissions, item availability, and totals on the server.

## Data and security

- Use MySQL with InnoDB. Keep historical sales, payments, and stock movement records; do not cascade-delete financial history.
- Store weight as `DECIMAL(10,3)` grams and money as whole Rupiah integers. Do not use floating-point values for money.
- Keep QR contents opaque. Never expose purchase cost, profit, or customer data through a QR code or unauthorized component state.
- Never trust a client-submitted selling price, discount, idempotency key, SKU, or inventory status.
- Never put credentials, `.env` contents, passwords, or access tokens in source control or logs.
- Inspect the active `.env` database connection before running migrations or database commands. Do not run destructive database operations against existing data.
- Public registration is disabled. Keep it disabled unless the owner explicitly changes the product requirement.

## Quality and deployment

- Add Pest feature or unit coverage for implemented behavior. Use MySQL integration tests for locking and concurrency claims; SQLite does not prove MySQL concurrency behavior.
- Run the relevant checks after changing application code. Do not claim checks that were not run.
- Build frontend assets with Node.js locally. Do not add a Node.js runtime, Redis, persistent queue worker, WebSocket server, or Docker requirement to production.
- Keep the Laravel project root outside the public web root. Serve only the `public/` directory.
- Use native browser printing and dedicated Blade print views for receipts and labels.

## Always-on Skills

On every prompt, always load and apply the local skills installed in `.agents/skills/`:

- **antislop**: Read `.agents/skills/antislop/SKILL.md` and the relevant task skill (`antislop-ui`, `antislop-copywriting`, `antislop-human`, `antislop-layoutmobile`, `antislop-code`, `antislop-pixel`) before generating, editing, or reviewing UI, web pages, user-facing copy, or code comments.
- **design-taste-frontend & taste-copywriting**: Read `.agents/skills/design-taste-frontend/SKILL.md` and `.agents/skills/taste-copywriting/SKILL.md` for all frontend, UI, layout, and copywriting work, while keeping `DESIGN.md` as the primary visual direction.
