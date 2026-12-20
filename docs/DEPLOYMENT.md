# Shared Hosting Deployment

For Hostinger Single Web Hosting, see [HOSTINGER_SINGLE.md](HOSTINGER_SINGLE.md).
That deployment keeps the application outside `public_html` and uses a separate
front controller because the host fixes the domain's document root.

The target is conventional cPanel hosting with Apache, PHP, and MySQL. Confirm the actual plan supports the requirements below before deployment; the project has not been deployed to a hosting account yet.

## Server requirements

- PHP 8.3 or later with Ctype, cURL, DOM, Fileinfo, Filter, Hash, Mbstring, OpenSSL, PDO MySQL, Session, Tokenizer, and XML extensions.
- MySQL 5.7 or later with InnoDB and a database/user created in cPanel.
- HTTPS and a document root that can point at this project's `public/` directory.
- Writable `storage/` and `bootstrap/cache/` directories for the web process.
- No Node.js process, Redis service, WebSocket server, Docker daemon, or persistent queue worker is required in production.

## Build and upload

1. Build frontend assets on a development machine with the Node version recorded in `.nvmrc`:

   ```sh
   npm ci
   npm run build
   ```

2. Install production Composer dependencies from the lock file with `composer install --no-dev --optimize-autoloader --no-interaction` in a compatible build environment when the host does not provide Composer.
3. Keep the Laravel project root outside the public web root. Configure the domain's document root to the project's `public/` directory. Do not move Laravel's root `index.php` to `public_html` or expose `.env`, `vendor/`, `storage/`, or other project files.
4. Upload the source, `vendor/` dependencies, and compiled `public/build/` assets using a secure deployment method. Keep the production `.env` on the server and out of the upload artifact.
5. Set a unique `APP_KEY`, `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://...`, `APP_LOCALE=id`, `APP_TIMEZONE=Asia/Jakarta`, and the cPanel MySQL credentials. Set `SESSION_DRIVER=file`, `CACHE_STORE=file`, and `QUEUE_CONNECTION=sync` unless the hosting plan has a deliberate alternative configuration.
6. Ensure the database is dedicated to this application. Take a backup and review `php artisan migrate:status`; apply only reviewed migrations with `php artisan migrate --force`.
7. Run `php artisan storage:link`, then `php artisan db:seed --force` to add default categories. Create the first owner as described below.
8. Ensure `storage/` and `bootstrap/cache/` are writable by PHP, while keeping the rest of the application non-public.
9. After configuration is correct, run `php artisan optimize`. Verify the HTTPS URL, login, Livewire updates, asset URLs, inventory photo upload and display, POS checkout in a controlled test, reports, and printing in the target host.

## Dependency installation

When installing production Composer packages on the server, use the lock file:

```sh
composer install --no-dev --optimize-autoloader
```

If Composer or SSH access is not available on the host, install dependencies in a compatible build environment and upload `vendor/`. The build environment must use the same PHP major/minor version and extensions as production.

## Initial owner

Public registration is not a production setup path. The interactive `php artisan app:create-owner` command prompts for the owner's name, email, and password, verifies the email, and refuses to create a second owner. Run it over a trusted terminal after database setup. Do not expose a public registration form or create an undocumented default password.

## Backup and restoration

- The owner can download a database-only SQL backup from store settings. PHP must be allowed to launch `mysqldump`; set `BACKUP_MYSQLDUMP_PATH` to its executable when it is not on the web process PATH. The database account needs privileges for tables, views, triggers, routines and events. This export does not include uploaded photos, logos, or the application key; preserve those separately for a complete restore.
- Back up MySQL and uploaded application files (`storage/app/public`, including item photos and the store logo) together on a schedule appropriate for store operations.
- Export MySQL with a transaction-consistent dump, for example `mysqldump --single-transaction --routines --triggers DATABASE_NAME > backup.sql`, using credentials supplied through a protected client configuration rather than a command-line password.
- Store database and file backups outside the public web root and restrict access to them. Encrypt off-host copies.
- Restore into a clean, isolated database with `mysql DATABASE_NAME < backup.sql`, then restore uploaded files to an isolated application copy. Never rehearse restore over the live database or live upload directory.
- Verify that the restored application can log in, find inventory and customer records, display stored photos, open completed sale details, and produce matching report totals before calling the backup usable.
- Record the rehearsal date, backup age, restore duration, and any missing files. Repeat after meaningful schema or storage changes.

### Restore rehearsal

1. Provision an isolated test database and a non-public application copy; confirm the copy's `.env` points only to those test resources.
2. Restore one selected database backup and its matching `storage/app/public` archive.
3. Check migration status without applying migrations, then log in with a test account and verify inventory photos, a sale receipt, and report totals.
4. Record the result and clean up the isolated copy using the hosting provider's normal process.

This runbook is ready, but an actual rehearsal still needs an isolated MySQL service and a real backup archive.

## Deployment constraints

- Do not expose arbitrary Artisan commands through public HTTP routes.
- Never set `APP_DEBUG=true` in production.
- Keep `.env` and the project root outside public access.
- If the host cannot point a domain at `public/`, use the separate public-root
  layout in `HOSTINGER_SINGLE.md` or choose a plan that can. Never publish the
  application root to work around the limitation.
