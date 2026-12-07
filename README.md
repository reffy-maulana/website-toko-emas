# Gold Shop Management System

A single-store management system for Indonesian jewelry retail. The application will cover point of sale, individually tracked inventory, customers, gold pricing, QR labels, receipts, reporting, users, and audit history.

## Project status

This repository contains the Laravel foundation, the official Livewire starter kit, the requested QR and chart packages, and project documentation. Module 0 provides role authorization and secure owner setup. Module 1 provides category, gold-purity, supplier, and historical gold-price management plus the pricing service. Module 2 provides individual inventory records, pricing display, image uploads, and stock movement history. Module 3 provides customer management, POS drafts and checkout, payment records, sales history, and owner-only cancellation. Module 4 provides POS camera scanning, printable jewelry labels, receipts, and owner-only print settings. Module 5 provides a database-backed dashboard, operational reports, owner-only gross profit reports, CSV export, and print views. Module 6 adds an isolated MySQL integration test configuration and deployment/backup runbooks; its MySQL suite and restore rehearsal still need a dedicated isolated environment. Module 7 provides owner-only staff account management and audit history. Apply the application migrations to the configured MySQL database before using it. See [the project plan](docs/PROJECT_PLAN.md).

## Technology

- PHP 8.3 or later and Laravel 13
- Laravel Livewire Starter Kit with class-based Livewire 4 components, Blade, Tailwind CSS 4, Flux UI Free, and session authentication
- MySQL with InnoDB and Eloquent
- Vite Plus / Vite for local asset development and production asset builds
- Chart.js, `chillerlan/php-qrcode`, and `html5-qrcode`
- Pest, Laravel test tooling, Pint, and Larastan

Node.js is needed to install and compile frontend assets during development or deployment preparation. The production server only serves the compiled assets and does not need a Node.js process.

## Requirements

- PHP 8.3 or later with Ctype, cURL, DOM, Fileinfo, Filter, Hash, Mbstring, OpenSSL, PDO MySQL, Session, Tokenizer, and XML extensions
- Composer 2
- PHP Zip or a compatible 7-Zip/unzip utility for Composer package archives
- MySQL 5.7 or later with InnoDB for the application database
- Node.js 22.18 or later and npm for local frontend work
- Git

## Local setup

1. Install Composer dependencies:

   ```sh
   composer install
   ```

2. Create a local environment file and application key:

   ```sh
   cp .env.example .env
   php artisan key:generate
   ```

   On PowerShell, use `Copy-Item .env.example .env` for the copy step.

3. Set `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env` for a dedicated local MySQL database. Review the connection before running any migration.

4. Install frontend packages and compile assets:

   ```sh
   npm ci
   npm run build
   ```

5. After confirming the database points to the intended local database, apply the migrations present in the repository:

   ```sh
   php artisan migrate
   ```

   These migrations create the framework tables, user roles, master data, inventory, stock movements, audit logs, customers, sales, sale items, payments, invoice sequences, and store print settings.

6. Create the public storage link for inventory photos and the store logo:

   ```sh
   php artisan storage:link
   ```

7. Seed the default jewelry categories:

   ```sh
   php artisan db:seed
   ```

   The seeder creates categories only. It does not create a default user or password.

8. Create the first owner account:

   ```sh
   php artisan app:create-owner
   ```

   The command asks for the owner's name, email, and password. It verifies the email, assigns the owner role, and refuses to create another owner. Public registration is disabled, and the project does not seed a shared default account.

For local development, run `php artisan serve` and `npm run dev` in separate terminals.

## Documentation

- [Project plan](docs/PROJECT_PLAN.md)
- [Database schema](docs/DATABASE_SCHEMA.md)
- [Business rules](docs/BUSINESS_RULES.md)
- [Component architecture](docs/COMPONENT_ARCHITECTURE.md)
- [Shared hosting deployment](docs/DEPLOYMENT.md)
- [Printing guide](docs/PRINTING_GUIDE.md)
- [Testing strategy](docs/TESTING.md)
- [Release QA checklist](docs/QA_CHECKLIST.md)
- [Agent instructions](AGENTS.md)

Never commit `.env`, database credentials, generated keys, or other secrets.
