# Windows Development Setup

How to run this Bagisto 2.4.10 B2B Marketplace repository on a Windows laptop for local development.
Written from a real fresh-clone setup on Windows 11 (December 2026).

> Architecture and project status live in [`docs/architecture/current-project-status.md`](../architecture/current-project-status.md).

## 1. Requirements

| Tool | Required | Why |
|---|---|---|
| PHP | **8.3.x** (`>=8.3 <8.5`) | `composer.json` and `bagisto/b2b-suite` v2.2.0 both require `>=8.3 <8.5`. PHP 8.4/8.5 will be rejected by Composer. |
| Composer | 2.x | Uses the committed `composer.lock` (232 packages). |
| GNU `patch` | on `PATH` | `cweagans/composer-patches` applies `patches/bagisto-graphql-api-2.4-compat.patch` to `bagisto/graphql-api`. Git for Windows ships it at `C:\Program Files\Git\usr\bin\patch.exe`. Without it the patch can fail silently and GraphQL breaks. |
| Node.js / npm | Node 20+ (verified with Node 26.13.1 / npm 11.20.0) | Root Vite 6 build. |
| MySQL | 8.0 | Matches the Sail `mysql/mysql-server:8.0` service in `docker-compose.yml`. |
| Git | any recent | |

### PHP extensions

Required by `composer.json` / `composer.lock`:

`bcmath`, `calendar`, `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `gd`, `iconv`, `intl`, `json`, `libxml`, `mbstring`, `openssl`, `pdo`, `pdo_mysql`, `session`, `simplexml`, `sodium`, `tokenizer`, `xml`, `xmlreader`, `xmlwriter`, `zip`, `zlib`.

On the official Windows builds `bcmath`, `calendar`, `ctype`, `dom`, `iconv`, `json`, `session`, `tokenizer`, `xml*` and `zlib` are compiled in. These must be enabled in `php.ini`:

```ini
extension_dir = "ext"
extension=curl
extension=fileinfo
extension=gd
extension=intl
extension=mbstring
extension=openssl
extension=pdo_mysql
extension=sodium
extension=zip
extension=exif
memory_limit = 1G
```

Check with `php -m` and `php --ini` (the "Loaded Configuration File" must not be `(none)`).

## 2. Install PHP 8.3 and Composer

```powershell
winget install --id PHP.PHP.8.3 --exact --source winget
```

winget installs to `%LOCALAPPDATA%\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe`. It ships **no `php.ini`**: copy `php.ini-development` to `php.ini` in that folder and enable the extensions above.

If another PHP (for example 8.5) is also installed, make sure the 8.3 folder comes **first** in your user `PATH`, then open a new terminal and confirm `php -v` reports 8.3.

Composer: there is no Composer package in the winget catalog. Either run the official installer from https://getcomposer.org/download/ (point it at the PHP 8.3 `php.exe`), or download `composer.phar` from the same page, verify its SHA-256, and add a `composer.bat` next to it:

```bat
@"C:\path\to\php83\php.exe" "%~dp0composer.phar" %*
```

A helper script that does all three (php.ini, composer.phar with checksum, PATH order) was used on this laptop: `%USERPROFILE%\dev-tools\setup-php83.ps1` (not part of the repository).

## 3. Install dependencies

```powershell
composer install
```

- Never run `composer update`; the lockfile is authoritative.
- After install, confirm the GraphQL patch applied: the output must contain `Applying patches for bagisto/graphql-api`. If it did not, ensure `patch.exe` is on `PATH`, delete `vendor\bagisto\graphql-api`, and run `composer install` again.

Frontend (root):

```powershell
npm ci
npm run build
```

`npm ci` installs exactly what `package-lock.json` pins and never rewrites it. npm 11 warns that the `esbuild` postinstall script is not approved; the build still works because the platform binary comes from `@esbuild/win32-x64`.

The Shop, Admin, Installer and B2B Suite theme bundles are **committed** under `public/themes/*` and do not need rebuilding. `packages/Webkul/Shop` and `packages/Webkul/Admin` have no lockfiles, so only rebuild them if you change their sources.

## 4. `storage/` directory

`.gitignore` ignores `storage/*`, so a fresh clone has **no `storage/` folder at all** and Laravel will fail to boot. Create it:

```powershell
New-Item -ItemType Directory -Force storage\app\public, storage\framework\cache\data, storage\framework\sessions, storage\framework\views, storage\framework\testing, storage\logs
```

## 5. `.env`

```powershell
Copy-Item .env.example .env   # only if .env does not exist yet
```

Set at least:

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
APP_ADMIN_URL=admin
APP_TIMEZONE=Africa/Cairo        # .env.example ships Asia/Kolkata
APP_CURRENCY=EGP                 # Marketplace checkout/financials are EGP-only

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=bagisto_b2b
DB_USERNAME=...
DB_PASSWORD=...
```

Then generate an application key **once** for a new `.env` (never regenerate on an environment that already has encrypted data or sessions you care about):

```powershell
php artisan key:generate
```

Never point a local `.env` at production credentials.

## 6. MySQL

Pick one:

- **Docker** (Docker Desktop already installed):

  ```powershell
  docker run -d --name bagisto-mysql -p 3306:3306 -e MYSQL_ROOT_PASSWORD=<choose> -e MYSQL_DATABASE=bagisto_b2b -v bagisto-mysql:/var/lib/mysql mysql:8.0
  ```

- **Native** MySQL 8.0 Community Server for Windows.

Then choose how to fill the database:

1. **Restore an existing development dump (recommended).** The old machine kept dumps in the git-ignored `db-backups/` folder. Restore with `mysql -u <user> -p bagisto_b2b < dump.sql`, then run `php artisan migrate` to apply only pending migrations.
2. **Brand-new empty database** (what this laptop uses: Docker container `bagisto-mysql`, database `bagisto_b2b`). `B2BSuiteServiceProvider::boot()` (vendor, line 61) calls `core()->getConfigData('b2b.general.settings.active')`, which resolves the current channel and queries `channels` before any table exists, so **every** artisan command fails on an empty database, including the installer. Verified workaround used on 2026-12-11 (local-only, reverted immediately, nothing committed):
   1. In `bootstrap/providers.php` temporarily comment out `B2BSuiteServiceProvider::class,`.
   2. `php artisan bagisto:install --no-interaction` (uses `.env` values: set `APP_CURRENCY=EGP` and `APP_TIMEZONE=Africa/Cairo` first; generates `APP_KEY`, creates the default admin `admin@example.com` / `admin123`, runs `storage:link`).
   3. Restore the `B2BSuiteServiceProvider::class,` line (`git diff bootstrap/providers.php` must be empty).
   4. `php artisan b2b-suite:install --no-interaction` (runs the 23 B2B Suite migrations and enables `b2b.general.settings.active`).
   5. `php artisan jwt:secret` (GraphQL returns HTTP 500 `SecretMissingException` without `JWT_SECRET`).
   6. `composer dump-autoload` to finish the package discovery that failed during `composer install`.

   Change the default admin password after first login.

   Details on the installer itself: Use `php artisan bagisto:install` **only against the new empty database**: it runs `db:wipe` and `migrate:fresh` (see `packages/Webkul/Installer/src/Console/Commands/Installer.php`), then creates the schema, seeds the default channel/locale/currency/admin, and prompts for values). Then run `php artisan b2b-suite:install`. Afterwards set the channel base currency to EGP in the admin.

Never run `migrate:fresh`, `db:wipe` or `bagisto:install` against a database that already has data.

## 7. Artisan setup commands

```powershell
php artisan storage:link
php artisan optimize:clear
php artisan migrate:status          # read-only check
php artisan route:list --path=marketplace
```

## 8. Run the app

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

| Area | URL |
|---|---|
| Storefront | http://127.0.0.1:8000/ |
| Admin | http://127.0.0.1:8000/admin (`APP_ADMIN_URL`) |
| Marketplace admin | http://127.0.0.1:8000/admin/marketplace/vendors, `/vendor-products`, `/vendor-orders` |
| Marketplace storefront | http://127.0.0.1:8000/marketplace |
| Vendor application | http://127.0.0.1:8000/vendor/apply (customer login required) |
| Vendor portal | http://127.0.0.1:8000/vendor/{vendor-slug}/dashboard |
| GraphQL | http://127.0.0.1:8000/graphql (POST) |
| Customer login | http://127.0.0.1:8000/customer/login |
| Company account area (B2B Suite) | http://127.0.0.1:8000/customer/account/company-profile, `/company-credit`, `/users`, `/roles`, `/quotes`, `/purchase-orders`, `/requisitions` |
| Admin B2B | http://127.0.0.1:8000/admin/b2b/companies, `/company-credits`, `/company-catalogs`, `/quotes`, `/purchase-orders` |

All taken from `php artisan route:list` (685 routes). Storefront, `/admin/login`, `/marketplace` and `/customer/login` returned HTTP 200; vendor, company and marketplace-admin pages redirect to login; GraphQL `getDefaultChannel` returned `default`.

For Vite hot reload during frontend work: `npm run dev` in a second terminal.

## 9. Tests

`tests/TestCase.php` uses `DatabaseTransactions` against whatever database the environment points to, and `phpunit.xml` sets `APP_ENV=testing`, so Laravel loads **`.env.testing`** when it exists. Never run tests against the development database `bagisto_b2b`.

Dedicated test database (set up 2026-12-11):

1. Create the database and grant the app user (needs the MySQL root account of the local container):

   ```powershell
   "CREATE DATABASE IF NOT EXISTS bagisto_b2b_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; GRANT ALL PRIVILEGES ON bagisto_b2b_test.* TO 'bagisto'@'%'; FLUSH PRIVILEGES;" | docker exec -i bagisto-mysql sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD"'
   ```

2. `.env.testing` (git-ignored by `.env.*`) is a copy of `.env` with `APP_ENV=testing` and `DB_DATABASE=bagisto_b2b_test`.
3. Load the schema and reference data. A brand-new database cannot run the installer directly (see section 6), so copy the migrated development database and remove its catalog and marketplace content, which leaves the same state as a fresh install plus all migrations:

   ```powershell
   php scripts\prepare-test-database.php
   ```

   The script refuses to run unless the target database name ends in `_test`.

4. Run the Marketplace suite:

   ```powershell
   php artisan test --testsuite="Marketplace Feature Test"
   ```

After new migrations, apply them to the test database too: `php artisan migrate --env=testing`.

## 10. Windows troubleshooting

| Symptom | Cause / fix |
|---|---|
| `Failed opening required vendor/autoload.php` | `vendor/` is git-ignored; run `composer install`. |
| `Your requirements could not be resolved ... php >=8.3 <8.5` | Wrong PHP on `PATH` (e.g. 8.5). Put PHP 8.3 first; open a new terminal. |
| `the requested PHP extension curl/mbstring/... is missing` | No `php.ini` loaded (`php --ini`). Create it and enable extensions. |
| `composer install` ends with `Script @php artisan package:discover ... returned with error code 1` and `SQLSTATE[HY000] [2002]` | Packages are installed; Bagisto queries `channels` while booting, so the post-install script needs a reachable, populated database. Configure the DB, then run `composer dump-autoload` (or `php artisan package:discover`). |
| `composer` not recognized | Composer not installed or its folder not on `PATH`. |
| GraphQL error `Failed to find class Webkul\Theme\Models\ThemeCustomization` | The graphql-api patch was not applied. Put `patch.exe` on `PATH`, delete `vendor\bagisto\graphql-api`, `composer install`. |
| `file_put_contents(...storage/framework/...)` / `The ... directory must be present and writable` | `storage/` missing; see step 4. |
| `SQLSTATE[HY000] [2002]` | MySQL not running or wrong host/port. |
| `Table '...channels' doesn't exist` on any artisan command | Database is empty and B2B Suite's provider queries config at boot; see §6 option 2. |
| GraphQL HTTP 500, `SecretMissingException` in `storage/logs/laravel.log` | `php artisan jwt:secret`. |
| Marketplace cart throws "supports EGP carts only" | Channel base currency is not EGP. |
| Long-path errors during `composer install` | `git config --global core.longpaths true` and enable Windows long paths. |
