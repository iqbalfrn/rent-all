# RENT-ALL — Phase 8
# Owner Listing CRUD — Implementation & Verification Report

**Implementation Date:** 2026-11-15
**Scope:** Owner listing CRUD only (no rental CRUD, no Admin features)
**Status:** COMPLETE — implemented and fully verified in the project's supported Windows/PHP environment; awaiting project-owner review
**Environment:** Windows, PHP 8.4.14 (`C:\PHP`, GD with WebP, `dom`/`mbstring`/`xmlwriter`/`pdo_sqlite` loaded), Node v24, PHPUnit 12, Vite 8.3.7, SQLite `:memory:` for tests

---

## 1. Important Disclosure — Reconciliation With the External Phase 8 Report

A Phase 8 completion report produced in a different execution environment
(Linux, against an uploaded repository snapshot) was provided for this
phase. That report stated the implementation was complete but that full
PHPUnit, Pint, and Vite verification could not run there (missing PHP
extensions `dom`/`mbstring`/`xmlwriter`, platform-mismatched Node/Rolldown
native bindings), and that the browser smoke test was not run.

**Inspection of this working copy (`C:\Projects\rent-all`) found that none
of the Phase 8 files described in that report were present:**

- `app/Policies/` did not exist (no `ListingPolicy`).
- `app/Http/Controllers/Owner/` contained only `DashboardController.php`
  (Phase 7); no `ListingController.php`.
- `app/Http/Requests/Owner/` did not exist.
- `app/Services/Owner/` contained only `OwnerDashboardService.php`
  (Phase 7); no `OwnerListingService.php`.
- `resources/views/owner/` contained only `dashboard.blade.php`; no
  `listings/` directory.
- `routes/owner.php` contained only the Phase 7 dashboard route.
- `tests/Concerns/` had no `CreatesOwnerListingSchema.php`;
  `tests/Feature/Owner/` had no `OwnerListingTest.php`.

The external changes were therefore never synced into this repository.
Because the external report fully specifies the intended files, behavior,
and tests, **Phase 8 was implemented in this working copy exactly to that
specification**, and the pending verification was then executed here in
full. This report supersedes the external report's "verification pending"
status. No code was copied from the external environment (it was
unavailable); the implementation is a faithful re-creation of the
documented design.

All limitations noted in the external report **do not apply to this
environment**: the required PHP extensions are loaded, GD can encode
WebP, and the Windows `node_modules` are platform-matched. Every check
that could not run there has now been executed successfully here.

## 2. Scope

Implemented:

- Owner listing CRUD routes under the existing `['auth', 'owner']` group:
  paginated index, detail, create, edit, update, availability toggle,
  archive, and delete.
- `ListingPolicy` (owner role + active status + `owner_id` ownership);
  cross-owner access → 403; archived/suspended read-only for edits;
  suspended cannot be deleted.
- `StoreListingRequest` / `UpdateListingRequest` Form Requests; owner
  identity always taken from the authenticated user (`$owner->listings()`);
  `owner_id`, role, and suspension metadata never accepted from the browser.
- `OwnerListingService` carrying all complex business logic: taxonomy
  re-validation, photo storage/count/order, status rules, transactional
  audit logging, and physical file cleanup.
- Taxonomy: forms load only active, assignable categories (leaf-only,
  active parent) and active regions (active parent); service re-validates
  against forged/stale submissions.
- Photos: max 5; JPG/JPEG/PNG/WebP; max 5MB each; add/remove/reorder;
  metadata = relative public-storage path, MIME, byte size, `sort_order`
  1–5; WebP via native GD only when available, else the validated original
  is kept; **no image dependency added**.
- Status: owner-settable statuses only `published`/`unavailable`;
  publishing requires 1–5 photos and active taxonomy; archived is
  irreversible (dedicated archive action); suspended read-only.
- Audit: create / meaningful-update / availability / archive / delete
  write `audit_logs` in the **same transaction**, with actor username/role
  snapshots and JSON old/new values (including photo paths/order).
- Deletion relies on `rental_records.listing_id ON DELETE SET NULL`
  (equipment-name snapshot preserved); image metadata cascades; physical
  files cleaned at application level.
- Blade views reusing existing UI components and the Owner layout;
  dashboard and Owner sidebar now link to **My Listings**.
- A test-only SQLite schema helper and 12 feature tests.

Explicitly excluded (unchanged):

- Rental-record CRUD, public catalog, Admin features, profile editing.
- Database migrations, schema, seeders, production data.
- New dependencies and Git commits.

## 3. Implementation Details

### 3.1 Authorization and routing

- `app/Policies/ListingPolicy.php` — auto-discovered against
  `App\Models\Listing`. Every ability requires `isOwner()` **and**
  `isActive()`; ownership abilities additionally require
  `listing->owner_id === user->id`.
  - `viewAny` / `create`: active owner.
  - `view`: owner of the listing.
  - `update`: owner **and** status not `archived`/`suspended`.
  - `updateAvailability` / `archive`: owner **and** status in
    `published`/`unavailable`.
  - `delete`: owner **and** status not `suspended`.
- `app/Http/Controllers/Owner/ListingController.php` — thin; each action
  calls `Gate::authorize(...)` (the base Controller is empty, so the Gate
  facade is used) then delegates to the service. The index is explicitly
  queried via `$request->user()->listings()` (never a global query).
- `routes/owner.php` — nine listing routes added inside the existing
  group: `listings.index`, `listings.create`, `listings.store`,
  `listings.show`, `listings.edit`, `listings.update`,
  `listings.availability` (PATCH), `listings.archive` (PATCH),
  `listings.destroy` (DELETE). `php artisan route:list --path=owner`
  shows 10 routes (dashboard + 9).

### 3.2 Form Requests

- `StoreListingRequest` — `authorize()` true (policy enforced in the
  controller). `prepareForValidation()` normalizes `rental_price`
  (empty → null) and `rental_price_unit` (trimmed; forced null when no
  price). Rules: `equipment_name` required ≤150; `description` required;
  `condition` in `good/minor_defect/major_defect`; `category_id` /
  `region_id` required integers existing in their tables; `rental_price`
  nullable numeric `decimal:0,2` ≥0; `rental_price_unit` nullable ≤20
  `required_with:rental_price`; `rental_terms` nullable; `area_detail`
  required ≤150; `status` in `published/unavailable`; `photos` array max 5
  and `requiredIf(status === published)`; `photos.*` image
  `mimes:jpg,jpeg,png,webp` max 5120 KB.
- `UpdateListingRequest` — **extends** `StoreListingRequest`, merging
  `photos` (array max 5, not required), `remove_photos` (array of
  integers), and `photo_positions` (array of integers 1–5).

### 3.3 Service (`OwnerListingService`)

- `create()` / `update()` re-validate taxonomy (`assertTaxonomyAvailable`)
  and photo counts (`assertPhotoCount`) **before** writing, so forged or
  stale submissions are rejected even if they bypass the form. Attributes
  are written through a strict whitelist (`attributes()`); `owner_id`,
  role, and suspension fields are never mass-assigned from input.
- Taxonomy availability: a category must be active, have an active parent
  (if any), and have **no children** (leaf-only); a region must be active
  with an active parent. `formOptions()` applies the same filters and
  labels options `Parent — Child`.
- Photos: `storePhoto()` reads the uploaded bytes and converts to WebP via
  native GD (`imagecreatefromstring` + `imagewebp`, quality 80) **only when
  both functions exist**; otherwise the validated original is stored with
  its real MIME/extension. Metadata records the relative path
  (`listings/<uuid>.webp`), MIME, byte size, and `sort_order`.
- Reorder: remaining images are sorted by the submitted
  `photo_positions[<id>]` (falling back to current `sort_order`). To avoid
  a mid-permutation collision on `UNIQUE(listing_id, sort_order)`, rows are
  deleted and reinserted in the desired order **only when the order
  actually changes**, preserving each image's path/MIME/size. New photos
  append after the reordered set.
- Transactions: create/update/availability/archive/delete each run inside
  `DB::transaction`, writing the audit record in the same transaction.
  Files written during a failed transaction are cleaned up before the
  exception is rethrown. Removed/deleted files are deleted after commit.
- Audit: `audit()` writes `actor_id`, `actor_username`
  (`(string) ($actor->username ?? '')`), `actor_role`, action,
  `target_type = Listing::class`, `target_id`, and JSON `old_values` /
  `new_values`. Update snapshots before/after and only logs when something
  changed (`changed()` extracts the differing keys, including the ordered
  photo path list). Action keys: `listing.created`, `listing.updated`,
  `listing.availability_updated`, `listing.archived`, `listing.deleted`.
- File cleanup: `deleteFiles()` attempts deletion up to 3 times per path,
  then logs a warning. No cleanup table or queue is introduced.
- Disk resolution: `Storage::disk(config('filesystems.listing_images_disk'))`
  (default `public`), so `Storage::fake('public')` works in tests.

### 3.4 Status rules

- Owner-settable statuses are only `published` and `unavailable`.
- Publishing (create, update, or availability toggle) requires at least
  one photo and active taxonomy; re-publishing an `unavailable` listing
  with no photos is rejected.
- `archive()` is a dedicated, irreversible action → `archived`. Archived
  listings cannot be edited or republished (policy + service).
- `suspended` listings are read-only for owners (no edit/availability/
  archive/delete); they remain viewable.

### 3.5 User interface

- `resources/views/owner/listings/index.blade.php` — paginated list
  (`x-ui.pagination`), primary-image thumbnails (lazy-loaded), status
  badges, advertised price, View/Edit actions (Edit only when the policy
  allows), and an empty state with a create action.
- `show.blade.php` — photo gallery, details (description, condition,
  category/region paths, area, price, terms), availability toggle form
  (PATCH), and **destructive** `x-ui.modal` confirmations for archive and
  delete. Read-only notices for suspended/archived; actions gated by
  `@can`/`@canany`.
- `create.blade.php` / `edit.blade.php` + shared `_form.blade.php` —
  multipart forms using `x-forms.input/select/textarea` (floating labels,
  `old()`, on-blur validity). Edit mode lists current photos with
  `photo_positions[<id>]` number inputs (reorder) and `remove_photos[]`
  checkboxes (remove), plus an add-more-photos input.
- `resources/views/layouts/owner/app.blade.php` — sidebar now renders
  Dashboard **and** My Listings with conditional active states
  (`request()->routeIs('owner.dashboard')` / `'owner.listings.*'`).
- `resources/views/owner/dashboard.blade.php` — recent-listings header
  links to "View all listings"; the empty state offers a create action.
- Reused components: `x-ui.card/badge/button/modal/empty-state/pagination/
  toast`, `x-forms.input/select/textarea/error`. Light mode only; orange
  brand palette; Inter typography; no new JavaScript or dependencies.

## 4. Files

### 4.1 Created

```text
app/Policies/ListingPolicy.php
app/Http/Controllers/Owner/ListingController.php
app/Http/Requests/Owner/StoreListingRequest.php
app/Http/Requests/Owner/UpdateListingRequest.php
app/Services/Owner/OwnerListingService.php
resources/views/owner/listings/index.blade.php
resources/views/owner/listings/show.blade.php
resources/views/owner/listings/create.blade.php
resources/views/owner/listings/edit.blade.php
resources/views/owner/listings/_form.blade.php
tests/Concerns/CreatesOwnerListingSchema.php
tests/Feature/Owner/OwnerListingTest.php
docs/owner/PHASE-8-OWNER-LISTING-CRUD-IMPLEMENTATION-REPORT.md   (this report)
```

### 4.2 Modified

```text
routes/owner.php                                   (nine listing routes)
resources/views/layouts/owner/app.blade.php        (My Listings link + conditional active states)
resources/views/owner/dashboard.blade.php          (View all listings + empty-state create action)
tests/Concerns/CreatesOwnerDashboardSchema.php     (rental_records.listing_id → constrained nullOnDelete)
```

No migration file was created, modified, or executed. No model, `.env`,
dependency manifest, or lockfile was modified.

## 5. Tests

### 5.1 Test-only schema helper

`tests/Concerns/CreatesOwnerListingSchema.php` composes
`CreatesOwnerDashboardSchema` (which composes `CreatesAuthSchema`) and adds
only `listing_images` (`listing_id` FK `cascadeOnDelete`,
`UNIQUE(listing_id, sort_order)`) and `audit_logs` (`actor_id` FK
`nullOnDelete`, JSON old/new/metadata, `created_at` only). Necessary
because the approved migrations contain MySQL-only `ALTER TABLE … ADD
CONSTRAINT` statements that cannot run on SQLite and must not be modified.
The MySQL `CHECK (sort_order BETWEEN 1 AND 5)` is enforced by the
application layer (validation + assignment), not mirrored in SQLite.

`CreatesOwnerDashboardSchema.php` was updated so
`rental_records.listing_id` is `->constrained('listings')->nullOnDelete()`,
matching the approved `ON DELETE SET NULL` behavior the deletion test
asserts. Each test boots a fresh `:memory:` database; **no DDL or DML ever
touches live MySQL**.

### 5.2 `OwnerListingTest` — twelve feature tests (as specified)

1. Create form lists only assignable active taxonomy (leaf category,
   active parent; excludes parent-with-children, inactive category,
   inactive-parent child, inactive region).
2. Owner creates a listing with a photo; asserts row, image metadata
   (WebP when GD supports it), stored file, and a `listing.created` audit
   with actor snapshots and photo snapshot.
3. Publishing without a photo is rejected (`photos` error, no row).
4. Other owners cannot view/update/delete (also availability/archive) →
   403; row unchanged.
5. Index is scoped to the authenticated owner (other owner's listing
   never appears).
6. Unavailable taxonomy is rejected on create (inactive category,
   parent-with-children, inactive region).
7. Archived listings cannot be edited or republished (edit/update/
   availability/archive → 403).
8. Suspended listings are read-only (show 200 + notice; edit/update/
   availability/archive/delete → 403).
9. Owner updates details and manages photo metadata (reorder two images,
   add a third, rename); asserts ordered paths, `listing.updated` audit
   old/new, and that a **no-op update writes no audit**.
10. Availability toggle and archive are validated and audited
    (unavailable→published→unavailable, archive; plus publishing a
    photoless listing rejected).
11. Deletion preserves rental history (`listing_id` set null, snapshot
    kept), cascades image metadata, deletes the physical file, and writes
    a `listing.deleted` audit.
12. More than five photos are rejected (`photos` error, no row).

## 6. Verification Results (all executed in this environment)

### 6.1 PHPUnit — `php artisan test`

```text
Tests:    91 passed (637 assertions)
Duration: ~6s
```

- Phase 7 baseline: 79 tests / 550 assertions.
- Added: 12 `OwnerListingTest` tests / 87 assertions.
- **Zero regressions**; run twice (before and after Pint formatting) with
  identical results. SQLite `:memory:` per `phpunit.xml`; never live MySQL.

### 6.2 JavaScript — `node --test tests/JavaScript/alpine-components.test.js`

```text
tests 4 | pass 4 | fail 0
```

### 6.3 Vite production build — `npm run build`

```text
vite v8.3.7 building client environment for production...
✓ 8 modules transformed.
public/build/assets/app-*.css   52.11 kB │ gzip:  9.71 kB
public/build/assets/app-*.js    56.27 kB │ gzip: 19.69 kB
✓ built in 153ms
```

Succeeded with the existing Windows `node_modules`; no dependency was
installed or changed. (`public/build` is gitignored.) The only notice is
the pre-existing optional `fontaine` fallback-optimization hint —
unrelated to this phase; no action taken.

### 6.4 Pint — `vendor/bin/pint --test` (9 Phase 8 PHP files)

First pass flagged 8 style issues (CRLF line endings / EOF newlines from
the Windows file-writing tooling, plus operator-spacing and empty-body
formatting). Fixed with `vendor/bin/pint` on the same 9 files; second
pass: **PASS, 9 files**. Full PHPUnit suite re-run afterwards: 91/91.

A whole-repository `pint --test` still reports **pre-existing** style debt
in files outside this phase's scope (Phase 5 migrations, earlier-phase
tests/routes/factories). Those files were intentionally **not** modified
(migrations must not be touched per the safeguards). All Phase 8 files are
Pint-clean.

### 6.5 Static checks

- `php -l` — no syntax errors in all new/changed PHP files.
- `php artisan route:list --path=owner` — 10 routes (dashboard + 9 listing
  routes), all under `['auth', 'owner']`.
- `php artisan view:cache` — all Blade templates compile (then cleared).

### 6.6 Browser smoke test (zero live-DB contact)

Ran against a **disposable SQLite database** (`storage/app/smoke.sqlite`,
seeded via `tinker` with the test schema helper: 1 owner, 2-level
taxonomy, 4 listings across all statuses with real GD-generated WebP
images, 1 rental record). Because `php artisan serve` workers on Windows
read `.env` and ignore shell environment overrides, the app was served
with PHP's built-in server through a temporary router that forces
`DB_CONNECTION=sqlite`, `DB_DATABASE=<smoke file>`, and
`SESSION_DRIVER=cookie` via `putenv` before Laravel boots — cookie
sessions avoid even session-table writes. Verified in the in-app browser:

- Login as the seeded owner → redirected to `/owner/dashboard`.
- **Index**: all 4 listings with correct status badges, WebP thumbnails
  loaded through the storage symlink, "My Listings" active in the
  sidebar, and exactly 2 Edit links (archived/suspended correctly
  read-only).
- **Show** (published drill): 2-image gallery, category path
  `Power Tools — Drills`, region path `Jakarta — South Jakarta`, price
  `Rp 150.000/day`, both destructive `alertdialog` modals, and the
  availability toggle.
- **Availability toggle**: published→unavailable (badge flips, success
  toast, toggle label becomes "Publish listing"), then re-published.
- **Create form**: leaf-only category options, active regions, multipart,
  correct photo `accept`; created a new listing end-to-end → redirected to
  its show page with a "Listing created." toast.
- **Edit form**: PUT method, prefilled name, `photo_positions[<id>]`
  inputs and `remove_photos[]` checkboxes; a name edit submitted → show
  page with a "Listing updated." toast.
- **Delete modal** (grinder): opened (overlay visible), submitted →
  redirected to index, listing removed, "Listing deleted. Existing rental
  history was preserved." toast; the physical image file was deleted by
  the service.
- **Archive modal** (drill): opened, submitted → Archived badge, read-only
  notice, and only the Delete action remains.
- **Dashboard**: rental history preserved (renter still shown after the
  drill was archived), "Dashboard" active, "View all listings" link.

Afterwards the server was stopped, the browser page closed, and all smoke
artifacts removed (`smoke.sqlite`, seed/router scripts, cookie jar, and
seeded images). **Live MySQL was never contacted** (no DDL, no DML, no
reads) during implementation or verification.

### 6.7 Git hygiene

- `git diff --check` — **clean**.
- `git status --short` — see §8.
- **No Git commits created.**

## 7. Deviations and Notes

1. **Re-implementation, not sync** — the external report's files were
   absent here (§1). This working copy now contains a faithful
   implementation of that specification, fully verified.
2. **`rental_price_unit` rule** — the literal `prohibited_without` rule
   does not exist in Laravel. The intent (no unit without a price) is
   enforced in `prepareForValidation()` by forcing the unit to null when
   no price is present, combined with `required_with:rental_price`.
3. **Photo reorder UI** — implemented as `photo_positions[<id>]` numeric
   inputs (1–5) plus `remove_photos[]` checkboxes on the edit form; the
   service sorts by submitted position and rebuilds rows only when the
   order changes to respect `UNIQUE(listing_id, sort_order)`.
4. **`UpdateListingRequest` inheritance** — extends `StoreListingRequest`
   and overrides the photo-related rules rather than duplicating them.
5. **Availability audit key** — `listing.availability_updated` (old/new
   status only).
6. **`actor_username` fallback** — `(string) ($actor->username ?? '')`
   satisfies the NOT NULL snapshot column even if a username is null.
7. **Dashboard schema helper FK** — `rental_records.listing_id` changed to
   `constrained('listings')->nullOnDelete()` so the deletion test exercises
   the approved `ON DELETE SET NULL` behavior on SQLite.
8. **`storage:link` created** — `public/storage` was missing; the standard
   `php artisan storage:link` was run so thumbnails resolve. It is
   gitignored and a normal dev artifact.
9. **Smoke-test serving technique** — a forced-env router (`putenv`) was
   required because `artisan serve` workers read `.env`; two orphaned
   `artisan serve` processes from earlier attempts were terminated to free
   port 8000. All such processes and temporary files were cleaned up.
10. **GD WebP** — available in this environment, so conversion was
    exercised; the code still degrades to the validated original when GD
    lacks WebP support (per the external report's design).
11. **Pint scope** — applied to the 9 Phase 8 PHP files only; pre-existing
    whole-repo style debt (including migrations) was left untouched.

## 8. Git Status (post-implementation, verbatim)

```text
 M .env.example
 M app/Models/User.php
 M bootstrap/app.php
 M config/cache.php
 M config/database.php
 M config/filesystems.php
 M database/factories/UserFactory.php
 M routes/auth.php
 M routes/owner.php
?? app/Http/Controllers/Auth/AuthenticatedSessionController.php
?? app/Http/Controllers/Auth/NewPasswordController.php
?? app/Http/Controllers/Auth/PasswordResetLinkController.php
?? app/Http/Controllers/Auth/RegisteredUserController.php
?? app/Http/Controllers/Owner/DashboardController.php
?? app/Http/Controllers/Owner/ListingController.php
?? app/Http/Middleware/
?? app/Http/Requests/Auth/LoginRequest.php
?? app/Http/Requests/Auth/RegisterRequest.php
?? app/Http/Requests/Auth/ResetPasswordRequest.php
?? app/Http/Requests/Owner/StoreListingRequest.php
?? app/Http/Requests/Owner/UpdateListingRequest.php
?? app/Models/AuditLog.php
?? app/Models/Category.php
?? app/Models/Listing.php
?? app/Models/ListingImage.php
?? app/Models/Region.php
?? app/Models/RentalRecord.php
?? app/Policies/
?? app/Services/Auth/RegistrationService.php
?? app/Services/Owner/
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
?? resources/views/auth/forgot-password.blade.php
?? resources/views/auth/login.blade.php
?? resources/views/auth/register.blade.php
?? resources/views/auth/reset-password.blade.php
?? resources/views/layouts/owner/
?? resources/views/owner/dashboard.blade.php
?? resources/views/owner/listings/
?? tests/Concerns/
?? tests/Feature/Auth/
?? tests/Feature/Owner/
?? tests/Unit/DomainModelsTest.php
```

Phase 8 additions relative to Phase 7: new `app/Policies/`,
`app/Http/Controllers/Owner/ListingController.php`,
`app/Http/Requests/Owner/`, `app/Services/Owner/OwnerListingService.php`,
`resources/views/owner/listings/`,
`tests/Concerns/CreatesOwnerListingSchema.php`, and
`tests/Feature/Owner/OwnerListingTest.php`; modified `routes/owner.php`,
the Owner layout, the dashboard view, and
`tests/Concerns/CreatesOwnerDashboardSchema.php`. All other entries are
preserved pre-existing uncommitted work from Phases 5.4.3F–7.

## 9. Safeguard Compliance

| Safeguard | Compliance |
|---|---|
| No migration creation/modification/execution | HONORED — zero migration files touched |
| No live MySQL read/write | HONORED — tests use SQLite `:memory:`; smoke used a disposable SQLite file + cookie sessions; live MySQL never contacted |
| No `.env` edits | HONORED — smoke overrides applied via a temporary `putenv` router, never `.env` |
| No dependency installs/changes | HONORED — existing vendor/ and node_modules used as-is; WebP via native GD only |
| No Git commits | HONORED |
| No unrelated frontend/domain functionality | HONORED — listing CRUD only |
| No rental prices on rental records | HONORED — deletion preserves snapshot/dates/status only |
| Owner identity/role/suspension never from browser | HONORED — service whitelist + `$owner->listings()`; policy server-side |
| Pre-existing uncommitted Phase 5–7 work preserved | HONORED — §8 |

## 10. Unresolved Issues

- **None blocking.** All 91 PHPUnit tests, 4 JavaScript tests, the Vite
  production build, Pint (Phase 8 files), and the browser smoke test pass.
- Carried forward for owner decision: required full name at registration
  vs AGENTS.md "optional" note (Phase 6 report §11.1); pre-existing
  whole-repository Pint style debt in Phase 5 migrations/earlier files
  (left untouched by design).

## 11. Final Decision

**Phase 8 is COMPLETE and fully verified in the project's supported
environment.** Owner listing CRUD — authorization, forms, taxonomy
availability, photo management, status rules, transactional audit logging,
history-preserving deletion, responsive UI, and tests — is implemented
exactly as specified by the external Phase 8 report, whose pending
verification has now been executed here with all checks passing.

> [!IMPORTANT]
> Work stops here for project-owner review. No rental CRUD, Admin
> features, or database work has been started. No Git commits were
> created.