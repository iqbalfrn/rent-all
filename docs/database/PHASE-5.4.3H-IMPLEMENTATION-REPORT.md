# RENT-ALL — Phase 5.4.3H
# Domain Eloquent Model Foundation & User Identity Compatibility Remediation

**Implementation Date:** 2026-11-15
**Scope:** Application layer only (Eloquent models, factories, tests)
**Status:** COMPLETE — awaiting project-owner review
**Primary Authorities:**
- `docs/database/RENT-ALL-DATABASE-SPECIFICATION.md`
- `docs/database/PHASE-5.4.3G-POST-MIGRATION-INTEGRITY-AUDIT.md`
- `AGENTS.md`

---

## 1. Objective

Remediate the application-layer findings of Phase 5.4.3G (Decision B:
VERIFIED WITH FINDINGS) by implementing the domain Eloquent model
foundation on top of the already-migrated, verified database schema:

1. Create six domain Eloquent models: `Category`, `Region`, `Listing`,
   `ListingImage`, `RentalRecord`, `AuditLog`.
2. Complete `app/Models/User.php` (fillables, `deactivated_at` cast,
   relationships, role/status helpers).
3. Align `database/factories/UserFactory.php` with the approved user
   identity policy while preserving legacy `name` compatibility.

No authentication, registration, controller, service, or frontend
feature work was performed. No schema changes were made.

---

## 2. Pre-Implementation Inspection

Before implementation, the following were inspected and used as the
ground truth (no live database queries were executed):

- All 11 migration files under `database/migrations/`, including the
  eight Phase 5.4.3F domain migrations (users expansion/hardening,
  categories, regions, listings, listing_images, rental_records,
  audit_logs).
- The approved database specification (data dictionary, relationship
  matrix, CHECK constraints, historical-data policy).
- The Phase 5.4.3G audit (relationship requirements table, user
  identity compatibility findings, remediation priorities).
- `phpunit.xml` — confirms the test suite runs on
  `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`. PHPUnit therefore
  never touches the live MySQL `rent_all` database.
- `bootstrap/cache/` — no cached configuration present that could
  override the testing environment.

---

## 3. Implemented Models

All models use the Laravel 13 `#[Fillable]` attribute convention
already established by the project's `User` model, `HasFactory`, and
explicit foreign keys on every relationship. Fillable lists match the
physical columns exactly; auto-managed columns (`id`, timestamps) are
excluded.

### 3.1 `app/Models/Category.php` (new)

- Fillable: `parent_id`, `name`, `slug`, `description`, `icon`, `status`.
- Relationships:
  - `parent(): BelongsTo` — self-FK `parent_id` (nullable root).
  - `children(): HasMany` — self-FK `parent_id`.
  - `listings(): HasMany` — FK `category_id`.

### 3.2 `app/Models/Region.php` (new)

- Fillable: `parent_id`, `name`, `slug`, `status`.
- Relationships:
  - `parent(): BelongsTo` — self-FK `parent_id`.
  - `children(): HasMany` — self-FK `parent_id`.
  - `listings(): HasMany` — FK `region_id`.

### 3.3 `app/Models/Listing.php` (new)

- Fillable: `owner_id`, `category_id`, `region_id`, `equipment_name`,
  `description`, `condition`, `rental_price`, `rental_price_unit`,
  `rental_terms`, `area_detail`, `status`, `suspended_from_status`,
  `suspend_reason_category`, `suspend_reason_details`.
- Casts: `rental_price => decimal:2` (advertised offer price only, per
  the approved price decision).
- Relationships:
  - `owner(): BelongsTo` — FK `owner_id` → `users`.
  - `category(): BelongsTo` — FK `category_id`.
  - `region(): BelongsTo` — FK `region_id`.
  - `images(): HasMany` — FK `listing_id`, ordered by `sort_order`
    (primary image = `sort_order 1` first).
  - `rentalRecords(): HasMany` — FK `listing_id`.

### 3.4 `app/Models/ListingImage.php` (new)

- Fillable: `listing_id`, `image_path`, `mime_type`, `file_size`,
  `sort_order`.
- Casts: `file_size => integer`, `sort_order => integer`.
- Relationships: `listing(): BelongsTo` — FK `listing_id`
  (DB-level CASCADE on listing deletion).

### 3.5 `app/Models/RentalRecord.php` (new)

- Fillable: `owner_id`, `listing_id`, `equipment_name_snapshot`,
  `renter_name`, `renter_whatsapp`, `start_date`, `end_date`, `status`,
  `notes`.
- Casts: `start_date => date`, `end_date => date`.
- Relationships:
  - `owner(): BelongsTo` — FK `owner_id` (required).
  - `listing(): BelongsTo` — FK `listing_id` (nullable; DB-level
    SET NULL preserves history when a listing is deleted).
- **Price prohibition honored:** no `rental_price`, `price`, `amount`,
  `total`, or any transaction-amount attribute exists in fillable,
  casts, or the factory. Guarded by dedicated test assertions.

### 3.6 `app/Models/AuditLog.php` (new)

- Fillable: `actor_id`, `actor_username`, `actor_role`, `action`,
  `target_type`, `target_id`, `old_values`, `new_values`, `metadata`.
- Immutability: `public const UPDATED_AT = null;` — the table has no
  `updated_at` column by design.
- Casts: `old_values`, `new_values`, `metadata` => `array` (JSON
  columns); `created_at => datetime`.
- Relationships:
  - `actor(): BelongsTo` — FK `actor_id` (nullable; DB-level SET NULL,
    actor username/role snapshots remain).
  - `target(): MorphTo` — `target_type` + `target_id`, intentionally
    unconstrained so audit history survives target deletion.

### 3.7 Relationship Coverage vs. Phase 5.4.3G Audit §3

All 9 physical foreign keys plus the polymorphic audit target are now
mapped — every row of the audit's "MISSING MODEL / METHOD" table is
resolved:

| Foreign Key | Eloquent Implementation | Status |
|---|---|:---:|
| `categories.parent_id` | `Category::parent()` / `Category::children()` | DONE |
| `regions.parent_id` | `Region::parent()` / `Region::children()` | DONE |
| `listings.owner_id` | `Listing::owner()` / `User::listings()` | DONE |
| `listings.category_id` | `Listing::category()` / `Category::listings()` | DONE |
| `listings.region_id` | `Listing::region()` / `Region::listings()` | DONE |
| `listing_images.listing_id` | `ListingImage::listing()` / `Listing::images()` | DONE |
| `rental_records.owner_id` | `RentalRecord::owner()` / `User::rentalRecords()` | DONE |
| `rental_records.listing_id` | `RentalRecord::listing()` / `Listing::rentalRecords()` | DONE |
| `audit_logs.actor_id` | `AuditLog::actor()` / `User::auditLogs()` | DONE |
| `audit_logs.target_*` (polymorphic) | `AuditLog::target()` (`morphTo`) | DONE |

---

## 4. User Model Remediation (`app/Models/User.php`, modified)

- **Fillable** now includes the full approved set:
  `name` (legacy), `full_name`, `username`, `email`, `password`,
  `role`, `status`, `deactivation_reason`, `deactivated_at`.
- **Casts:** added `deactivated_at => datetime`; existing
  `email_verified_at => datetime` and `password => hashed` preserved.
- **Helpers:** `isAdmin()`, `isOwner()`, `isActive()` — strict
  comparisons against `admin` / `owner` / `active`.
- **Relationships:** `listings()` (`owner_id`), `rentalRecords()`
  (`owner_id`), `auditLogs()` (`actor_id`) — all `HasMany`.
- **Authentication compatibility preserved:** still extends
  `Illuminate\Foundation\Auth\User`, keeps `Notifiable`,
  `#[Hidden(['password', 'remember_token'])]`, email-based login
  untouched. Legacy `name` remains fillable for dual-write flows.
- **No production username generation:** the model contains no boot
  hooks, mutators, or observers that derive usernames from names or
  emails. Username assignment remains an explicit, user-chosen input
  for the future registration flow (Phase 6+).

## 5. UserFactory Remediation (`database/factories/UserFactory.php`, modified)

- `username`: `fake()->unique()->regexify('[a-z]{4,8}_[0-9]{3,4}')`
  — always matches the approved `[a-z0-9_]{4,20}` policy (generated
  length 8–13), lowercase, unique per faker instance.
- `full_name`: generated person name; legacy `name` receives the
  **identical value** (factory-level dual-write parity).
- Defaults: `role => 'owner'`, `status => 'active'`,
  `deactivation_reason => null`, `deactivated_at => null` — consistent
  with `chk_users_deactivation`.
- States: `admin()`, `owner()`, `inactive(?string $reason)` (sets both
  reason and timestamp, satisfying the CHECK constraint), and the
  pre-existing `unverified()`.
- Existing password hashing behavior (`Hash::make`, static memoized
  password) and `remember_token` generation preserved.

## 6. Domain Factories (new, test/development fixtures only)

| Factory | Defaults | States |
|---|---|---|
| `CategoryFactory` | unique name/slug, `description`, `icon => wrench`, `status => active`, root (`parent_id => null`) | `inactive()` |
| `RegionFactory` | unique city name/slug, `status => active`, root | `inactive()` |
| `ListingFactory` | FK factories for owner/category/region, `condition => good`, `status => published`, optional-price pair `rental_price` + `rental_price_unit => day` (both set, satisfying `chk_listings_price_unit`) | `unavailable()`, `archived()`, `suspended($fromStatus, $reasonCategory)` (sets all suspension metadata required by `chk_listings_suspended`) |
| `ListingImageFactory` | WebP path/MIME, realistic `file_size`, `sort_order => 1` | — |
| `RentalRecordFactory` | FK factories, snapshot name, renter name, optional WhatsApp, `start_date`/`end_date` with `end >= start` (satisfies `chk_rental_dates`), `status => planned`. **No price attributes.** | `ongoing()`, `completed()`, `cancelled()` |
| `AuditLogFactory` | actor FK factory, username/role snapshots, `action => listing.created`, polymorphic target, JSON `new_values`/`metadata`, `created_at` | — |

These factories create fixtures for tests/development only, per the
specification's seeder strategy. No production seeding was performed.

---

## 7. Tests

### 7.1 New Test File: `tests/Unit/DomainModelsTest.php`

11 test methods covering:

1. `test_user_model_foundation` — fillables, casts, role/status
   helpers, and all three `HasMany` relationships (type, foreign key,
   related model).
2. `test_category_model_foundation` — fillables + parent/children/
   listings relationships.
3. `test_region_model_foundation` — fillables + parent/children/
   listings relationships.
4. `test_listing_model_foundation` — all 14 fillables, `decimal:2`
   price cast, and all five relationships.
5. `test_listing_image_model_foundation` — fillables, integer casts,
   `listing()` relationship.
6. `test_rental_record_model_foundation` — fillables, date casts,
   relationships, and explicit **absence** of `rental_price`, `price`,
   `amount`, `total`, `price_snapshot`.
7. `test_audit_log_model_foundation` — fillables, JSON casts,
   `UPDATED_AT === null` immutability, `actor()` and `target()`
   (`morphTo` with `target_type`/`target_id`).
8. `test_user_factory_compliance` — username regex
   `/\A[a-z0-9_]{4,20}\z/`, lowercase, `name === full_name` parity,
   owner/active defaults, null deactivation fields, and all states.
9. `test_user_factory_generates_unique_usernames` — 50 consecutive
   generations, each regex-valid, all distinct.
10. `test_rental_record_factory_dates_are_ordered` — 25 consecutive
    generations, `end_date >= start_date` every time.
11. `test_domain_model_factories` — defaults and states for all six
    domain factories, including suspension metadata and the absence
    of price keys in rental record output.

All tests are database-free (model instantiation, relationship
introspection, and `factory()->raw()`), so they run identically on any
connection and perform **zero DDL/DML**.

### 7.2 Execution Results (actually executed)

**PHPUnit** — `php artisan test` (PHP 8.4.14, PHPUnit 12, sqlite
`:memory:` per `phpunit.xml`):

```text
PASS  Tests\Unit\DomainModelsTest        (11 tests)
PASS  Tests\Unit\ExampleTest             (1 test)
PASS  Tests\Feature\BladeComponentsTest  (9 tests)
PASS  Tests\Feature\ExampleTest          (1 test)
PASS  Tests\Feature\PublicLandingPageTest (1 test)
PASS  Tests\Feature\PublicLayoutTest     (1 test)

Tests:    24 passed (370 assertions)
Duration: 2.36s
```

Baseline before this phase: 13 tests / 103 assertions (per Phase
5.4.3G). Net addition: 11 tests / 267 assertions. **No regressions.**

**JavaScript** — `node --test tests/JavaScript/alpine-components.test.js`
(Node.js v24.13.0):

```text
tests 4 | pass 4 | fail 0
```

Note: passing the directory form `node --test tests/JavaScript/`
fails on this Windows/Node combination with `MODULE_NOT_FOUND`; the
explicit file path form above is the working invocation. This is a
runner-invocation quirk, not a test defect.

### 7.3 Git Hygiene (actually executed)

- `git diff --check` — **clean**, no whitespace or line-ending defects.
- `git status --short` — see §9.
- **No git commits were created.**

---

## 8. Safeguard Compliance

| Mandatory Safeguard | Compliance |
|---|---|
| Inspect actual migrations and DB specification first | DONE — all 11 migrations + specification + 5.4.3G audit read before implementation (§2) |
| Do not modify existing database migrations | HONORED — zero migration files touched |
| No DDL/DML against the live database | HONORED — no artisan migrate/db commands run; PHPUnit uses sqlite `:memory:`; new tests are database-free |
| Do not remove `users.name` | HONORED — column untouched; `name` remains fillable and factory-generated |
| Do not make `username` NOT NULL | HONORED — schema untouched; column remains nullable (transitional) |
| No automatic username generation from name/email in production flows | HONORED — generation exists only in `UserFactory` (test fixtures); model has no hooks/mutators |
| No rental price/transaction amount on RentalRecord | HONORED — absent from model, casts, factory; negative assertions in tests |
| Preserve authentication compatibility | HONORED — Authenticatable base, hidden attributes, hashed password cast, email login unchanged; all pre-existing feature tests pass |
| Do not modify `.env` or expose credentials | HONORED — `.env` untouched; no credentials read or written |
| Do not create Git commits | HONORED — working tree left uncommitted for review |
| Application-layer scope only | HONORED — no auth/registration/controllers/services/frontend changes |

---

## 9. File Inventory

### 9.1 Created in Phase 5.4.3H (application layer)

```text
app/Models/Category.php
app/Models/Region.php
app/Models/Listing.php
app/Models/ListingImage.php
app/Models/RentalRecord.php
app/Models/AuditLog.php
database/factories/CategoryFactory.php
database/factories/RegionFactory.php
database/factories/ListingFactory.php
database/factories/ListingImageFactory.php
database/factories/RentalRecordFactory.php
database/factories/AuditLogFactory.php
tests/Unit/DomainModelsTest.php
docs/database/PHASE-5.4.3H-IMPLEMENTATION-REPORT.md   (this report)
```

### 9.2 Modified in Phase 5.4.3H

```text
app/Models/User.php
database/factories/UserFactory.php
```

### 9.3 Pre-existing uncommitted changes (Phase 5.4.3F, NOT touched by 5.4.3H)

These were already present in the working tree before this phase, as
documented in the Phase 5.4.3G audit §8, and remain unmodified:

```text
 M .env.example
 M config/cache.php
 M config/database.php
 M config/filesystems.php
?? database/migrations/2026_11_14_000001_expand_users_table.php
?? database/migrations/2026_11_14_000002_harden_users_table.php
?? database/migrations/2026_11_14_000003_create_categories_table.php
?? database/migrations/2026_11_14_000004_create_regions_table.php
?? database/migrations/2026_11_14_000005_create_listings_table.php
?? database/migrations/2026_11_14_000006_create_listing_images_table.php
?? database/migrations/2026_11_14_000007_create_rental_records_table.php
?? database/migrations/2026_11_14_000008_create_audit_logs_table.php
?? docs/   (Phase 5.4.3D–G reports and database specification)
```

### 9.4 `git status --short` (post-implementation, verbatim)

```text
 M .env.example
 M app/Models/User.php
 M config/cache.php
 M config/database.php
 M config/filesystems.php
 M database/factories/UserFactory.php
?? app/Models/AuditLog.php
?? app/Models/Category.php
?? app/Models/Listing.php
?? app/Models/ListingImage.php
?? app/Models/Region.php
?? app/Models/RentalRecord.php
?? database/factories/AuditLogFactory.php
?? database/factories/CategoryFactory.php
?? database/factories/ListingFactory.php
?? database/factories/ListingImageFactory.php
?? database/factories/RegionFactory.php
?? database/factories/RentalRecordFactory.php
?? database/migrations/2026_11_14_000001_expand_users_table.php
?? database/migrations/2026_11_14_000002_harden_users_table.php
?? database/migrations/2026_11_14_000003_create_categories_table.php
?? database/migrations/2026_11_14_000004_create_regions_table.php
?? database/migrations/2026_11_14_000005_create_listings_table.php
?? database/migrations/2026_11_14_000006_create_listing_images_table.php
?? database/migrations/2026_11_14_000007_create_rental_records_table.php
?? database/migrations/2026_11_14_000008_create_audit_logs_table.php
?? docs/
?? tests/Unit/DomainModelsTest.php
```

---

## 10. Design Notes and Deferred Items

1. **Business rules remain in the service layer.** Hierarchy depth
   limits, deactivation cascades, publication image counts, status
   transitions, snapshot creation, and audit transactionality are
   application/service responsibilities per specification §5.3. The
   models intentionally contain no business logic beyond casts,
   relationships, and identity helpers.
2. **Dual-write (`name` + `full_name`)** is enforced at the factory
   level now; the registration/profile flows must implement it when
   Phase 6+ authentication work is authorized (5.4.3G §4.2).
3. **`rental_price_unit => 'day'` in ListingFactory** is a fixture
   convenience only. The approved list of allowed units remains a
   deferred decision (specification §11) and must be confirmed before
   validation rules are hard-coded in the listing phase.
4. **`AuditLog::target()` morphTo** expects `target_type` to hold the
   related model class name (as the factory demonstrates). A morph map
   may be introduced later if shorter aliases are desired; none was
   invented in this phase.
5. **No seeders were created or run.** `AdminSeeder`, `CategorySeeder`,
   and `RegionSeeder` belong to a later authorized phase.

## 11. Unresolved Issues

None. All tests pass; no specification conflicts were encountered.

## 12. Final Decision

**Phase 5.4.3H implementation is COMPLETE.** The application-layer
findings of Phase 5.4.3G (Priority 1: Model Layer Foundation; Priority
2: Factory Updates) are fully remediated and verified by executed
tests. Priority 3 (Authentication & Registration Pipeline) remains
out of scope pending explicit authorization.

> [!IMPORTANT]
> In compliance with project instructions: no live database
> modifications, no migration edits, no `.env` changes, and no git
> commits were made. Work stops here to await project-owner review.