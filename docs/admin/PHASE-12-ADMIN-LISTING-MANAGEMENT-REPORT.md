# RENT-ALL — Phase 12
## Admin Listing Management & Moderation — Implementation Report

**Date:** 2026-11-15
**Branch:** `main` (no commits created, per instructions)
**Environment:** Windows, PHP 8.4.14, Laravel 13.40.0, Node v24, PHPUnit 12, Pint (Laravel preset), Vite 8. Tests use SQLite `:memory:`. No production MySQL contact, no schema writes, no `.env` access.

**Status legend:** Implemented · Tested · Not tested · Blocked · Pending project-owner approval.

---

## 1. Implementation Summary

Phase 12 adds Admin Listing Management & Moderation to the existing modular monolith, reusing the Phase 10–11 Admin architecture (thin controllers, Form Requests, policies, service layer, `DB::transaction`, and the existing `AuditLog` infrastructure).

Delivered: a paginated all-owner listing index (search by equipment name and owner username/full name; filters by status, category, region; newest first), a full listing detail page, listing suspension with a centralized reason-category allowlist, restoration that reads the destination status **only** from the database, and permanent deletion that preserves rental history. All mutations are transactional and audited (`listing.suspended`, `listing.restored`, `listing.deleted`).

Key reuse decisions (no duplication, no risky refactoring):
- **Deletion delegates to `OwnerListingService::delete()`**, passing the authenticated admin as actor. This reuses the exact image-cleanup convention (files deleted **after** the transaction commits), the deletion snapshot audit (written **before** the row is deleted so `target_id` survives), and rental-record preservation. `actor_role` is `admin` because the admin user is the actor.
- **Effective listing status rules** remain governed by the existing schema and owner service; no second moderation implementation was introduced.
- A dedicated `ListingModerationPolicy` is registered through explicit `Gate::define` abilities (`listings.*`) so it **coexists** with the owner `ListingPolicy` resolved by model auto-discovery — owner authorization is untouched.

No public catalog, payment, reporting, owner editing, or admin editing of owner listing data was implemented. No new database entities, migrations, or dependencies.

---

## 2. Files Created

| File | Purpose |
|---|---|
| `config/listing_moderation.php` | Centralized reason-category allowlist (6), `reason_details_max` (1000), and `suspendable_statuses` (`published`, `unavailable`). |
| `app/Policies/ListingModerationPolicy.php` | Admin-only `viewAny`/`view`/`suspend`/`restore`/`delete`; suspend/restore also gate on listing status. |
| `app/Http/Requests/Admin/SuspendListingRequest.php` | Server-side validation: `reason_category` required + allowlist; `reason_details` nullable, max length; trims/normalizes details. |
| `app/Services/Admin/AdminListingService.php` | Index query, filter options, suspend, restore, delete (delegates to owner service), transactional audit. |
| `app/Http/Controllers/Admin/ListingController.php` | Thin controller: index/show/suspend/restore/destroy with `Gate::authorize`. |
| `resources/views/admin/listings/index.blade.php` | Filterable, paginated all-owner listing table with primary image and status badges. |
| `resources/views/admin/listings/show.blade.php` | Detail page: information, hierarchy, owner, gallery, suspension metadata, suspend/restore/delete modals. |
| `tests/Feature/Admin/AdminListingManagementTest.php` | 45 feature tests. |

**Total created: 8 files** (plus this report).

---

## 3. Files Modified

| File | Change |
|---|---|
| `app/Providers/AppServiceProvider.php` | Registered five `listings.*` Gate abilities bound to `ListingModerationPolicy` (additive; owner policy auto-discovery unchanged). |
| `routes/admin.php` | Added 5 listing routes inside the existing `['auth','admin']` group. |
| `resources/views/layouts/admin/app.blade.php` | Added one sidebar entry, "Listing Management" (Dashboard, User, Category, Region entries unchanged). |

**Total modified: 3 files.** No Phase 5–11 file was overwritten or removed; all pre-existing uncommitted work remains intact.

---

## 4. Features Implemented

**A. Admin Listing Index** — all owners' listings; 10/page; search by equipment name OR owner username/full name/name; filters by status (all four), category, region; sorted newest first (`created_at` desc, `id` desc); query parameters preserved across pagination (`withQueryString()`); eager loads `owner`, `category`, `region`, `images` and `withCount('rentalRecords')` to avoid N+1. Columns: primary image, equipment name, owner full name + @username, category, region, status badge, creation date, View action. All four statuses (`published`, `unavailable`, `archived`, `suspended`) are visible.

**B. Admin Listing Detail** — equipment name, description, condition, rental price + unit, rental terms, area detail, category hierarchy, region hierarchy, all images, owner information (full name, username, account status, member since — no password hash/remember token), current status, created/updated timestamps, rental-records count. For suspended listings: previous status, reason category (label), reason details, and a suspension notice.

**C. Suspension** — dedicated `AdminListingService::suspend()`; form collects `reason_category` (required, allowlist) and `reason_details` (optional, ≤1000). Stores current status in `suspended_from_status`, sets `status='suspended'`, sets reason fields, and audits `listing.suspended` in the same transaction.

**D. Restoration** — dedicated `AdminListingService::restore()`; destination status comes **only** from `suspended_from_status` (never the browser). Clears all three suspension fields and audits `listing.restored` in a transaction.

**E. Permanent Deletion** — `AdminListingService::delete()` delegates to `OwnerListingService::delete()`; deletes the listing and (via FK cascade) its image records, removes image files from public storage **after commit**, preserves rental records, and nulls `rental_records.listing_id` via the existing FK. Deletion audit holds the full listing snapshot and a surviving `target_id`.

**F. Audit Logging** — see §7. **G. Sidebar Navigation** — "Listing Management" added. **H. Feature Tests** — 45 tests, see §9.

---

## 5. Business Rules

1. Only `published` and `unavailable` listings may be suspended; `archived` and already-`suspended` listings are rejected.
2. `reason_category` must be one of the six configured identifiers; `reason_details` is optional and capped at 1000 characters (server-side).
3. Suspension stores the pre-suspension status in `suspended_from_status`; the MySQL `chk_listings_suspended` CHECK requires this field plus `suspend_reason_category` whenever `status='suspended'`, and requires all three suspension fields NULL otherwise. The service satisfies this invariant.
4. Restoration returns the listing to its stored previous status (`published`→`published`, `unavailable`→`unavailable`) and clears suspension metadata. A non-suspended listing, or a suspended listing whose stored previous status is invalid, cannot be restored.
5. Destination status is never accepted from the browser; forged `status`, `suspended_from_status`, and `owner_id` inputs are ignored.
6. Permanent deletion preserves rental records and their `equipment_name_snapshot`; `listing_id` becomes NULL through the existing `set null` FK. Image records cascade-delete; image files are removed after the DB transaction commits.
7. Invalid/no-op operations create no audit records.
8. Admin moderation never edits owner listing content (no admin update route exists).

---

## 6. Authorization

- All 5 routes are inside the existing `Route::middleware(['auth','admin'])` group; `EnsureAdmin` requires `isAdmin() && isActive()`.
- `ListingModerationPolicy` enforces admin-only access on every action via `Gate::authorize('listings.*')`. `suspend` additionally requires a suspendable status; `restore` requires `suspended`.
- Registered as explicit Gate abilities so the owner `ListingPolicy` (auto-discovered for `Listing`) is **not** overridden. Verified by `test_moderation_policy_coexists_with_owner_listing_policy`: owner can `view` own listing but cannot `listings.suspend`; admin can `listings.suspend` but cannot use the owner `view` ability.
- **Tested:** Guest → login redirect; active Owner → 403; inactive Admin → 403; active Admin → allowed. Unauthorized requests cannot mutate data (row counts/statuses unchanged, zero audit rows asserted).
- **HTTP smoke:** guest GET on new routes → `302` to `/login`; guest PATCH/DELETE → `419` (CSRF blocks unauthenticated mutation).

---

## 7. Audit Logging

Actions: `listing.suspended`, `listing.restored`, `listing.deleted`.

- Actor snapshot: `actor_id`, `actor_username`, `actor_role` = `admin` (the authenticated admin is the actor, including for deletion via the reused owner operation).
- `target_type` = `App\Models\Listing`, `target_id` = listing id. For deletion the audit is written **before** the row is deleted (inside the transaction), so `target_id` remains available afterward.
- `old_values`/`new_values` are accurate changed-only diffs for suspend/restore (status + suspension metadata); deletion records the full listing snapshot as `old_values` and `null` as `new_values`.
- All writes occur in the **same `DB::transaction`** as the mutation.
- No-op/invalid operations are rejected before any audit write (policy 403 or service `ValidationException`); verified zero audit rows.
- No secrets logged. Existing `AuditLog` conventions followed exactly.

---

## 8. Database Inspection

**Inspected (read-only):** `listings`, `listing_images`, `rental_records` migrations and the SQLite test schema trait.

- `listings`: `status` CHECK (`published`,`unavailable`,`archived`,`suspended`); `chk_listings_suspended` enforces the suspension-field invariant; nullable `suspended_from_status`, `suspend_reason_category`, `suspend_reason_details`.
- `listing_images.listing_id` → `ON DELETE CASCADE` (image rows removed with the listing).
- `rental_records.listing_id` → nullable, `ON DELETE SET NULL` (history preserved, link nulled). `equipment_name_snapshot` is independent of the listing row.
- SQLite test schema (`CreatesOwnerListingSchema`) mirrors these FKs; MySQL-only CHECK constraints are enforced by the application layer in tests (consistent with Phases 8–11).

**No schema defect found.** No migration created or altered; no `migrate:fresh`, `db:wipe`, table drop, data deletion, `.env` access, or new dependency. The existing schema is authoritative and was reused unchanged.

---

## 9. Test Results (exact counts)

| Run | Result |
|---|---|
| **Baseline before Phase 12** (`php artisan test`) | **235 passed (1369 assertions)** |
| **Full suite after Phase 12** (`php artisan test`) | **280 passed (1553 assertions)** |
| New Phase 12 tests (`AdminListingManagementTest`) | **45 passed (184 assertions)** |

Arithmetic check: 235 + 45 = 280 tests; 1369 + 184 = 1553 assertions. **All Phase 5–11 tests continue to pass; none were removed, weakened, skipped, or rewritten.**

**Coverage:** authorization (guest/owner/inactive-admin/active-admin); index (all-owner visibility, pagination, equipment-name search, owner username/full-name search, all four status filters, category filter, region filter, newest-first sort, query-param preservation, eager loading, invalid-filter handling, all-status display); detail (information, hierarchy, images, owner info without sensitive data, suspension metadata, rental count); suspension (published/unavailable, optional details, required/invalid reason category, max length, archived rejected, already-suspended rejected, forged status/owner ignored, audit values + actor snapshot, service-level guards); restoration (published/unavailable, metadata cleared, stored-status-not-browser, non-suspended rejected, invalid stored previous status rejected, audit values); deletion (listing removed, image records + files removed, rentals preserved + listing_id nulled, snapshot preserved, deletion audit snapshot + target_id, unauthorized deletion blocked); no-op audit protection; policy coexistence; category/region management still accessible.

---

## 10. Build / Static-Check Results

| Check | Command | Result |
|---|---|---|
| PHP syntax | `php -l` on 7 new/modified backend files | **PASS** |
| Style | `vendor/bin/pint --test` on 8 Phase 12 PHP files | **PASS** (after auto-fixing 6 new-file style issues) |
| JS tests | `node --test tests/JavaScript/alpine-components.test.js` | **PASS — 4/4** |
| Asset build | `npm run build` | **PASS** (app CSS 53.10 kB, JS 56.27 kB; built ~167 ms) |
| Routes | `php artisan route:list --path=admin` | **26 routes** (21 prior + 5 new) |
| Blade compilation | `php artisan view:cache` then `view:clear` | **PASS** |
| Whitespace | `git diff --check` | **clean** |

---

## 11. HTTP / Browser Smoke-Test Results

Live local server (`php artisan serve`, port 8112, read-only guest checks, no data mutated; server stopped afterward):

| Request | Result |
|---|---|
| `GET /admin/listings`, `GET /admin/listings/1` | 302 → `/login` |
| `PATCH /admin/listings/1/suspend`, `PATCH /admin/listings/1/restore` | 419 (CSRF) |
| `DELETE /admin/listings/1` | 419 (CSRF) |
| `GET /`, `GET /login` | 200 (public pages intact) |

Authenticated HTTP flows (index/detail/suspend/restore/delete, authorization, audit, image cleanup, rental preservation) are exercised through the full Laravel HTTP kernel by the 45 feature tests.

**Browser/visual verification was NOT performed** — no authenticated browser session was available. View correctness is covered by feature-test `assertSee`/`assertViewHas` and successful Blade compilation, but no pixel-level visual confirmation is claimed.

---

## 12. Known Limitations

- **Not tested:** browser/visual verification (see §11).
- **Not tested:** storage-deletion failure path in isolation. Deletion reuses `OwnerListingService::deleteFiles()`, which retries 3× and writes a `Log::warning` on persistent failure (not silent). The DB deletion still commits; a file-cleanup failure is logged rather than throwing. This matches the existing owner convention; a forced storage-failure scenario was not simulated.
- **Not tested:** concurrent moderation races under real MySQL load. Status guards are enforced in the policy and service; the suspension CHECK is enforced by MySQL. A live multi-process race was not simulated.
- Index category/region filters are exact-match on the listing's `category_id`/`region_id` (not hierarchical descendant expansion), per the task's "filter by category/region" wording.
- The curated reason-category set (6) is the initial approved set; extend `config/listing_moderation.php` if new categories are approved.

---

## 13. Git Status

- Branch `main`; **no commits created**, no working-tree reset (per instructions).
- The working tree already contained substantial uncommitted Phase 5–11 work before this task; **all of it was preserved**.
- Phase 12 added 8 files (§2) and modified 3 (§3). `git status` lists `app/Providers/AppServiceProvider.php` and `routes/admin.php` as modified tracked files; the new files and the admin layout (untracked since Phase 10) appear as untracked. Because nothing was committed at baseline, git cannot separate Phase 12 files from earlier untracked files by status alone — the authoritative Phase 12 list is §2 and §3.
- `git diff --check`: clean.

---

## 14. Phase 5–11 Preservation Confirmation

- All 235 baseline tests pass unchanged (now part of the 280-test suite).
- Owner listing authorization is unchanged: `ListingPolicy` remains the auto-discovered policy for `Listing`; the new moderation abilities are additive (`listings.*`). Policy coexistence is explicitly tested.
- `OwnerListingService` was **not modified** — Phase 12 reuses its `delete()` operation as-is.
- Category and Region management remain accessible (tested) and their 71 Phase 11 tests still pass.
- No authentication, public catalog, owner feature, payment, migration, seeder, `.env`, or dependency changes. No unrelated refactoring. The admin layout received only one additive nav link.

**Phase 12 is complete. Stopping here for project-owner review; Phase 13 was not started.**