# RENT-ALL — Phase 17: Final Integration, Security & Quality Assurance Report

- Date: 2026-11-16
- Repository: `C:\Projects\rent-all` (branch `main`, HEAD `505603f`)
- Scope: audit, regression, security, database integrity, performance,
  UI/UX, build/static checks, minimal bug fixing, deployment readiness,
  documentation, repository ZIP.
- Out of scope / not done: commits, Phase 18, real deployment,
  production `.env`, schema changes, destructive DB commands.

---

## A. Executive Summary

| Area | Result |
|---|---|
| Baseline regression (before any change) | **404 passed / 2492 assertions**, exit 0 |
| Final regression (after fixes) | **411 passed / 2518 assertions**, exit 0, 0 failures |
| Phase 16 reference | 401 / 2464 — the +3 tests were added to `PublicEquipmentCatalogTest.php` after the Phase 16 report (file mtime 21:29 vs report 21:11); no regression |
| Security audit | No critical issue found. 1 Medium bug fixed (HTTP 500 on array-shaped input). Hardening items listed in §J |
| Database integrity (live MySQL, read-only + rolled-back probe) | All FKs/CHECKs match the specification; 23/23 constraint & history-preservation probes PASS; row counts unchanged |
| Performance | No N+1: query counts constant across data volumes on 12 key pages |
| Build & static checks | `php -l` 132 files OK; `npm run build` OK; JS tests 4/4; `view:cache`/`view:clear` OK; `route:list` 60 routes, all owner/admin routes guarded; Pint: 20 pre-existing style issues, 0 in Phase 17 files |
| UI/UX | Public/guest pages verified in a real browser engine (status, structure, console, Alpine). **Visual/screenshot and authenticated flows: NOT TESTED** (in-app browser had no visible viewport; no credentials used) |
| Bugs fixed | 1 (BUG-17-01), with 7 new regression tests |
| Destructive operations | None. No migration, no schema change, no reset, no commit |
| Pending project-owner decisions | 2 specification conflicts + carried-over items (§J) |

**Recommendation:** the codebase is **ready to proceed to Phase 18
(deployment preparation) once the project owner has decided the
"Pending approval" items in §J**. It is **not yet ready for a production
go-live** until the production environment settings in the deployment
guide are applied (APP_DEBUG=false, secure cookies, real mail transport,
class-scoped seeding).

---

## B. Repository Inspection

- Stack confirmed: Laravel 13.40.0, PHP 8.4.14, Composer 2.11.1,
  MySQL 8.4.13 (local DB `rent_all`), Node 24.13.0 / npm 11.6.2,
  Vite 8, Tailwind 4, Alpine 3.17.5, PHPUnit 12, Laravel Pint.
- Local environment: `APP_ENV=local`, debug enabled, session `database`,
  cache `file`, queue `database`. `.env` values were not read or printed;
  only key presence was compared with `.env.example`.
- Architecture: modular monolith — thin controllers, Form Requests,
  service classes (`app/Services/{Admin,Owner,Auth}`, `PublicCatalogService`,
  `WhatsAppNormalizer`), auto-discovered Policies plus explicit Gates in
  `AppServiceProvider`, middleware aliases `owner` / `admin`.
- Routes: `routes/web.php`, `auth.php`, `owner.php`, `admin.php`
  (registered in `bootstrap/app.php`), health route `/up`.
- Migrations: 12, all `Ran` locally (batches 1–10). No pending migration.
- Git state at start: 18 modified tracked files and a large set of
  untracked Phase 6–16 files (controllers, services, policies, models,
  9 migrations, seeders, views, tests, `docs/`). All were preserved.
- Test harness: SQLite `:memory:` with hand-built schemas in
  `tests/Concerns/*`. Consequence: MySQL CHECK constraints and most FKs
  are **not** exercised by the automated suite — covered in Phase 17 by
  a live, rolled-back MySQL probe (§E).

## C. Regression Testing

| Run | Command | Result |
|---|---|---|
| Baseline | `php artisan test` | 404 passed (2492 assertions), 19.17 s, exit 0 |
| After fix | `php artisan test` | 411 passed (2518 assertions), 17.97 s, exit 0 |
| Final | `php artisan test` | 411 passed (2518 assertions), 19.26 s, exit 0 |
| JS | `node --test tests/JavaScript/alpine-components.test.js` | 4 pass, 0 fail |

Delta: +7 tests / +26 assertions = `tests/Feature/MalformedArrayInputTest.php`.
No existing test or assertion was removed, skipped or weakened.

Integration coverage confirmed by reading tests and code: registration →
login → owner dashboard; listing create/update/photos/availability/
archive/delete; rental record lifecycle with name snapshot; admin
user/category/region/listing/rental management; public catalog visibility
boundary; WhatsApp contact; password reset with session revocation.

## D. Security Audit

Verified (code review + tests + probes):

| Control | Finding |
|---|---|
| Authentication | Session auth; email login with `status=active` condition; 5-attempt rate limit keyed by email + IP; session regenerated on login, invalidated on logout |
| Password reset | 60-minute tokens; identical response whether or not e-mail exists; on reset `remember_token` cleared and the user's `sessions` rows deleted |
| Deactivation | Clears `remember_token`, deletes sessions, audited; inactive users cannot log in or pass `owner`/`admin` middleware |
| Authorization | 28 admin routes behind `auth,admin`; 20 owner routes behind `auth,owner`; 0 unguarded owner/admin routes (checked via `route:list --json`). Ownership policies prevent IDOR; suspended listings read-only; admin rentals read-only |
| Mass assignment | Services build attribute arrays from validated data only; `owner_id`, `role`, `status` are server-controlled |
| XSS | No `{!! !!}`, no `x-html`/`innerHTML` in views; all output escaped |
| CSRF | Every POST/PATCH/PUT/DELETE form has `@csrf` |
| Uploads | `image`, `mimes:jpg,jpeg,png,webp`, max 5 MB, max 5 photos; stored with UUID names; re-encoded to WebP via GD |
| External links | `target="_blank"` links use `rel="noopener noreferrer"`; WhatsApp link built from the DB number with `rawurlencode` |
| Secrets | `.env` git-ignored; `GET /.env` → 404 in browser test; no debug-page markers on tested pages |
| Error handling | **BUG-17-01 fixed**: array-shaped input caused HTTP 500 on 12 endpoints (§I) |

Security findings still open: see §J (H-1 seeder test user, M-1 missing
route throttling, M-3 production `.env` hardening).

## E. Database Integrity

Read-only `information_schema` audit of the live local MySQL database:

- All tables InnoDB, `utf8mb4_unicode_ci`.
- FKs match the specification: `rental_records.listing_id` `SET NULL`,
  `listing_images.listing_id` `CASCADE`, `audit_logs.actor_id`
  `SET NULL`, all others `RESTRICT`.
- All 11 named CHECK constraints present and enforced.
- `rental_records` has no price/amount column.
- Data: categories 21 (5 root / 16 child), regions 39 (1 province /
  29 kabupaten / 9 kota), all active, no duplicate slugs, depth ≤ 2;
  users 2 (1 admin, 1 owner, both active); listings/images/rentals/
  audit logs 0.
- Data note: the single existing owner has no WhatsApp number
  (column nullable during transition — see §J P-5).

Write probe (single transaction with savepoints, **rolled back**; row
counts before/after identical):

| # | Probe | Result |
|---|---|---|
| 1–3 | `chk_listings_suspended` (suspended without previous status; metadata on non-suspended; `suspended_from_status='archived'`) | rejected (3819) ×3 |
| 4–6 | invalid listing status; negative price; price without unit | rejected (3819) ×3 |
| 7–8 | image `sort_order=6`; duplicate `(listing_id, sort_order)` | rejected (3819, 1062) |
| 9–10 | rental `end_date < start_date`; invalid rental status | rejected (3819) ×2 |
| 11–14 | delete used category; delete parent category; delete used region; delete owner with data | rejected (1451) ×4 |
| 15–16 | inactive user without reason; invalid role | rejected (3819) ×2 |
| 17 | valid suspended row | accepted |
| 18 | rental snapshot unchanged after listing rename | PASS |
| 19–22 | listing deletion via `OwnerListingService::delete`: rental survives, `listing_id` NULL, snapshot kept, images cascade-deleted | PASS ×4 |
| 23 | `listing.deleted` audit with old snapshot survives target deletion | PASS |
| — | row counts identical after rollback | PASS |

Not tested: running all migrations on a fresh empty MySQL database
(would require a separate database / connection change — needs approval).

## F. Performance

Query-count probe (temporary test, removed afterwards) comparing 3 vs 9
listings/rentals with images and child taxonomy:

| Page | Queries (small / large) |
|---|---|
| `/` | 6 / 6 |
| `/equipment` | 10 / 10 |
| `/equipment/{id}` | 8 / 8 |
| `/owner/dashboard` | 4 / 4 |
| `/owner/listings` | 3 / 3 |
| `/owner/rentals` | 2 / 2 |
| `/admin/dashboard` | 4 / 4 |
| `/admin/listings` | 8 / 8 |
| `/admin/rentals` | 5 / 5 |
| `/admin/users` | 2 / 2 |
| `/admin/categories` | 3 / 3 |
| `/admin/regions` | 3 / 3 |

All constant → no N+1. Pagination is used on all list pages (catalog 12
per page). Production assets: CSS 10.13 kB gzip, JS 19.69 kB gzip.
Open low-priority items: images not resized (L-4), owner listing index
loads all images per listing (L-5).

## G. UI/UX

Method: local `php artisan serve` + in-app browser (real Chromium engine)
using structural snapshots and in-page scripts.

| Check | Result |
|---|---|
| `/`, `/equipment`, filtered catalog, `/login`, `/register`, `/forgot-password`, `/reset-password/{token}` | 200, correct `<h1>`/title, CSRF token on forms, all inputs labelled, all images have `alt` |
| `/equipment/999999`, `/does-not-exist`, `/.env`, `/storage/` | 404 |
| `/owner/dashboard`, `/admin/dashboard` as guest | redirect |
| `/equipment?search[]=x&sort[]=x` (after fix) | 200 |
| Console errors on landing | none |
| Alpine | loaded (3.17.5); mobile navigation toggle flips `aria-expanded` false → true (scripted `click()`) |
| Built assets | `/build/assets/app-*.css/js` loaded; no `public/hot` |
| Light mode only | no `dark` class |
| Skip link, landmarks, `lang`, viewport meta | present |

**NOT TESTED:**
- Visual appearance, layout, spacing, colours, responsive breakpoints,
  toasts, modals — the browser reported no visible viewport
  (`NATIVE_BROWSER_VIEWPORT_UNAVAILABLE`); screenshots and pointer
  interaction were impossible. DOM/structure checks above are **not** a
  substitute for visual testing.
- Authenticated owner/admin UI in a browser — no existing credentials
  were used and no accounts were created.

## H. Build & Static Checks

| Command | Result |
|---|---|
| `php -l` over `app bootstrap config database routes tests` | 132 files, 0 errors |
| `vendor/bin/pint --test` | FAIL — 133 files, 20 style issues, **all pre-existing**; none in Phase 17-modified files (`pint --test` on the 14 touched PHP files: PASS). Not mass-formatted per instructions |
| `node --test tests/JavaScript/alpine-components.test.js` | 4 pass, 0 fail |
| `npm run build` | success (176 ms) |
| `php artisan view:cache` | success |
| `php artisan view:clear` | success |
| `php artisan route:list --except-vendor` | 60 routes (3 public, 8 guest, 1 auth, 20 owner, 28 admin) |
| `php artisan test` | 411 passed, 2518 assertions |
| `git diff --check` | clean (exit 0); 2 CRLF→LF warnings on pre-existing modified views (`components/public/navbar.blade.php`, `welcome.blade.php`) |
| Trailing-whitespace scan of Phase 17 untracked/edited files | clean |
| `git status --short` | see §L |

Pre-existing Pint issues (documented, not fixed): `Auth/NewPasswordController`,
`Auth/PasswordResetLinkController`, `Auth/RegisteredUserController`,
`Requests/Auth/LoginRequest`, `Requests/Auth/RegisterRequest`,
`Requests/Auth/ResetPasswordRequest`, `Services/Auth/RegistrationService`,
factories `Category/ListingImage/Region/RentalRecord`, migrations
`2026_11_14_000002/5/6/7` (must not be edited — already applied),
`routes/auth.php`, tests `Auth/PasswordResetTest`, `Auth/RegistrationTest`,
`BladeComponentsTest`, `Unit/DomainModelsTest`.

## I. Bugs Fixed

### BUG-17-01 — HTTP 500 on array-shaped request input (Medium)

**Description.** Sending a scalar parameter as an array (e.g.
`/equipment?search[]=x`, `/admin/users?role[]=x`, or a POST field
`slug[]=x`) produced an unhandled exception and HTTP 500 on 12 endpoints:

- GET: `/equipment` (`search`, `sort`), `/owner/rentals`, `/admin/listings`,
  `/admin/categories`, `/admin/regions`, `/admin/rentals`, `/admin/users`.
- POST/PATCH: `admin.categories.store/update`, `admin.regions.store/update`
  (`slug`), `owner.listings.store/update` (`rental_price_unit`).

With `APP_DEBUG=true` this also displays a stack trace.

**Root cause.**
1. `(string)` casts and `Request::string()` on array values trigger PHP's
   "Array to string conversion" warning, which Laravel converts to
   `ErrorException`. This happened in controllers and in
   `prepareForValidation()`, which runs before validation could reject the
   input.
2. Index views echoed `{{ request('search') }}` and compared
   `(string) request('owner'|'category'|'region')`, failing on arrays
   (`htmlspecialchars(): Argument #1 must be of type string`).

**Fix (minimal, no behaviour change for valid input).**
- `Controller::queryString()` returns the query value only when it is a
  string, otherwise the default. Controllers keep their previous trimming
  semantics (`Str::trim` where `->trim()` was used, PHP `trim` in the
  public catalog).
- Form requests normalise `slug` / `rental_price_unit` only when they are
  strings; arrays reach the existing `string` validation rule and return
  a normal validation error.
- Index views use a guarded `$search` local and strict comparison without
  the cast.

**Files changed.**
- `app/Http/Controllers/Controller.php`
- `app/Http/Controllers/PublicCatalogController.php`
- `app/Http/Controllers/Owner/RentalRecordController.php`
- `app/Http/Controllers/Admin/{ListingController,CategoryController,RegionController,RentalRecordController,UserController}.php`
- `app/Http/Requests/Admin/{StoreCategoryRequest,UpdateCategoryRequest,StoreRegionRequest,UpdateRegionRequest}.php`
- `app/Http/Requests/Owner/StoreListingRequest.php` (also covers `UpdateListingRequest`, which extends it)
- `resources/views/owner/rentals/index.blade.php`
- `resources/views/admin/{listings,categories,regions,rentals,users}/index.blade.php`

**Proof.** New `tests/Feature/MalformedArrayInputTest.php` (7 tests,
26 assertions):
- `test_public_catalog_ignores_array_search_and_sort_parameters`
- `test_owner_rental_index_ignores_array_filter_parameters`
- `test_admin_index_pages_ignore_array_filter_parameters`
- `test_array_filter_falls_back_to_unfiltered_results`
- `test_category_slug_array_is_rejected_by_validation`
- `test_region_slug_array_is_rejected_by_validation`
- `test_listing_price_unit_array_is_rejected_by_validation`

The tests failed before the view fix (3 failures) and pass after it; the
pre-fix 500s were reproduced with a temporary probe (removed). Full suite
remains green. Endpoints already safe and left unchanged: `/login`,
`/register`, `/forgot-password`, `/reset-password/{token}`,
`/owner/listings`.

## J. Remaining Issues

### Critical
None.

### High
- **H-1 `DatabaseSeeder` creates a known-credential account.**
  `php artisan db:seed` (without `--class`) creates `test@example.com`,
  role `owner`, status `active`, factory password `password`. On
  production this would be a publicly known login. Left untouched in
  Phase 16 by scope. *Mitigation now:* the deployment guide mandates
  class-scoped seeding only. *Proposed fix (pending approval):* wrap the
  test-user creation in `if (app()->environment(['local', 'testing']))`.
  Not a data-integrity issue.

### Medium
- **M-1 No route throttling on `POST /register` and `POST /forgot-password`.**
  Login has a 5-attempt limiter; the password broker throttles 60 s per
  e-mail only. *Proposal:* `throttle:6,1` (or a named limiter) on both
  routes. Pending approval (user-visible behaviour).
- **M-2 Automated tests do not exercise MySQL constraints.** The suite
  runs on SQLite with hand-built schemas. Phase 17 covered this with a
  rolled-back live probe (§E). *Proposal:* a separate MySQL test database
  in CI. Requires a new connection — pending approval.
- **M-3 `.env.example` is development-oriented.** `APP_DEBUG=true`,
  `APP_ENV=local`, `APP_NAME=Laravel`, `MAIL_MAILER=log`, no
  `SESSION_SECURE_COOKIE`. Covered by the deployment guide; production
  `.env` was not touched.

### Low
- **L-1** Audit key `listing.restored` vs spec example `listing.unsuspended`
  (spec says "example keys"; consistent internally).
- **L-2** Suspend reason category/details not copied to audit `metadata`
  (they are in `new_values`).
- **L-3** Catalog/admin `LIKE` search does not escape `%`/`_`
  (functional only; queries are parameterised, no injection).
- **L-4** Uploaded images are re-encoded to WebP but not resized
  (green-coding guideline "resize images appropriately").
- **L-5** Owner listing index eager-loads all images per listing (only
  the cover is shown); bounded by 5 photos × 10 per page.
- **L-6** A root category that already has listings can later receive
  children, leaving listings on a non-leaf category.
- **L-7** No admin audit-log viewer (AGENTS.md mentions a drawer UI);
  audit data is written correctly.
- **L-8** Landing hero image is hot-linked from `images.unsplash.com`
  (third-party request, availability/privacy). Approved in Phase 16
  design; consider self-hosting a WebP.
- **L-9** Local `storage/logs/laravel.log` contains historical errors from
  earlier phases (fixed CHECK syntax, missing sessions table, etc.).
  Development-only; excluded from the ZIP.

### Not tested
- Visual UI/UX at any breakpoint, toasts, modals, drawers (no browser
  viewport).
- Authenticated owner/admin flows in a browser (feature tests cover them
  at HTTP level).
- Fresh-install migration on an empty MySQL database.
- Real e-mail delivery of password-reset links.
- HTTPS / secure-cookie behaviour, production web-server configuration,
  real deployment.
- Backup/restore in Phase 17 (verified earlier in Phase 5.4.3E documents).

### Blocked
None.

### Pending approval (project-owner decision required — not implemented)
- **P-1 Spec rule 22 — "`other` suspend reason requires details."**
  The database specification (`listings.suspend_reason_details`
  column definition: "Optional except when category is `other`"; §10
  rule 22) conflicts with the
  Phase 12 implementation and the existing test
  `AdminListingManagementTest::test_suspension_reason_details_are_optional`,
  which suspends with `other` and no details. Enforcing the spec requires
  changing that test's expectation. Severity High if the spec is
  confirmed. Not changed.
- **P-2 Spec rule 21 / §3.7 — successful-login audit
  (`auth.login_success`).** Not implemented (deferred in Phase 6).
  Implementing it requires an audit write in the login flow and an
  `audit_logs` table in the auth test schema. Severity High if
  confirmed. Not changed.
- **P-3 Rental status transition matrix.** Currently any → any (Phase 9:
  no matrix approved).
- **P-4 Full name required at registration** vs AGENTS.md "Full name is
  optional" (flagged since Phase 6).
- **P-5 WhatsApp number** required by validation but nullable in the DB.
  One existing local owner has no number. Recommended path: owners
  backfill via profile, then an optional forward `NOT NULL` migration
  after approval.
- **P-6** H-1 seeder guard and M-1 throttling (see above).

## K. Deployment Readiness

Documentation: `docs/deployment/RENT-ALL-DEPLOYMENT-GUIDE.md` covers
server requirements, PHP extensions, MySQL version, Composer, npm build,
environment setup, migration procedure, seeder procedure, storage link,
cache optimisation, permissions, backup, deployment verification and
rollback.

| Gate | Status |
|---|---|
| Open critical security issue | None |
| Open high data-integrity issue | None |
| Regression suite | Green (411/411) |
| Build | Green |
| Data loss / destructive DB operation | None |
| Business rules changed without approval | None |
| ZIP verified | Yes — `C:\Projects\rent-all-phase-17-final-qa.zip` (outside the repo): ~438 KB, 275 files; built from `git ls-files --cached --others --exclude-standard`; `testzip()` clean; contains `.env.example`, tests (23 Feature + 3 Unit), 12 migrations, 3 seeders, docs incl. this report and the deployment guide; no `.env`, `.git`, `vendor`, `node_modules`, `public/build`, `public/storage`, logs, sessions, cache, dumps or credentials |
| Open High (non-integrity) | H-1 (procedurally mitigated); P-1/P-2 if confirmed |

**Recommendation:** Proceed to **Phase 18 (deployment preparation)
after** the project owner decides P-1 … P-6. Before production go-live:
apply the production `.env` settings, configure real mail, seed only by
class, create the admin account securely, and perform the visual/
authenticated browser tests marked NOT TESTED.

## L. Git Status

- No commit was made. Branch `main`, HEAD `505603f`.
- `git status --short` after Phase 17: 19 modified tracked files and
  90 untracked entries (109 lines). Previously uncommitted work was
  preserved.
- Phase 17 additions to tracked files: `app/Http/Controllers/Controller.php`
  (now modified; the other 18 modified files were already modified
  before Phase 17).
- Phase 17 edits to already-untracked files: the controllers, form
  requests and views listed in §I.
- New Phase 17 files: `tests/Feature/MalformedArrayInputTest.php`,
  `docs/qa/PHASE-17-FINAL-INTEGRATION-SECURITY-QA-REPORT.md`,
  `docs/deployment/RENT-ALL-DEPLOYMENT-GUIDE.md`.
- Temporary probes (`tests/Feature/Phase17Probe/*`, `/tmp/*.php`) were
  removed or live outside the repository.
- `public/build` was regenerated by `npm run build` (git-ignored).
  Compiled views were cleared by `view:clear` (runtime cache).
