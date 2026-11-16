# RENT-ALL — Deployment Guide

Status: prepared in Phase 17 (Final Integration, Security & QA).
No real deployment was performed in Phase 17. This guide is the reviewed
procedure for Phase 18 and must be approved by the project owner first.

Conventions: production commands are shown for a Linux host (bash).
Windows/PowerShell equivalents are given where they differ. Replace
`/var/www/rent-all` with the real application path.

---

## 1. Server requirements

| Component | Requirement | Verified locally (Phase 17) |
|---|---|---|
| OS | Linux (Ubuntu 22.04/24.04 LTS recommended) or Windows Server | Windows 11 (development) |
| Web server | Nginx or Apache, document root = `public/` | `php artisan serve` only |
| PHP | 8.4 (composer.json minimum `^8.3`; project standard 8.4) | 8.4.14 |
| Laravel | 13.x (lock file) | 13.40.0 |
| Composer | 2.x | 2.11.1 |
| MySQL | 8.4 LTS, InnoDB, `utf8mb4` / `utf8mb4_unicode_ci` | 8.4.13 |
| Node.js / npm | Build machine only: Node 22 LTS or newer (Vite 8) | Node 24.13.0 / npm 11.6.2 |
| Disk | Room for `storage/app/public/listings` (WebP images, max 5 per listing, 5 MB upload limit each) | — |
| HTTPS | Required (session cookie must be `Secure` in production) | Not applicable locally |

Node.js is **not** required on the production server if `public/build` is
built on a CI/build machine and uploaded as an artifact.

## 2. PHP extensions

Required: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd` (**WebP
support required** for image conversion), `mbstring`, `openssl`,
`pdo_mysql`, `tokenizer`, `xml`. Recommended: `intl`, `zip`, `opcache`.

All of the above were present on the local development PHP build.

Check on the server:

```bash
php -m
php -r 'var_dump(function_exists("imagewebp"));'   # must print bool(true)
```

If `imagewebp` is unavailable, uploads still succeed but are stored in the
original format (larger files) — this degrades the green-coding goal.

## 3. MySQL

- Version 8.4 LTS. CHECK constraints are enforced (MySQL ≥ 8.0.16).
- Create a dedicated database and a dedicated least-privilege user. Do
  **not** use `root` in production.

```sql
CREATE DATABASE rent_all CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'rent_all_app'@'localhost' IDENTIFIED BY '<strong-unique-password>';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES
  ON rent_all.* TO 'rent_all_app'@'localhost';
FLUSH PRIVILEGES;
```

`CREATE/ALTER/INDEX/DROP/REFERENCES` are needed only while running
migrations; they can be revoked afterwards if a separate migration user is
used.

## 4. Composer

```bash
cd /var/www/rent-all
composer install --no-dev --optimize-autoloader --no-interaction
```

Never run `composer update` on production; deploy the reviewed
`composer.lock`.

## 5. Frontend build (npm)

On the build machine (or the server if Node is installed):

```bash
npm ci
npm run build
```

This produces `public/build/` (manifest + hashed CSS/JS + Inter fonts).
Phase 17 build result: `app.css` 54.92 kB (10.13 kB gzip), `app.js`
56.27 kB (19.69 kB gzip). Make sure `public/hot` does **not** exist on
production (it would point the app to a Vite dev server).

## 6. Environment (`.env`) setup

Start from `.env.example` and set at least:

| Key | Production value |
|---|---|
| `APP_NAME` | `RENT-ALL` (example file still says `Laravel`) |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` (**mandatory** — `true` exposes stack traces) |
| `APP_KEY` | generate once: `php artisan key:generate --force` (never reuse the local key, never commit) |
| `APP_URL` | `https://<domain>` |
| `LOG_LEVEL` | `warning` or `error` |
| `DB_*` | dedicated host/database/user/password from §3 |
| `SESSION_DRIVER` | `database` (the `sessions` table is used to revoke sessions on password reset/deactivation) |
| `SESSION_SECURE_COOKIE` | `true` (key not present in `.env.example`; add it) |
| `SESSION_LIFETIME` | `120` (default) |
| `CACHE_STORE` | `file` |
| `QUEUE_CONNECTION` | `database` (no queued jobs exist today; no worker required) |
| `FILESYSTEM_DISK` | `local` |
| `LISTING_IMAGES_DISK` | `public` |
| `MAIL_*` | a real SMTP/transactional provider. `MAIL_MAILER=log` (example default) means **password-reset e-mails are never delivered**. |
| `MAIL_FROM_ADDRESS` / `MAIL_FROM_NAME` | real sender address / `RENT-ALL` |

Rules:
- `.env` must never be committed, zipped, or copied between environments.
- File permission for `.env`: readable only by the deploy user and the
  web-server user (e.g. `chmod 640`).

## 7. Migration procedure

1. Put the site in maintenance mode: `php artisan down --retry=60`.
2. Take a verified backup (§11) **before** migrating.
3. Review pending migrations: `php artisan migrate:status`.
4. Apply: `php artisan migrate --force`.
5. Verify: `php artisan migrate:status` (all `Ran`) and that the 11 named
   CHECK constraints exist:

```sql
SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
WHERE TABLE_SCHEMA = DATABASE() AND CONSTRAINT_TYPE = 'CHECK'
ORDER BY CONSTRAINT_NAME;
```

Expected: `chk_image_sort_order`, `chk_listings_condition`,
`chk_listings_price`, `chk_listings_price_unit`, `chk_listings_status`,
`chk_listings_suspended`, `chk_rental_dates`, `chk_rental_status`,
`chk_users_deactivation`, `chk_users_role`, `chk_users_status`.

Prohibited on production: `migrate:fresh`, `migrate:refresh`,
`migrate:reset`, `db:wipe`, and `migrate:rollback` (the `down()` methods
drop tables and would destroy data). Do not edit applied migrations; use
new forward-only migrations.

Note: MySQL DDL is not transactional. If a migration fails midway, stop,
do not re-run blindly, inspect the schema, and restore from backup if
needed.

## 8. Seeder procedure

**Never run plain `php artisan db:seed` on production.**
`DatabaseSeeder` still creates a factory test user (`test@example.com`,
role `owner`, status `active`, factory password `password`). Running it
on production would create a publicly known login.

Seed reference data only, explicitly by class:

```bash
php artisan db:seed --class=Database\\Seeders\\CategorySeeder --force
php artisan db:seed --class=Database\\Seeders\\RegionSeeder --force
```

(PowerShell: `php artisan db:seed --class="Database\Seeders\CategorySeeder" --force`)

Both seeders are idempotent per Phase 16 (21 categories, 39 regions —
regional scope only; do not expand to all of Indonesia).

Initial admin account: create it manually through a reviewed one-off
procedure (e.g. `php artisan tinker` on the server) with a strong unique
password, `role=admin`, `status=active`. Never reuse local credentials.

## 9. Storage link and permissions

```bash
php artisan storage:link        # public/storage -> storage/app/public
```

Directory ownership/permissions (example: deploy user `deploy`, web user
`www-data`):

```bash
sudo chown -R deploy:www-data /var/www/rent-all
sudo find /var/www/rent-all -type f -exec chmod 644 {} \;
sudo find /var/www/rent-all -type d -exec chmod 755 {} \;
sudo chmod -R ug+rwX storage bootstrap/cache
chmod 640 .env
```

The web server document root must be `public/` only — never the project
root (otherwise `.env`, `storage/` and `vendor/` could be served).

## 10. Cache optimization

After `.env` is final:

```bash
php artisan optimize           # config, events, routes, views cache
```

Equivalent explicit commands: `config:cache`, `route:cache`,
`view:cache`, `event:cache`. After every deploy that changes config,
routes or views, re-run `php artisan optimize` (or `optimize:clear`
followed by `optimize`). Enable PHP `opcache` in production.

Note: once `config:cache` is active, `env()` is not read at runtime —
all configuration must come from `config/*.php` (already the case in
this codebase).

## 11. Backup

Minimum (budget-conscious) policy:

- **Database:** daily logical dump, kept ≥ 14 days, stored off-server.

```bash
mysqldump --single-transaction --routines --triggers \
  --default-character-set=utf8mb4 -u <backup_user> -p rent_all \
  | gzip > rent_all_$(date +%F_%H%M).sql.gz
```

- **Uploaded images:** daily copy/rsync of `storage/app/public/listings`.
- **Config:** keep a secure, access-controlled copy of the production
  `.env` (password manager / secret store), never in the repository.
- **Restore test:** restore a backup into a separate, non-production
  database at least once before go-live and after major changes
  (see the Phase 5.4.3E backup/restore verification documents).
- Backups must not be placed inside `public/` or the repository.

## 12. Deployment verification (smoke test)

After `php artisan up`:

1. `GET /up` → 200.
2. `GET /` and `GET /equipment` → 200, CSS/JS load from `/build/assets`.
3. `GET /.env` → 404 (document root is `public/`).
4. Response pages do not show Laravel debug pages (`APP_DEBUG=false`).
5. `GET /owner/dashboard` and `/admin/dashboard` as guest → redirect to
   `/login`.
6. Log in as the admin → admin dashboard loads; categories (21) and
   regions (39) are visible.
7. Register a test owner → redirected to login → log in → owner
   dashboard; set WhatsApp in profile; create an `unavailable` listing
   with one photo; verify a `.webp` file appears under
   `storage/app/public/listings` and loads via `/storage/listings/...`.
8. Request a password reset → e-mail arrives (mail transport works).
9. Session cookie has `Secure` and `HttpOnly` flags (browser dev tools).
10. Check `storage/logs/laravel.log` for new errors.
11. Remove/deactivate the smoke-test owner and its data per the
    project owner's instruction.

## 13. Rollback

Code rollback (no schema change in the release):
1. `php artisan down`.
2. Re-deploy the previous release directory / previous git tag
   (`composer install --no-dev`, previous `public/build`).
3. `php artisan optimize:clear && php artisan optimize`.
4. `php artisan up` and re-run §12 checks.

Release that included migrations:
- Do **not** use `migrate:rollback` (drops tables).
- Restore the database from the pre-deployment backup taken in §7 step 2
  into the production database during the maintenance window, then
  re-deploy the previous code release. Any data written after the backup
  is lost, so keep the maintenance window closed until verification
  passes.
- Restore `storage/app/public/listings` from backup if needed.

Recommended layout: release directories (`releases/<timestamp>`) with a
`current` symlink and shared `storage/` and `.env`, so code rollback is a
symlink switch.

## 14. Items requiring project-owner decisions before production

See `docs/qa/PHASE-17-FINAL-INTEGRATION-SECURITY-QA-REPORT.md` §J.
In particular: `DatabaseSeeder` test-user guard, route throttling for
registration/forgot-password, WhatsApp backfill for existing owners, and
the pending specification conflicts (suspend reason `other`, login
audit).
