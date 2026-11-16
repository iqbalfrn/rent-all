# RENT-ALL - Phase 5.4.3D
## Migration Specification Approval and Implementation Readiness

**Status:** Planning only; no migration or schema implementation is authorized by this report.  
**Authority:** `docs/database/RENT-ALL-DATABASE-SPECIFICATION.md`, subject to the latest owner-approved username decision recorded below.  
**Audit basis:** Phase 5.4.3B and 5.4.3C findings from the preceding conversation. No separate B/C audit report files were present under `docs/` when this report was prepared.

## 1. Approved Decisions Summary

- MySQL 8.4, InnoDB, `utf8mb4`, `utf8mb4_unicode_ci`; unsigned BIGINT primary/foreign keys; Laravel Eloquent and migrations.
- The nine core tables are `users`, `password_reset_tokens`, `categories`, `regions`, `listings`, `listing_images`, `rental_records`, `audit_logs`, and `sessions`. Laravel cache/queue tables are supporting tables outside this set.
- Preserve the applied Laravel starter migrations. Add schema changes with forward-only migrations; never recreate or reset the live database.
- Latest approved username decision: the user chooses the username; normalize uppercase ASCII input to lowercase; accept only `a-z`, `0-9`, and `_`; length 4-20; unique. Never generate a username from `full_name`.
- Public registration creates an `owner`; Admins are provisioned administratively. Account status defaults to `active`. Deactivation requires both reason and timestamp; reactivation clears them.
- Listing prices are advertised offer prices in `listings`. Rental transaction amounts, totals, and price snapshots are prohibited in `rental_records`.
- Listing deletion preserves rental history (`listing_id` becomes NULL), cascades listing-image metadata, and does not cascade audit history. Physical image files require separate cleanup.
- Categories and regions are deactivated, never permanently deleted through application workflows. Their hierarchy is limited to two levels and is validated in application/service logic.
- `rental_price_unit`, the complete suspend-reason list, public visibility/search/filter/sort semantics, and the production region seed hierarchy remain deferred by the database specification. Do not invent values for them.

## 2. Users Migration Specification

### 2.1 Final users columns

| Column | MySQL definition | Null/default | Key or rule |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED AUTO_INCREMENT` | NOT NULL | Primary key |
| `username` | `VARCHAR(20)` | NOT NULL; no default | UNIQUE; application length 4-20 and approved character rule |
| `email` | `VARCHAR(255)` | NOT NULL | UNIQUE; preserve existing values |
| `password` | `VARCHAR(255)` | NOT NULL | Preserve hashes; never backfill or log plaintext |
| `full_name` | `VARCHAR(100)` | NULL; no default | Copy legacy `name` without truncation |
| `role` | `VARCHAR(20)` | NOT NULL; default `owner` for public registration | `admin` or `owner`; Admin provisioning must set `admin` explicitly |
| `status` | `VARCHAR(20)` | NOT NULL; default `active` | `active` or `inactive` |
| `deactivation_reason` | `TEXT` | NULL; no default | Required when status is inactive |
| `deactivated_at` | `TIMESTAMP` | NULL; no default | Required when status is inactive |
| `email_verified_at` | `TIMESTAMP` | NULL | Preserve existing value |
| `remember_token` | `VARCHAR(100)` | NULL | Preserve existing value |
| `created_at` | `TIMESTAMP` | NULL | Laravel timestamp |
| `updated_at` | `TIMESTAMP` | NULL | Laravel timestamp |
| legacy `name` | Existing `VARCHAR(255)` | Existing NOT NULL | Retain temporarily for application compatibility; not part of final target schema |

The existing applied users migration creates `id`, `name`, `email`, `email_verified_at`, `password`, `remember_token`, and timestamps, and creates `password_reset_tokens` and `sessions`. **Do not edit that migration.**

### 2.2 Transitional and forward-only stages

1. **Preflight gate:** Recheck the live database and users row count at implementation time. The preceding 5.4.3C aggregate-only audit found zero users. If the count is no longer zero, use the data-preserving steps below; do not assume the prior count still applies.
2. **Expand:** In a new migration add `full_name VARCHAR(100) NULL`, `username VARCHAR(20) NULL`, `role VARCHAR(20) NULL`, and `status VARCHAR(20) NULL`; add `deactivation_reason TEXT NULL` and `deactivated_at TIMESTAMP NULL`. Keep `name`, `email`, and `password` intact. A UNIQUE index on nullable `username` may be added after checking existing usernames; multiple NULL transitional values are allowed by MySQL unique indexes.
3. **Backfill full name:** Copy `name` to `full_name` exactly. Before altering length or nullability, check for any name longer than 100 characters. **Abort and request a decision if one exists; never truncate.** Do not discard the legacy `name` value.
4. **Backfill username:** Do not derive it from `name`/`full_name`. Users must choose usernames through an approved registration or account-claim flow. If existing users are present without usernames, keep the transitional column nullable and pause hardening until every affected user has supplied a valid unique username. Do not substitute IDs, random values, slugs, or suffixes without separate approval.
5. **Map role/status:** Map role only from an authoritative account classification. Public registration is `owner`; Admin provisioning explicitly uses `admin`. Do not classify all historical rows as owners if their role is unknown. Use `active` only where the account is confirmed active; investigate any known inactive accounts and provide both deactivation fields.
6. **Validate before hardening:** Confirm no username is NULL/blank, every username matches the rule below, normalized usernames are unique under the configured collation, no full name exceeds 100 characters, role/status are in allowed values, and inactive/reason/timestamp fields satisfy the paired rule. Preserve email/password row counts and values.
7. **Harden:** In a later forward-only migration enforce username NOT NULL and UNIQUE, role/status NOT NULL/defaults, and the named CHECK constraints. The database unique index is authoritative under concurrent registration; application pre-validation alone is insufficient.
8. **Application compatibility:** Keep `name` while code still reads/writes it. Deploy code that writes/reads `full_name` and `username` before hardening; if a rolling deployment requires it, dual-write `name` and `full_name` temporarily. Ensure public registration normalizes/validates username and explicitly assigns role/status.
9. **Contract gate:** Remove legacy `name` only in a separate, later migration after repository-wide code usage is zero, all rows are verified in `full_name`, the compatibility release is complete, a backup is verified, and the owner explicitly approves the removal. The first users reconciliation migration must not drop `name`.

### 2.3 Username validation and concurrency

Normalize before validation and persistence:

```php
protected function prepareForValidation(): void
{
    $this->merge([
        'username' => strtolower((string) $this->input('username')),
    ]);
}
```

Validation rule (for creation; updates must ignore only the authenticated/current row):

```php
'username' => [
    'required',
    'string',
    'min:4',
    'max:20',
    'regex:/\A[a-z0-9_]{4,20}\z/',
    Rule::unique('users', 'username'),
],
```

The approved character set is ASCII, so lowercasing before regex validation is deterministic. The live collation is `utf8mb4_unicode_ci`; the UNIQUE index remains the final concurrency guard. If two requests pass the pre-check simultaneously, catch the duplicate-key violation and return a normal username validation conflict. Do not rely on a `SELECT exists` check alone. Do not add a username CHECK that changes the approved schema; the specified character/length policy is enforced in Laravel.

### 2.4 Users constraints

- UNIQUE `username`; UNIQUE `email`.
- `chk_users_role`: `role IN ('admin', 'owner')`.
- `chk_users_status`: `status IN ('active', 'inactive')`.
- `chk_users_deactivation`: active requires both deactivation fields NULL; inactive requires both NOT NULL.
- No username default. The account-registration flow owns username collection.

## 3. Domain Table Migration Specifications

All IDs/FKs below are `BIGINT UNSIGNED`; all foreign keys use `ON UPDATE RESTRICT`. Unless noted, `created_at` and `updated_at` are nullable TIMESTAMP columns without a specified database default. `AUTO_INCREMENT` applies to each integer primary key.

### 3.1 `categories`

| Column | Type | Null/default | Key/constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED AUTO_INCREMENT` | NOT NULL | PK |
| `parent_id` | `BIGINT UNSIGNED` | NULL; no default | Self-FK to `categories.id`, ON DELETE RESTRICT |
| `name` | `VARCHAR(100)` | NOT NULL | None |
| `slug` | `VARCHAR(120)` | NOT NULL | UNIQUE |
| `description` | `TEXT` | NOT NULL | None |
| `icon` | `VARCHAR(100)` | NOT NULL | Lucide icon name |
| `status` | `VARCHAR(20)` | NOT NULL; default `active` | `active` / `inactive` |
| `created_at` | `TIMESTAMP` | NULL | Laravel timestamp |
| `updated_at` | `TIMESTAMP` | NULL | Laravel timestamp |

No table-specific CHECK/index beyond the unique slug and FK index is specified. Maximum two levels, no cycles/self-parent, inactive-parent effective unavailability, and prohibition on permanent deletion are application/service rules; do not invent extra CHECK semantics.

### 3.2 `regions`

| Column | Type | Null/default | Key/constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED AUTO_INCREMENT` | NOT NULL | PK |
| `parent_id` | `BIGINT UNSIGNED` | NULL; no default | Self-FK to `regions.id`, ON DELETE RESTRICT |
| `name` | `VARCHAR(100)` | NOT NULL | None |
| `slug` | `VARCHAR(120)` | NOT NULL | UNIQUE globally |
| `status` | `VARCHAR(20)` | NOT NULL; default `active` | `active` / `inactive` |
| `created_at` | `TIMESTAMP` | NULL | Laravel timestamp |
| `updated_at` | `TIMESTAMP` | NULL | Laravel timestamp |

Region slugs are globally unique, regardless of `parent_id`; the nullable self-referencing parent relationship and two-level hierarchy are unchanged. Use a normal UNIQUE index on `slug`, matching the approved logical schema and Laravel migration convention. No special root-region index or NULL workaround is needed. Maximum two levels, no cycles/self-parent, effective parent deactivation, no permanent deletion, and restrictions on moving used parent/child rows remain application/service rules.

### 3.3 `listings`

| Column | Type | Null/default | Key/constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED AUTO_INCREMENT` | NOT NULL | PK |
| `owner_id` | `BIGINT UNSIGNED` | NOT NULL | FK `users.id`, ON DELETE RESTRICT |
| `category_id` | `BIGINT UNSIGNED` | NOT NULL | FK `categories.id`, ON DELETE RESTRICT |
| `region_id` | `BIGINT UNSIGNED` | NOT NULL | FK `regions.id`, ON DELETE RESTRICT |
| `equipment_name` | `VARCHAR(150)` | NOT NULL | None |
| `description` | `TEXT` | NOT NULL | None |
| `condition` | `VARCHAR(20)` | NOT NULL | CHECK allowed values below |
| `rental_price` | `DECIMAL(12,2)` | NULL; no default | Advertised offer price only |
| `rental_price_unit` | `VARCHAR(20)` | NULL; no default | Values deferred; paired with price by CHECK |
| `rental_terms` | `TEXT` | NULL; no default | None |
| `area_detail` | `VARCHAR(150)` | NOT NULL | None |
| `status` | `VARCHAR(20)` | NOT NULL; **no default** | No incomplete listing may default to published |
| `suspended_from_status` | `VARCHAR(20)` | NULL; no default | Restore state while suspended |
| `suspend_reason_category` | `VARCHAR(50)` | NULL; no default | Standard list deferred |
| `suspend_reason_details` | `TEXT` | NULL; no default | Required for `other` by application rule |
| `created_at` | `TIMESTAMP` | NULL | Laravel timestamp |
| `updated_at` | `TIMESTAMP` | NULL | Laravel timestamp |

FKs to owner/category/region are RESTRICT. There are no table-specific unique constraints specified. CHECKs: `chk_listings_status` (`published`, `unavailable`, `archived`, `suspended`); `chk_listings_condition` (`good`, `minor_defect`, `major_defect`); `chk_listings_price` (NULL or >= 0); `chk_listings_price_unit` (price and unit are both NULL or both NOT NULL); and `chk_listings_suspended` using the explicit NULL-safe expression below.

```sql
CHECK (
    (
        status = 'suspended'
        AND suspended_from_status IS NOT NULL
        AND suspended_from_status IN ('published', 'unavailable')
        AND suspend_reason_category IS NOT NULL
    )
    OR
    (
        status <> 'suspended'
        AND suspended_from_status IS NULL
        AND suspend_reason_category IS NULL
        AND suspend_reason_details IS NULL
    )
)
```

The explicit `IS NOT NULL` predicates are required because MySQL CHECK constraints use three-valued logic: a comparison such as `NULL IN (...)` evaluates to `UNKNOWN`, not `FALSE`. A CHECK rejects `FALSE` but permits `TRUE` or `UNKNOWN`; without these guards, a suspended row with a NULL previous status or NULL reason category could make the suspended branch `UNKNOWN` and pass the constraint. The explicit predicates make those invalid cases evaluate to `FALSE`.

Indexes: `(owner_id, created_at)`, `(status, created_at)`, `(category_id, status, created_at)`, `(region_id, status, created_at)`, `(owner_id, status)`. Avoid duplicate FK indexes if MySQL creates a usable left-prefix index.

### 3.4 `listing_images`

| Column | Type | Null/default | Key/constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED AUTO_INCREMENT` | NOT NULL | PK |
| `listing_id` | `BIGINT UNSIGNED` | NOT NULL | FK `listings.id`, ON DELETE CASCADE |
| `image_path` | `VARCHAR(255)` | NOT NULL | Public-storage relative path |
| `mime_type` | `VARCHAR(50)` | NOT NULL | Stored output MIME type |
| `file_size` | `BIGINT UNSIGNED` | NOT NULL | Bytes |
| `sort_order` | `TINYINT UNSIGNED` | NOT NULL | 1-5 |
| `created_at` | `TIMESTAMP` | NULL | Laravel timestamp |
| `updated_at` | `TIMESTAMP` | NULL | Laravel timestamp |

UNIQUE `(listing_id, sort_order)`; CHECK `chk_image_sort_order` (`sort_order BETWEEN 1 AND 5`). This unique index also begins with the FK column. Listing delete cascades metadata only; physical files require application cleanup/retry outside the FK.

### 3.5 `rental_records`

| Column | Type | Null/default | Key/constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED AUTO_INCREMENT` | NOT NULL | PK |
| `owner_id` | `BIGINT UNSIGNED` | NOT NULL | FK `users.id`, ON DELETE RESTRICT |
| `listing_id` | `BIGINT UNSIGNED` | NULL; no default | FK `listings.id`, ON DELETE SET NULL |
| `equipment_name_snapshot` | `VARCHAR(150)` | NOT NULL | Immutable historical name snapshot |
| `renter_name` | `VARCHAR(100)` | NOT NULL | None |
| `renter_whatsapp` | `VARCHAR(30)` | NULL; no default | None |
| `start_date` | `DATE` | NOT NULL | CHECK date order |
| `end_date` | `DATE` | NOT NULL | CHECK date order |
| `status` | `VARCHAR(20)` | NOT NULL; default `planned` | CHECK approved rental statuses |
| `notes` | `TEXT` | NULL; no default | None |
| `created_at` | `TIMESTAMP` | NULL | Laravel timestamp |
| `updated_at` | `TIMESTAMP` | NULL | Laravel timestamp |

No transaction amount, price snapshot, total, or rental price column is allowed. CHECK `chk_rental_status` (`planned`, `ongoing`, `completed`, `cancelled`) and `chk_rental_dates` (`end_date >= start_date`). Indexes `(owner_id, created_at)` and `(listing_id)`.

### 3.6 `audit_logs`

| Column | Type | Null/default | Key/constraint |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED AUTO_INCREMENT` | NOT NULL | PK |
| `actor_id` | `BIGINT UNSIGNED` | NULL; no default | FK `users.id`, ON DELETE SET NULL |
| `actor_username` | `VARCHAR(20)` | NOT NULL | Actor snapshot |
| `actor_role` | `VARCHAR(20)` | NOT NULL | Actor snapshot |
| `action` | `VARCHAR(100)` | NOT NULL | None |
| `target_type` | `VARCHAR(100)` | NULL; no default | Polymorphic history only |
| `target_id` | `BIGINT UNSIGNED` | NULL; no default | **No FK** |
| `old_values` | `JSON` | NULL; no default | Actual changes only |
| `new_values` | `JSON` | NULL; no default | Actual changes only |
| `metadata` | `JSON` | NULL; no default | Context, e.g. suspend reason |
| `created_at` | `TIMESTAMP` | NOT NULL; default `CURRENT_TIMESTAMP` | No `updated_at` |

Indexes `(created_at)`, `(actor_id, created_at)`, `(action, created_at)`. No target FK or CHECK/unique constraint is specified. Audit rows are append-only in application workflows; never log credentials.

## 4. Foreign Key and Delete Behavior Matrix

| Parent | Child column | Nullable | ON DELETE | ON UPDATE | Historical effect |
|---|---|---:|---|---|---|
| `users` | `listings.owner_id` | No | RESTRICT | RESTRICT | Owner is deactivated, not normally deleted |
| `users` | `rental_records.owner_id` | No | RESTRICT | RESTRICT | Preserve Owner's business history |
| `users` | `audit_logs.actor_id` | Yes | SET NULL | RESTRICT | Actor snapshots remain |
| `categories` | `categories.parent_id` | Yes | RESTRICT | RESTRICT | Parent with children cannot be deleted |
| `categories` | `listings.category_id` | No | RESTRICT | RESTRICT | Used categories remain; deactivate |
| `regions` | `regions.parent_id` | Yes | RESTRICT | RESTRICT | Parent with children cannot be deleted |
| `regions` | `listings.region_id` | No | RESTRICT | RESTRICT | Used regions remain; deactivate |
| `listings` | `listing_images.listing_id` | No | CASCADE | RESTRICT | Metadata cascades; physical files separately cleaned |
| `listings` | `rental_records.listing_id` | Yes | SET NULL | RESTRICT | Rental snapshot/history survives |

No FK: `sessions.user_id`; `audit_logs.target_type` plus `target_id`.

## 5. Unique and CHECK Constraints

### Unique

- `users.username`
- `users.email`
- `categories.slug`
- `regions.slug` (global UNIQUE)
- `listing_images(listing_id, sort_order)`

Email, category slug, and globally unique region slug normalization/case behavior must be consistent between application validation and `utf8mb4_unicode_ci` indexes. Username is normalized to lowercase ASCII before validation; the database unique index is the concurrent-write authority.

### Region slug uniqueness verification cases

| Case | Expected result |
|---|---|
| First region with a new slug | ACCEPT |
| Another region with a different slug under another parent | ACCEPT |
| Duplicate slug under the same parent | REJECT |
| Duplicate slug under a different parent | REJECT |
| Duplicate root-region slug | REJECT |
| Case-equivalent duplicate under `utf8mb4_unicode_ci` | REJECT |

### Named CHECK constraints

- `chk_users_role`: `role IN ('admin','owner')`.
- `chk_users_status`: `status IN ('active','inactive')`.
- `chk_users_deactivation`: active iff both deactivation fields are NULL; inactive iff both are NOT NULL.
- `chk_listings_status`: approved four listing statuses.
- `chk_listings_condition`: `good`, `minor_defect`, `major_defect`.
- `chk_listings_price`: NULL or nonnegative.
- `chk_listings_price_unit`: price and unit are both NULL or both NOT NULL.
- `chk_listings_suspended`: use the exact NULL-safe expression in Section 3.3; suspended rows require a non-NULL eligible prior status and non-NULL reason category, while non-suspended rows clear all suspension fields.
- `chk_image_sort_order`: 1 through 5.
- `chk_rental_status`: the four approved rental statuses.
- `chk_rental_dates`: `end_date >= start_date`.

### Constraint verification cases for `chk_listings_suspended`

| Listing state and metadata | Expected result |
|---|---|
| `status='suspended'`, previous status `published`, reason category present | Accepted |
| `status='suspended'`, previous status `unavailable`, reason category present | Accepted |
| `status='suspended'`, previous status NULL | Rejected |
| `status='suspended'`, reason category NULL | Rejected |
| Any non-suspended status retaining previous-status, reason-category, or reason-details metadata | Rejected |

Other rules (username regex, hierarchy depth/cycles, effective deactivation, image count/publication, reason details for `other`, state transitions, ownership authorization, snapshot creation, audit transactionality, file cleanup, session revocation) remain application/service responsibilities as stated by the specification. The business data mutation and its audit-log write must be in the same database transaction so both commit or roll back together. Physical image-file cleanup remains outside database CASCADE and must be handled separately with retryable cleanup.

## 6. Index Specification

| Table | Index |
|---|---|
| `users` | UNIQUE `(username)`; UNIQUE `(email)`; `(role, status)` |
| `listings` | `(owner_id, created_at)`; `(status, created_at)`; `(category_id, status, created_at)`; `(region_id, status, created_at)`; `(owner_id, status)` |
| `listing_images` | UNIQUE `(listing_id, sort_order)` |
| `rental_records` | `(owner_id, created_at)`; `(listing_id)` |
| `audit_logs` | `(created_at)`; `(actor_id, created_at)`; `(action, created_at)` |
| `sessions` | `(user_id)`; `(last_activity)` |

Inspect whether MySQL creates FK-supporting indexes automatically; do not duplicate an index whose left prefix already covers the lookup. Run `EXPLAIN` only after relevant application queries exist; it is not part of this planning phase.

## 7. Supporting Table Compatibility

Based on the Phase 5.4.3B read-only audit, the live database had nine tables and the three starter migrations were applied in batch 1. No database or migration command was run in Phase 5.4.3D.

| Table | Compatibility and action |
|---|---|
| `password_reset_tokens` | Existing email PK/token/created_at layout matches specification; preserve, do not recreate. Auth broker expiry is 60 minutes. |
| `sessions` | Existing database session columns and `user_id`/`last_activity` indexes match; intentionally no FK. Preserve. Session-revocation application flow remains required. |
| `cache`, `cache_locks` | Existing Laravel support tables, outside the nine core tables. Keep. The Phase 5.4.3B runtime report showed file cache; configuration fallback and `.env.example` still use database cache. |
| `jobs`, `job_batches`, `failed_jobs` | Existing Laravel queue support tables, outside core schema. Keep; no RENT-ALL changes specified. |

The previous audit found zero `users` rows at that time. The latest status must be rechecked immediately before any implementation; this report does not authorize or perform that check using database commands.

## 8. Configuration Reconciliation

No configuration is changed in this phase. At a later approved implementation/setup step:

- Set the project default database connection and `.env.example` to MySQL; preserve actual environment credentials locally and never document them. Confirm MySQL 8.4, InnoDB, `utf8mb4`, `utf8mb4_unicode_ci`.
- Set the cache default and `.env.example` to file cache; existing file cache store is already configured.
- Set the filesystem default and `.env.example` to the Laravel `public` disk for listing images, and require `storage:link` as an environment setup step where appropriate. The disk already exists; current config fallback is local.

Do not change the live `.env` as part of this specification or expose any secrets.

## 9. Migration Execution Order

Existing applied migrations remain untouched. Do not recreate `password_reset_tokens`, `sessions`, or support tables that already match.

| Order | New migration | Dependency | Rollback consideration |
|---:|---|---|---|
| 1 | Users expand: add transitional target fields, retain `name` | Existing applied `users` table | Before any application write, only newly added empty columns could be removed. Once new values are written or code depends on them, retain them and fix forward. |
| 2 | Users backfill and harden | Order 1; owner-role mapping and user-chosen usernames must be complete | Never reverse by clearing usernames/full names or changing account roles/status. If validation or a CHECK fails, stop and correct data with approval; keep the transitional columns. |
| 3 | `categories` | Final `users` migration is independent; no listing references yet | An empty, unused table could be removed only under an approved recovery plan. Once category rows are referenced, preserve them and repair forward; do not delete used categories. |
| 4 | `regions` | Independent of categories; must precede `listings` | Once regions are assigned to listings or form a hierarchy, do not drop/recreate them or move used nodes. Correct forward and deactivate rather than delete. |
| 5 | `listings` | `users`, `categories`, and `regions` | FK RESTRICT prevents deleting referenced owners/categories/regions. Once listings exist, retain them; do not roll back by dropping the table. Preserve advertised price fields. |
| 6 | `listing_images` | `listings` | CASCADE applies only when a listing is intentionally deleted. Dropping this table after image rows exist loses metadata and may orphan physical files; do not run a destructive down migration. |
| 7 | `rental_records` | `users` and `listings` | Historical records are durable business data. Never roll back by dropping/truncating the table; use forward corrections and preserve the name snapshot. |
| 8 | `audit_logs` | `users` | Audit history is append-only. Never roll back by dropping/truncating; correct forward and retain actor snapshots even when `actor_id` is NULL. |
| 9 | Legacy `users.name` removal, separate contract migration | All application code has cut over; values are copied/verified; rollback window expired; explicit approval | Data is not recoverable from the schema after dropping the column. Require a verified backup and a separate approval; do not combine with the initial users reconciliation. |

Do not recreate `password_reset_tokens`, `sessions`, or matching support tables. Immediately before implementation, perform a fresh read-only preflight of the active database/connection, migration status, live schema, and users data; the historical 5.4.3B/C audit counts are not a substitute for this preflight. Obtain owner approval and verify the backup before the first migration. Each migration must have explicit preconditions and post-verification. Before data exists, schema rollback may sometimes be safe; once application writes occur, do not roll back by dropping data-bearing tables/columns. Prefer corrective forward migrations. MySQL DDL may commit independently; do not assume a multi-step Laravel migration can be rolled back atomically.

## 10. Backup and Recovery Requirements

No backup or restore is performed here. Before implementation:

1. Obtain owner approval and take a protected MySQL backup of `rent_all` using a consistent InnoDB snapshot (for example `mysqldump --single-transaction`, including required routines/triggers/events). Do not put credentials in command history.
2. Store the dump with restrictive permissions/encryption; calculate a checksum and verify non-zero size/exit status.
3. Restore the dump to an isolated staging database and verify table counts/schema before testing migrations. Never use the live database as a restore test.
4. Record pre/post row counts for existing tables, especially `users`, `password_reset_tokens`, and `sessions`.
5. If a migration fails, stop rollout, preserve logs/backup, inspect actual DDL state, and request approval for recovery. Use a reviewed corrective forward migration where possible. Do not automatically drop/recreate, rollback data-bearing tables, or restore over production.

## 11. Remaining Conflicts or Decisions

- **Region slug uniqueness:** the final owner-locked decision is global UNIQUE on `regions.slug`, matching the authoritative database specification. The nullable `parent_id` self-FK and region hierarchy remain unchanged.
- **Username:** latest owner decision resolves the prior deferred allowed-character decision: user-chosen, lowercase normalization, `[a-z0-9_]`, 4-20, unique. This decision supersedes only that username deferral; do not generate from names.
- **Username onboarding for existing rows:** current prior audit count was zero. If any users exist at implementation time, they must choose usernames; hardening waits until complete. No auto-generation fallback is approved.
- **Name > 100 characters:** abort and request a decision; never truncate.
- **Role/status mapping:** if historical rows exist, classify roles/statuses from authoritative sources; do not infer Admin/Owner or inactive state.
- **Deferred schema/application values remain:** allowed `rental_price_unit` values, full suspend-reason categories, final catalog visibility/search/filter/sort rules, exact production region seed hierarchy, and any extra rental status.
- **Audit artifact availability:** B/C audit results are recorded in prior conversation, not separate files under `docs/`; this report summarizes them. The current `docs/` tree was already untracked before this report.

## 12. Final Implementation Readiness

The forward-only plan is documented and the username rule is explicit. The suspended-listing CHECK must use the NULL-safe expression above and pass all five verification cases. Region slug uniqueness now matches the authoritative specification as a normal global UNIQUE index; region parent relationships remain unchanged. **Implementation is not authorized by this report.** Proceed to Phase 5.4.3E only after the owner explicitly approves this plan, a verified backup/recovery procedure is ready, and a fresh preflight of the live database and users count is complete. If users have appeared since the prior zero-row audit, stop at the username/role/status backfill gate until those records can be mapped without generated usernames or data loss.

This file is planning documentation only. No migration, model, application configuration, database table, or record was changed.