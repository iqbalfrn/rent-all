# RENT-ALL --- Database Specification

**Status:** Approved design baseline for implementation\
**Phase:** Phase 1 (1A--1E), recovered and consolidated for Phase
5.4.3B\
**Database:** MySQL 8.4 / InnoDB\
**ORM and migrations:** Laravel Eloquent / Laravel Migrations

> This document is the source of truth for RENT-ALL database
> implementation. Codex must follow it when creating migrations, models,
> relationships, seeders, services, and database tests. Do not silently
> redesign the schema or run destructive database commands.

## 1. Purpose and implementation rules

This specification consolidates the approved Phase 1 decisions and the
ERD supplied by the project owner. It describes the nine core tables,
their columns, relationships, constraints, indexes, historical-data
behavior, migration order, seeders, and test requirements.

### 1.1 Database platform

  Setting                        Approved value
  ------------------------------ -----------------------
  Database engine                MySQL 8.4, InnoDB
  Minimum CHECK support          MySQL 8.0.16+
  Character set                  `utf8mb4`
  Collation                      `utf8mb4_unicode_ci`
  Primary and foreign key type   `BIGINT UNSIGNED`
  ORM                            Laravel Eloquent
  Image storage                  Laravel `public` disk
  Image output                   WebP recommended
  Session driver                 Database
  Cache driver                   File
  Audit old/new values           MySQL `JSON`

Use Laravel migrations as the schema source. Do not manually alter
production schema outside migrations.

### 1.2 Nine core tables

  -------------------------------------------------------------------------
  Table                     Purpose                 Classification
  ------------------------- ----------------------- -----------------------
  `users`                   Admin and Owner         Domain
                            identities,             
                            credentials, role and   
                            account status          

  `password_reset_tokens`   Password-reset tokens   Laravel authentication
                                                    support

  `sessions`                Database-backed         Laravel authentication
                            sessions                support

  `categories`              Two-level equipment     Domain
                            category hierarchy      

  `regions`                 Two-level               Domain
                            service-region          
                            hierarchy               

  `listings`                Equipment offered by    Domain
                            Owners                  

  `listing_images`          Listing image metadata  Domain
                            and ordering            

  `rental_records`          Owner-maintained rental Domain
                            history                 

  `audit_logs`              Admin and Owner         Domain
                            activity history        
  -------------------------------------------------------------------------

Laravel support tables such as `cache`, `cache_locks`, `jobs`,
`job_batches`, and `failed_jobs` are outside these nine core tables. Add
them only as required by the selected Laravel configuration.

## 2. Entity Relationship Diagram

``` mermaid
erDiagram
    USERS ||--o{ LISTINGS : owns
    USERS ||--o{ RENTAL_RECORDS : records
    USERS o|--o{ AUDIT_LOGS : performs
    CATEGORIES o|--o{ CATEGORIES : parent_of
    CATEGORIES ||--o{ LISTINGS : classifies
    REGIONS o|--o{ REGIONS : parent_of
    REGIONS ||--o{ LISTINGS : locates
    LISTINGS ||--o{ LISTING_IMAGES : contains
    LISTINGS o|--o{ RENTAL_RECORDS : referenced_by

    USERS {
        bigint id PK
        varchar username UK
        varchar email UK
        varchar password
        varchar full_name
        varchar role
        varchar status
        text deactivation_reason
        timestamp deactivated_at
        timestamp email_verified_at
        varchar remember_token
        timestamp created_at
        timestamp updated_at
    }
    CATEGORIES {
        bigint id PK
        bigint parent_id FK
        varchar name
        varchar slug UK
        text description
        varchar icon
        varchar status
        timestamp created_at
        timestamp updated_at
    }
    REGIONS {
        bigint id PK
        bigint parent_id FK
        varchar name
        varchar slug UK
        varchar status
        timestamp created_at
        timestamp updated_at
    }
    LISTINGS {
        bigint id PK
        bigint owner_id FK
        bigint category_id FK
        bigint region_id FK
        varchar equipment_name
        text description
        varchar condition
        decimal rental_price
        varchar rental_price_unit
        text rental_terms
        varchar area_detail
        varchar status
        varchar suspended_from_status
        varchar suspend_reason_category
        text suspend_reason_details
        timestamp created_at
        timestamp updated_at
    }
    LISTING_IMAGES {
        bigint id PK
        bigint listing_id FK
        varchar image_path
        varchar mime_type
        bigint file_size
        tinyint sort_order
        timestamp created_at
        timestamp updated_at
    }
    RENTAL_RECORDS {
        bigint id PK
        bigint owner_id FK
        bigint listing_id FK
        varchar equipment_name_snapshot
        varchar renter_name
        varchar renter_whatsapp
        date start_date
        date end_date
        varchar status
        text notes
        timestamp created_at
        timestamp updated_at
    }
    AUDIT_LOGS {
        bigint id PK
        bigint actor_id FK
        varchar actor_username
        varchar actor_role
        varchar action
        varchar target_type
        bigint target_id
        json old_values
        json new_values
        json metadata
        timestamp created_at
    }
    PASSWORD_RESET_TOKENS {
        varchar email PK
        varchar token
        timestamp created_at
    }
    SESSIONS {
        varchar id PK
        bigint user_id
        varchar ip_address
        text user_agent
        longtext payload
        int last_activity
    }
```

`o|` represents an optional relationship. `sessions.user_id` is indexed
but intentionally does not require a foreign key.
`audit_logs.target_type` + `target_id` is a polymorphic historical
reference, not a foreign key.

## 3. Data dictionary

Types below are MySQL logical types. `PK` = primary key, `FK` = foreign
key, `AI` = auto-increment, `UK` = unique. Unless otherwise stated, IDs
are unsigned.

### 3.1 `users`

  -------------------------------------------------------------------------------
  Column                  Type                              Null Constraint /
                                                                 meaning
  ----------------------- ---------------- --------------------- ----------------
  `id`                    BIGINT UNSIGNED                     No PK, AI

  `username`              VARCHAR(20)                         No UNIQUE;
                                                                 application
                                                                 validation 4--20
                                                                 characters

  `email`                 VARCHAR(255)                        No UNIQUE; login
                                                                 identifier

  `password`              VARCHAR(255)                        No Password hash
                                                                 only

  `full_name`             VARCHAR(100)                       Yes Optional

  `role`                  VARCHAR(20)                         No `admin` or
                                                                 `owner`; default
                                                                 `owner` for
                                                                 public
                                                                 registration

  `status`                VARCHAR(20)                         No `active` or
                                                                 `inactive`;
                                                                 default `active`

  `deactivation_reason`   TEXT                               Yes Required when
                                                                 inactive

  `deactivated_at`        TIMESTAMP                          Yes Required when
                                                                 inactive

  `email_verified_at`     TIMESTAMP                          Yes Nullable; email
                                                                 verification is
                                                                 not required for
                                                                 the current flow

  `remember_token`        VARCHAR(100)                       Yes Laravel

  `created_at`            TIMESTAMP                          Yes Laravel
                                                                 timestamp

  `updated_at`            TIMESTAMP                          Yes Laravel
                                                                 timestamp
  -------------------------------------------------------------------------------

Rules: - Public registration always creates an `owner`; Admin accounts
are provisioned administratively. - Login uses email, not username.
Username remains required and unique. - Inactive accounts cannot
authenticate. - Deactivation requires a reason and timestamp.
Reactivation clears both. - Password minimum length is eight characters;
validate at application layer.

### 3.2 `categories`

  ------------------------------------------------------------------------
  Column           Type                              Null Constraint /
                                                          meaning
  ---------------- ---------------- --------------------- ----------------
  `id`             BIGINT UNSIGNED                     No PK, AI

  `parent_id`      BIGINT UNSIGNED                    Yes Self-FK, NULL
                                                          for parent

  `name`           VARCHAR(100)                        No Required

  `slug`           VARCHAR(120)                        No UNIQUE globally

  `description`    TEXT                                No Required

  `icon`           VARCHAR(100)                        No Lucide icon name

  `status`         VARCHAR(20)                         No `active` /
                                                          `inactive`;
                                                          default `active`

  `created_at`     TIMESTAMP                          Yes 

  `updated_at`     TIMESTAMP                          Yes 
  ------------------------------------------------------------------------

Rules: - Exactly two levels maximum: root parent (`parent_id IS NULL`)
and child. - A child cannot itself be a parent; enforce in
application/service validation and tests. - Permanent deletion is never
allowed. Deactivate instead. - Inactive categories cannot be assigned to
new or edited listings. - Inactive parent makes all descendants
effectively unavailable, even if a child row remains individually
active. - A category already referenced by listings must not be deleted.

### 3.3 `regions`

  ------------------------------------------------------------------------
  Column           Type                              Null Constraint /
                                                          meaning
  ---------------- ---------------- --------------------- ----------------
  `id`             BIGINT UNSIGNED                     No PK, AI

  `parent_id`      BIGINT UNSIGNED                    Yes Self-FK, NULL
                                                          for parent

  `name`           VARCHAR(100)                        No Required

  `slug`           VARCHAR(120)                        No UNIQUE globally

  `status`         VARCHAR(20)                         No `active` /
                                                          `inactive`;
                                                          default `active`

  `created_at`     TIMESTAMP                          Yes 

  `updated_at`     TIMESTAMP                          Yes 
  ------------------------------------------------------------------------

Region slugs are globally unique across all regions, regardless of
`parent_id`.

Rules: - Maximum two levels. - Parent deactivation has cascade-effective
behavior: descendants become unavailable effectively; do not silently
rewrite child records unless the approved region-management behavior
explicitly requires it. - Permanent deletion is never allowed. - A
parent already used by listings cannot be moved. A used child cannot be
moved to another parent. - Inactive regions cannot be assigned to new or
edited listings.

### 3.4 `listings`

  ------------------------------------------------------------------------------------
  Column                      Type                              Null Constraint /
                                                                     meaning
  --------------------------- ---------------- --------------------- -----------------
  `id`                        BIGINT UNSIGNED                     No PK, AI

  `owner_id`                  BIGINT UNSIGNED                     No FK to `users.id`

  `category_id`               BIGINT UNSIGNED                     No FK to
                                                                     `categories.id`

  `region_id`                 BIGINT UNSIGNED                     No FK to
                                                                     `regions.id`

  `equipment_name`            VARCHAR(150)                        No Required

  `description`               TEXT                                No Required

  `condition`                 VARCHAR(20)                         No `good`,
                                                                     `minor_defect`,
                                                                     `major_defect`

  `rental_price`              DECIMAL(12,2)                      Yes Optional public
                                                                     offer price; must
                                                                     be \>= 0

  `rental_price_unit`         VARCHAR(20)                        Yes Required when
                                                                     price is
                                                                     supplied;
                                                                     otherwise NULL

  `rental_terms`              TEXT                               Yes Optional

  `area_detail`               VARCHAR(150)                        No Required

  `status`                    VARCHAR(20)                         No `published`,
                                                                     `unavailable`,
                                                                     `archived`,
                                                                     `suspended`

  `suspended_from_status`     VARCHAR(20)                        Yes `published` or
                                                                     `unavailable`
                                                                     while suspended

  `suspend_reason_category`   VARCHAR(50)                        Yes Standard
                                                                     category;
                                                                     required while
                                                                     suspended

  `suspend_reason_details`    TEXT                               Yes Optional except
                                                                     when category is
                                                                     `other`

  `created_at`                TIMESTAMP                          Yes 

  `updated_at`                TIMESTAMP                          Yes 
  ------------------------------------------------------------------------------------

Rules: - A listing becomes `published` only after the full publication
validation succeeds. Do not create incomplete public listings by relying
on a database default. - Minimum one and maximum five images are
required for publication. - Archived listings cannot be republished;
create a new listing instead. - Unsuspend restores
`suspended_from_status`. - A listing owned by an inactive Owner is
excluded from the public catalog. - Public offer price is permitted in
`listings`. This is distinct from a transaction amount.

**Approved price decision:** `rental_price` and `rental_price_unit`
remain in `listings` as the advertised offer to prospective renters.
`rental_records` must not store a rental transaction amount. Do not add
a price/total/amount column to `rental_records`.

**Status visibility note:** the approved baseline confirms inactive
Owners' listings must be hidden, suspended listings cannot be selected
for new rentals, and archived/unavailable listings may be used for
historical rental records. The final public-catalog visibility matrix is
to be explicitly confirmed in the catalog phase; do not infer extra
behavior beyond the approved rule that only eligible published listings
are public.

### 3.5 `listing_images`

  ------------------------------------------------------------------------
  Column           Type                              Null Constraint /
                                                          meaning
  ---------------- ---------------- --------------------- ----------------
  `id`             BIGINT UNSIGNED                     No PK, AI

  `listing_id`     BIGINT UNSIGNED                     No FK to
                                                          `listings.id`

  `image_path`     VARCHAR(255)                        No Laravel
                                                          public-storage
                                                          relative path

  `mime_type`      VARCHAR(50)                         No Stored output
                                                          MIME type

  `file_size`      BIGINT UNSIGNED                     No Bytes

  `sort_order`     TINYINT UNSIGNED                    No 1--5

  `created_at`     TIMESTAMP                          Yes 

  `updated_at`     TIMESTAMP                          Yes 
  ------------------------------------------------------------------------

Constraints and rules: - UNIQUE (`listing_id`, `sort_order`). -
`sort_order` must be between 1 and 5. - Maximum five images and at least
one image at publication time. - First image (`sort_order = 1`) is the
primary image. - Compress and convert uploads to WebP where supported. -
Deleting a listing cascades deletion of image metadata. Physical files
must be removed by an application-level cleanup process; record and
retry cleanup failures.

### 3.6 `rental_records`

  -----------------------------------------------------------------------------------
  Column                      Type                              Null Constraint /
                                                                     meaning
  --------------------------- ---------------- --------------------- ----------------
  `id`                        BIGINT UNSIGNED                     No PK, AI

  `owner_id`                  BIGINT UNSIGNED                     No FK to `users.id`

  `listing_id`                BIGINT UNSIGNED                    Yes Nullable FK to
                                                                     `listings.id`

  `equipment_name_snapshot`   VARCHAR(150)                        No Name copied when
                                                                     record is
                                                                     created

  `renter_name`               VARCHAR(100)                        No Required

  `renter_whatsapp`           VARCHAR(30)                        Yes Optional

  `start_date`                DATE                                No Required

  `end_date`                  DATE                                No Must be \>=
                                                                     `start_date`

  `status`                    VARCHAR(20)                         No `planned`,
                                                                     `ongoing`,
                                                                     `completed`,
                                                                     `cancelled`;
                                                                     default
                                                                     `planned`

  `notes`                     TEXT                               Yes Optional

  `created_at`                TIMESTAMP                          Yes 

  `updated_at`                TIMESTAMP                          Yes 
  -----------------------------------------------------------------------------------

Rules: - `equipment_name_snapshot` is copied from the listing name at
record creation and never changes when the listing name later changes. -
If a listing is permanently deleted, preserve the rental record and set
`listing_id` to NULL. - Owner ownership (`owner_id`) remains required
and the Owner's business records restrict account deletion. - Suspended
listings cannot be selected for new rental records. Unavailable and
archived listings may be selected for historical records, according to
the approved Owner rules. - Do not store rental transaction amounts,
price snapshots, or totals in this table.

### 3.7 `audit_logs`

  Column             Type                Null Constraint / meaning
  ------------------ ----------------- ------ -----------------------------------------
  `id`               BIGINT UNSIGNED       No PK, AI
  `actor_id`         BIGINT UNSIGNED      Yes Nullable FK to `users.id`
  `actor_username`   VARCHAR(20)           No Actor username snapshot
  `actor_role`       VARCHAR(20)           No Actor role snapshot
  `action`           VARCHAR(100)          No Action key
  `target_type`      VARCHAR(100)         Yes Target model/type
  `target_id`        BIGINT UNSIGNED      Yes Target identifier; no FK
  `old_values`       JSON                 Yes Previous values for actual data changes
  `new_values`       JSON                 Yes New values for actual data changes
  `metadata`         JSON                 Yes Context, e.g. suspend reason
  `created_at`       TIMESTAMP             No Default CURRENT_TIMESTAMP

Rules: - Scope: Admin and Owner activity. - Authentication logging:
successful login only. - Record before/after JSON only for actual
changes; do not create change snapshots for no-op updates. - Audit log
has no edit/delete feature in the application. - `target_type` +
`target_id` intentionally has no foreign key so audit history survives
target deletion. - Listing deletion must not delete audit history. -
Never log passwords, reset tokens, session secrets, or other
credentials. - Actor username and role are snapshots so historical
identity remains understandable if the account changes.

Example action keys (extend consistently): `auth.login_success`,
`user.deactivated`, `user.activated`, `listing.created`,
`listing.updated`, `listing.archived`, `listing.suspended`,
`listing.unsuspended`, `listing.deleted`, `category.created`,
`category.updated`, `category.activated`, `category.deactivated`,
`region.created`, `region.updated`, `region.activated`,
`region.deactivated`, `rental_record.created`, `rental_record.updated`,
`rental_record.deleted`.

### 3.8 `password_reset_tokens`

  Column         Type             Null Constraint / meaning
  -------------- -------------- ------ ----------------------
  `email`        VARCHAR(255)       No PK
  `token`        VARCHAR(255)       No Laravel hashed token
  `created_at`   TIMESTAMP         Yes 

Rules: - Token validity: 60 minutes. - Use Laravel's password broker
hashing behavior. - Token is single-use. - After successful password
reset, revoke all sessions for that user.

### 3.9 `sessions`

Use Laravel's database session structure.

  Column            Type                Null Constraint / meaning
  ----------------- ----------------- ------ -------------------------
  `id`              VARCHAR(255)          No PK
  `user_id`         BIGINT UNSIGNED      Yes Indexed; no FK required
  `ip_address`      VARCHAR(45)          Yes 
  `user_agent`      TEXT                 Yes 
  `payload`         LONGTEXT              No 
  `last_activity`   INT                   No Indexed

## 4. Relationships and referential integrity

All foreign keys use `BIGINT UNSIGNED`. All foreign keys use
`ON UPDATE RESTRICT`.

  ---------------------------------------------------------------------------------
  Parent         Child              FK              ON DELETE      Notes
  -------------- ------------------ --------------- -------------- ----------------
  `users`        `listings`         `owner_id`      RESTRICT       Owner with
                                                                   listings cannot
                                                                   be deleted;
                                                                   deactivate
                                                                   instead

  `users`        `rental_records`   `owner_id`      RESTRICT       Preserve Owner's
                                                                   business records

  `users`        `audit_logs`       `actor_id`      SET NULL       Actor snapshot
                                                                   remains

  `categories`   `categories`       `parent_id`     RESTRICT       Do not delete
                                                                   parent with
                                                                   children

  `categories`   `listings`         `category_id`   RESTRICT       Used category
                                                                   cannot be
                                                                   deleted

  `regions`      `regions`          `parent_id`     RESTRICT       Do not delete
                                                                   parent with
                                                                   children

  `regions`      `listings`         `region_id`     RESTRICT       Used region
                                                                   cannot be
                                                                   deleted

  `listings`     `listing_images`   `listing_id`    CASCADE        Metadata
                                                                   cascades;
                                                                   physical file
                                                                   cleanup is
                                                                   application
                                                                   responsibility

  `listings`     `rental_records`   `listing_id`    SET NULL       Rental history
                                                                   survives listing
                                                                   deletion
  ---------------------------------------------------------------------------------

No foreign key is created for: - `audit_logs.target_type` / `target_id`
(polymorphic historical target). - `sessions.user_id` (Laravel session
lifecycle).

## 5. Unique, CHECK, and application constraints

### 5.1 Unique constraints

-   `users.username`
-   `users.email`
-   `categories.slug`
-   `regions.slug` (global UNIQUE; independent of `parent_id`)
-   (`listing_images.listing_id`, `listing_images.sort_order`)

Email and slug normalization/case behavior must be consistent in
application validation and database collation.

### 5.2 CHECK constraints

Use named constraints where supported. The following are required
logical rules; express them in Laravel migrations using the
MySQL-compatible syntax for the deployed MySQL version.

``` sql
ALTER TABLE users
  ADD CONSTRAINT chk_users_role
  CHECK (role IN ('admin', 'owner'));

ALTER TABLE users
  ADD CONSTRAINT chk_users_status
  CHECK (status IN ('active', 'inactive'));

ALTER TABLE users
  ADD CONSTRAINT chk_users_deactivation
  CHECK (
    (status = 'active' AND deactivation_reason IS NULL AND deactivated_at IS NULL)
    OR
    (status = 'inactive' AND deactivation_reason IS NOT NULL AND deactivated_at IS NOT NULL)
  );

ALTER TABLE listings
  ADD CONSTRAINT chk_listings_status
  CHECK (status IN ('published', 'unavailable', 'archived', 'suspended'));

ALTER TABLE listings
  ADD CONSTRAINT chk_listings_condition
  CHECK (condition IN ('good', 'minor_defect', 'major_defect'));

ALTER TABLE listings
  ADD CONSTRAINT chk_listings_price
  CHECK (rental_price IS NULL OR rental_price >= 0);

ALTER TABLE listings
  ADD CONSTRAINT chk_listings_price_unit
  CHECK (
    (rental_price IS NULL AND rental_price_unit IS NULL)
    OR
    (rental_price IS NOT NULL AND rental_price_unit IS NOT NULL)
  );
```

The named `chk_listings_suspended` constraint on `listings` uses this exact expression:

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

MySQL CHECK constraints use three-valued logic: TRUE is accepted, FALSE is rejected, and UNKNOWN is accepted. A comparison involving NULL, such as `NULL IN ('published', 'unavailable')`, evaluates to UNKNOWN. Without the explicit `IS NOT NULL` predicates, an invalid suspended row can therefore pass the CHECK as UNKNOWN. The explicit predicates make missing suspension metadata evaluate to FALSE and be rejected.

Verification cases for `chk_listings_suspended`:

1. Suspended with previous status `published` and a reason category present: ACCEPT.
2. Suspended with previous status `unavailable` and a reason category present: ACCEPT.
3. Suspended with NULL previous status: REJECT.
4. Suspended with NULL reason category: REJECT.
5. Non-suspended with any suspension metadata remaining: REJECT.

```sql
ALTER TABLE listing_images
  ADD CONSTRAINT chk_image_sort_order
  CHECK (sort_order BETWEEN 1 AND 5);

ALTER TABLE rental_records
  ADD CONSTRAINT chk_rental_status
  CHECK (status IN ('planned', 'ongoing', 'completed', 'cancelled'));

ALTER TABLE rental_records
  ADD CONSTRAINT chk_rental_dates
  CHECK (end_date >= start_date);
```

### 5.3 Rules enforced in Laravel/application layer

The following cannot be safely guaranteed by the listed simple
constraints alone:

-   Username minimum length and password policy.
-   Category/region maximum hierarchy depth, no self-parent, and no
    cycles.
-   Parent deactivation effective behavior.
-   Prevent moving used region nodes.
-   Listing publication requires 1--5 images.
-   Total image count and unique order must be updated transactionally.
-   `suspend_reason_details` is required when reason category is
    `other`; other categories may have optional details.
-   `suspended_from_status` must be the actual previous restorable
    status.
-   Listing category and region must be active and effectively
    available.
-   Owner must own the listing/record being changed.
-   Listing state transitions and archived immutability.
-   Rental record snapshot creation.
-   Audit log creation in the same business transaction as the change.
-   Physical image deletion and retryable cleanup.
-   Session revocation after password reset or account deactivation.

Use Form Requests for input validation, Policies for authorization, and
Service Layer transactions for multi-step business operations. Never
rely on frontend validation alone.

## 6. Index specification

Create indexes based on query patterns. Avoid redundant indexes where a
left-prefix of an existing composite index already covers the lookup.

  -----------------------------------------------------------------------
  Table                   Index                   Purpose
  ----------------------- ----------------------- -----------------------
  `users`                 UNIQUE (`username`)     Username identity

  `users`                 UNIQUE (`email`)        Login

  `users`                 (`role`, `status`)      Admin User Management
                                                  filters

  `listings`              (`owner_id`,            Owner My Listings
                          `created_at`)           

  `listings`              (`status`,              Public latest listings
                          `created_at`)           / status

  `listings`              (`category_id`,         Category filter
                          `status`, `created_at`) 

  `listings`              (`region_id`, `status`, Region filter
                          `created_at`)           

  `listings`              (`owner_id`, `status`)  Owner dashboard

  `listing_images`        UNIQUE (`listing_id`,   Image order and lookup
                          `sort_order`)           

  `rental_records`        (`owner_id`,            Owner rental history
                          `created_at`)           

  `rental_records`        (`listing_id`)          Listing reference
                                                  history

  `audit_logs`            (`created_at`)          Latest audit activity

  `audit_logs`            (`actor_id`,            Actor filter
                          `created_at`)           

  `audit_logs`            (`action`,              Activity filter
                          `created_at`)           

  `sessions`              (`user_id`)             Session
                                                  lookup/revocation

  `sessions`              (`last_activity`)       Session cleanup
  -----------------------------------------------------------------------

Foreign-key indexes may be automatically created by MySQL; inspect
generated schema to avoid duplicate indexes. Verify real query plans
with `EXPLAIN` after catalog and dashboard queries are implemented.

## 7. Historical-data and deletion policy

1.  **Rental history:** store `equipment_name_snapshot` when a rental
    record is created. Never rewrite it when the listing name changes.
2.  **Listing hard delete:** allowed after the normal confirmation flow.
    Listing image metadata is cascaded; `rental_records.listing_id`
    becomes NULL; `equipment_name_snapshot` and all other rental details
    remain.
3.  **Audit history:** never cascade-delete audit logs when a user or
    target changes/deletes. `actor_id` may become NULL while actor
    snapshots remain. Target references are polymorphic and
    intentionally not constrained.
4.  **Owner accounts:** deactivate rather than delete through normal
    application UI. Inactive Owner listings are not public.
5.  **Categories:** never permanently delete; deactivate. Used category
    references remain valid.
6.  **Regions:** never permanently delete; deactivate. Preserve
    historical references.
7.  **Images:** store files on Laravel public storage, use WebP where
    supported, and implement reliable cleanup after listing/image
    deletion.

## 8. Migration execution order

Create migrations in dependency order:

1.  `users`
2.  `password_reset_tokens`
3.  `categories` (including self-reference)
4.  `regions` (including self-reference)
5.  `listings`
6.  `listing_images`
7.  `rental_records`
8.  `audit_logs`
9.  `sessions`

Laravel framework support tables (`cache`, `cache_locks`, `jobs`,
`job_batches`, `failed_jobs`) are separate and may be generated by
Laravel commands when configured.

**Existing project safety:** the project already has Laravel starter
migrations and a live `rent_all` database. Before adding or changing
migrations, Codex must inspect current migration files,
`php artisan migrate:status`, and the live schema. Do not run
`migrate:fresh`, `db:wipe`, destructive SQL, or drop/recreate tables. Do
not rewrite already-applied migrations. If schema changes are needed,
create forward-only migrations and obtain explicit approval before
destructive changes.

## 9. Seeder strategy

  -----------------------------------------------------------------------
  Seeder                              Content
  ----------------------------------- -----------------------------------
  `AdminSeeder`                       Create initial Admin using
                                      environment-provided credentials

  `CategorySeeder`                    Seed approved parent/child category
                                      examples

  `RegionSeeder`                      Seed initial regions and subregions

  `DatabaseSeeder`                    Call the above seeders
  -----------------------------------------------------------------------

Seed data guidance: - Initial category examples: Peralatan Memasak
(Kompor, Oven, Fryer, Grill); Peralatan Persiapan (Mixer, Blender, Food
Processor); Sistem Pendingin (Freezer, Chiller, Showcase Pendingin);
Peralatan Minuman dan Makanan (Mesin Kopi, Dispenser, Mesin Es);
Peralatan Berjualan (Etalase, Meja Display, Gerobak). - Initial region
examples discussed: Malang and Surabaya; exact hierarchy and
child-region list must be supplied/approved before production seeding. -
Admin credentials must come from environment/configuration, never
hard-coded in source control. Seeder must be idempotent. - Do not create
production dummy Owner accounts. Development/test factories may create
fixtures.

## 10. Required database and feature tests

At minimum, test:

1.  Duplicate username is rejected.
2.  Duplicate email is rejected.
3.  Inactive Owner cannot log in.
4.  Listing without valid Owner is rejected.
5.  Listing cannot use inactive category.
6.  Listing cannot use inactive/effectively inactive region.
7.  Publication with zero images is rejected.
8.  Publication with more than five images is rejected.
9.  Archived listing cannot be republished.
10. Suspended listing cannot be selected for a new rental record.
11. Rental end date earlier than start date is rejected.
12. Deleting a listing preserves rental record.
13. Listing deletion sets `rental_records.listing_id` to NULL.
14. Listing deletion preserves audit history.
15. Used category cannot be deleted.
16. Used parent/child region cannot be moved.
17. Unsuspend restores the prior eligible status.
18. Owner cannot access another Owner's listing.
19. Rental record name snapshot does not change after listing rename.
20. `rental_records` contains no transaction amount field.
21. Audit log records successful login only and records old/new JSON for
    actual changes.
22. `other` suspend reason requires details.
23. Parent category/region deactivation makes descendants effectively
    unavailable.

Use Laravel Feature Tests for database and authorization behavior, and
Unit Tests for focused service/state-transition logic.

## 11. Explicitly deferred decisions

Do not invent these values during database implementation. Keep them in
configuration or ask the project owner before hard-coding:

-   The exact allowed values for `rental_price_unit` (the column remains
    nullable).
-   The complete standard suspend-reason category list (the `other`
    behavior is approved).
-   The final public catalog visibility matrix, searchable fields,
    filter semantics, and sort choices; these belong to the catalog
    specification phase.
-   Exact production region seed hierarchy.
-   Any additional rental status beyond `planned`, `ongoing`,
    `completed`, `cancelled`.

## 12. Codex implementation directive

Treat this document and the approved RENT-ALL business rules as
authoritative. Before coding:

1.  Inspect the existing Laravel migrations, models, `AGENTS.md`,
    `.env.example`, current database connection, and
    `php artisan migrate:status`.
2.  Compare existing applied migrations and live schema with this
    specification.
3.  Report differences before changing schema.
4.  Do not run destructive commands or reset the database.
5.  Implement forward-only migrations, Eloquent relationships,
    constraints, indexes, factories/seeders, and tests in dependency
    order.
6.  Preserve the distinction between advertised listing price and rental
    transaction records: listing offer price is allowed; rental
    transaction amount is not recorded.
7.  Run migrations only after the owner approves the implementation plan
    and backup/safety steps.

**End of specification.**
