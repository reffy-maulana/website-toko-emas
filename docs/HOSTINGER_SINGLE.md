# Deploy to Hostinger Single without SSH

This layout is for an existing PHP website whose document root is fixed at
`public_html`. The Laravel application and its `.env` remain outside that
directory. Only the contents of Laravel's `public` directory and the dedicated
front controller are placed in `public_html`.

## Before uploading

- Verify that PHP 8.3 and the required PHP extensions in `DEPLOYMENT.md` are enabled.
- Back up the existing site, the database, uploaded images and the application key.
- The imported database must correspond to the code being deployed. Inspect the
  `migrations` table in phpMyAdmin against `database/migrations`; do not run
  `migrate:fresh`, import over existing data, or seed the database again.
- Build frontend assets locally with `npm ci` and `npm run build`. Install
  production Composer dependencies from `composer.lock` in a separate build
  directory using the same PHP major and minor version as the server.
- Upload no SQL dumps, local `.env`, development dependencies, `node_modules`,
  or build archives to a public directory.

## Folder layout

```text
/home/u282642898/domains/anara-gold.shop/
  laravel/                 # application including vendor and production .env
  public_html/             # contents of the public package only
    index.php              # deploy/hostinger-single/index.php
    .htaccess              # copied from the application's public/.htaccess
    build/
    storage/.htaccess      # deploy/hostinger-single/storage/.htaccess
```

The dedicated `index.php` expects the application at the exact sibling path
shown above and tells Laravel to use `public_html` as its public path. Do not
use it for installations in another layout without updating and testing it.
Keep the public package's `.htaccess` files, including the one in `storage`.
Check that the server honors these rules before uploading photos or real data.

Upload the application package into the `laravel` directory with File Manager.
Upload the public package into `public_html`; ensure archive extraction includes
hidden `.htaccess` files. Remove uploaded ZIP files after extraction. Do not
overwrite existing files without checking them first. Verify the application,
`.env`, source code and backup files are not publicly accessible.

## Production environment

Create `laravel/.env` from `.env.example` using File Manager. Set:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://anara-gold.shop
APP_KEY=base64:REPLACE_WITH_SECRET_KEY
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=u282642898_gold_shop
DB_USERNAME=u282642898_anara
DB_PASSWORD=REPLACE_WITH_DATABASE_PASSWORD
SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
PUBLIC_UPLOADS_IN_WEBROOT=true
```

Generate a key locally with `php artisan key:generate --show` and enter it
privately. Preserve the original key when restoring encrypted application data.
Never copy the local database credentials or send secrets in chat. The server
must be able to write `laravel/storage`, `laravel/bootstrap/cache`, and
`public_html/storage`. Do not upload cached local configuration files from
`bootstrap/cache`; Composer's package discovery files are safe to regenerate.

With `PUBLIC_UPLOADS_IN_WEBROOT=true`, the `public` filesystem disk stores item
photos and the store logo in `public_html/storage` without a symbolic link.
Copy existing files from `storage/app/public` into that directory while keeping
their relative paths. Buyback proofs and other private files remain in
`laravel/storage/app/private`; copy them separately if needed. SQL backups do
not include uploaded files. Back up both upload locations and the database.

## Verify

1. Confirm HTTPS and domain email verification in hPanel.
2. Test login with an existing imported account, dashboard and a Livewire action.
3. Upload and display a test image, then verify old images and the store logo.
4. Verify an unauthenticated request to a private buyback proof is denied.
5. Check that `.env`, application source and a non-image test file under
   `/storage/` cannot be downloaded or executed. Stop if protections fail.
6. Test checkout only with a controlled test record, then reports and printing.
7. Check `laravel/storage/logs` on errors while keeping `APP_DEBUG=false`.

Without server-side Artisan access, migration status and pending migrations
cannot be applied or verified by Artisan on the host. Compare migration names
in phpMyAdmin and arrange an appropriate terminal or managed deployment before
updating a database that has pending migrations. The database backup feature
also requires `mysqldump` and permission for PHP to run it; test on the host.
