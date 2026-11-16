# RENT-ALL — Phase 16: Proposed Category & Region Datasets

Status: **APPROVED by the project owner on 2026-11-16** (both datasets;
seeders implemented and executed — see
`PHASE-16-CATEGORY-REGION-DATA-POPULATION-REPORT.md`)
Prepared: 2026-11-16
Scope: Phase 16 — Category & Region Data Population only.

---

## 1. Decisions Already Confirmed by the Project Owner

On 2026-11-16 the project owner confirmed:

1. **Category direction:** the official RENT-ALL category list
   ("Daftar kategori resmi RENT-ALL"), identical to the approved database
   specification §9 examples: 5 root categories with the listed children.
2. **Region scope:** East Java (Jawa Timur) pilot — 1 province plus its
   38 Kabupaten/Kota, including the specification examples Malang and
   Surabaya. Nationwide expansion is deferred to a later approval.

This document fixes the remaining implementation details (slugs, icons,
descriptions, name casing, source version) for final approval.

---

## 2. Proposed Category Dataset (21 records)

Conventions:

- `slug`: lowercase, `alpha_dash`, globally unique, max 120 chars —
  matches `StoreCategoryRequest` / `UpdateCategoryRequest` validation.
- `icon`: every value is inside the approved curated Lucide allowlist in
  `config/taxonomy.php` (49 identifiers). No allowlist changes needed.
- `description`: required by schema; written in Indonesian, matching the
  approved Indonesian category names.
- `status`: all `active` on first insert. The seeder will never change
  the status of an existing record.
- Hierarchy: exactly 2 levels; children reference the root by root slug.

### 2.1 Root categories (parent_id = NULL)

| # | Name | Slug | Icon | Description |
|---|------|------|------|-------------|
| 1 | Peralatan Memasak | `peralatan-memasak` | `flame` | Peralatan untuk memasak dan mengolah makanan secara langsung, seperti kompor, oven, fryer, dan grill. |
| 2 | Peralatan Persiapan | `peralatan-persiapan` | `settings` | Peralatan untuk menyiapkan dan mengolah bahan makanan sebelum dimasak. |
| 3 | Sistem Pendingin | `sistem-pendingin` | `snowflake` | Peralatan pendingin untuk menyimpan bahan dan produk makanan agar tetap segar. |
| 4 | Peralatan Minuman dan Makanan | `peralatan-minuman-dan-makanan` | `droplets` | Mesin dan peralatan untuk menyiapkan serta menyajikan minuman dan makanan. |
| 5 | Peralatan Berjualan | `peralatan-berjualan` | `warehouse` | Perlengkapan untuk memajang barang dagangan dan berjualan, baik di toko maupun berkeliling. |

### 2.2 Subcategories

| # | Parent (slug) | Name | Slug | Icon | Description |
|---|---------------|------|------|------|-------------|
| 1 | `peralatan-memasak` | Kompor | `kompor` | `flame` | Kompor gas, kompor listrik, dan kompor tekanan tinggi untuk memasak. |
| 2 | `peralatan-memasak` | Oven | `oven` | `flame` | Oven listrik dan oven gas untuk memanggang roti, kue, dan makanan. |
| 3 | `peralatan-memasak` | Fryer | `fryer` | `droplets` | Mesin penggorengan (deep fryer) untuk usaha kuliner. |
| 4 | `peralatan-memasak` | Grill | `grill` | `flame` | Pemanggang dan panggangan untuk daging, ikan, dan makanan lainnya. |
| 5 | `peralatan-persiapan` | Mixer | `mixer` | `settings` | Mixer adonan dan kue untuk kebutuhan usaha roti dan kue. |
| 6 | `peralatan-persiapan` | Blender | `blender` | `fan` | Blender untuk menghaluskan bumbu, buah, dan bahan makanan. |
| 7 | `peralatan-persiapan` | Food Processor | `food-processor` | `box` | Food processor untuk mencacah, mengiris, dan mengolah bahan makanan. |
| 8 | `sistem-pendingin` | Freezer | `freezer` | `snowflake` | Freezer untuk menyimpan bahan makanan beku dalam jangka panjang. |
| 9 | `sistem-pendingin` | Chiller | `chiller` | `snowflake` | Chiller untuk mendinginkan bahan makanan dan minuman tanpa membekukan. |
| 10 | `sistem-pendingin` | Showcase Pendingin | `showcase-pendingin` | `container` | Etalase pendingin untuk menampilkan makanan dan minuman dingin. |
| 11 | `peralatan-minuman-dan-makanan` | Mesin Kopi | `mesin-kopi` | `droplets` | Mesin kopi dan espresso untuk kedai dan usaha minuman. |
| 12 | `peralatan-minuman-dan-makanan` | Dispenser | `dispenser` | `droplets` | Dispenser air panas dan dingin untuk kebutuhan acara dan usaha. |
| 13 | `peralatan-minuman-dan-makanan` | Mesin Es | `mesin-es` | `snowflake` | Mesin pembuat es batu dan es serut untuk usaha minuman. |
| 14 | `peralatan-berjualan` | Etalase | `etalase` | `container` | Etalase kaca dan aluminium untuk memajang barang dagangan. |
| 15 | `peralatan-berjualan` | Meja Display | `meja-display` | `box` | Meja display dan meja pameran untuk menata produk jualan. |
| 16 | `peralatan-berjualan` | Gerobak | `gerobak` | `truck` | Gerobak dan booth jualan untuk berdagang keliling atau di lokasi tetap. |

Totals: 5 roots + 16 children = **21 categories**. All 21 slugs are
distinct; every name ≤ 100 chars; every icon is in the allowlist.

Note on the leaf-only listing rule: because every root has children,
only the 16 subcategories will be selectable in the Owner listing form.
This matches the existing Phase 15 behavior and requires no code change.

---

## 3. Proposed Region Dataset — Jawa Timur Pilot (39 records)

Structure: **Province → Kabupaten/Kota** (exactly 2 levels; no districts,
villages, or neighborhoods).

Conventions:

- Names use official Kemendagri administrative names, normalized to
  title case for UI consistency (source data is uppercase):
  `JAWA TIMUR` → `Jawa Timur`, `KABUPATEN PACITAN` → `Kabupaten Pacitan`.
- Slugs are lowercase, `alpha_dash`, globally unique across all regions.
  The `kabupaten-` / `kota-` prefixes keep pairs such as
  `kabupaten-kediri` vs `kota-kediri` distinct.
- The official Kemendagri code is recorded here for traceability only;
  the `regions` table has no code column and **no migration is needed**.
- `status`: all `active` on first insert; existing statuses are never
  modified by the seeder.

### 3.1 Province (parent_id = NULL)

| Name | Slug | Kemendagri code |
|------|------|-----------------|
| Jawa Timur | `jawa-timur` | 35 |

### 3.2 Kabupaten (29)

| # | Name | Slug | Code |
|---|------|------|------|
| 1 | Kabupaten Pacitan | `kabupaten-pacitan` | 35.01 |
| 2 | Kabupaten Ponorogo | `kabupaten-ponorogo` | 35.02 |
| 3 | Kabupaten Trenggalek | `kabupaten-trenggalek` | 35.03 |
| 4 | Kabupaten Tulungagung | `kabupaten-tulungagung` | 35.04 |
| 5 | Kabupaten Blitar | `kabupaten-blitar` | 35.05 |
| 6 | Kabupaten Kediri | `kabupaten-kediri` | 35.06 |
| 7 | Kabupaten Malang | `kabupaten-malang` | 35.07 |
| 8 | Kabupaten Lumajang | `kabupaten-lumajang` | 35.08 |
| 9 | Kabupaten Jember | `kabupaten-jember` | 35.09 |
| 10 | Kabupaten Banyuwangi | `kabupaten-banyuwangi` | 35.10 |
| 11 | Kabupaten Bondowoso | `kabupaten-bondowoso` | 35.11 |
| 12 | Kabupaten Situbondo | `kabupaten-situbondo` | 35.12 |
| 13 | Kabupaten Probolinggo | `kabupaten-probolinggo` | 35.13 |
| 14 | Kabupaten Pasuruan | `kabupaten-pasuruan` | 35.14 |
| 15 | Kabupaten Sidoarjo | `kabupaten-sidoarjo` | 35.15 |
| 16 | Kabupaten Mojokerto | `kabupaten-mojokerto` | 35.16 |
| 17 | Kabupaten Jombang | `kabupaten-jombang` | 35.17 |
| 18 | Kabupaten Nganjuk | `kabupaten-nganjuk` | 35.18 |
| 19 | Kabupaten Madiun | `kabupaten-madiun` | 35.19 |
| 20 | Kabupaten Magetan | `kabupaten-magetan` | 35.20 |
| 21 | Kabupaten Ngawi | `kabupaten-ngawi` | 35.21 |
| 22 | Kabupaten Bojonegoro | `kabupaten-bojonegoro` | 35.22 |
| 23 | Kabupaten Tuban | `kabupaten-tuban` | 35.23 |
| 24 | Kabupaten Lamongan | `kabupaten-lamongan` | 35.24 |
| 25 | Kabupaten Gresik | `kabupaten-gresik` | 35.25 |
| 26 | Kabupaten Bangkalan | `kabupaten-bangkalan` | 35.26 |
| 27 | Kabupaten Sampang | `kabupaten-sampang` | 35.27 |
| 28 | Kabupaten Pamekasan | `kabupaten-pamekasan` | 35.28 |
| 29 | Kabupaten Sumenep | `kabupaten-sumenep` | 35.29 |

### 3.3 Kota (9)

| # | Name | Slug | Code |
|---|------|------|------|
| 1 | Kota Kediri | `kota-kediri` | 35.71 |
| 2 | Kota Blitar | `kota-blitar` | 35.72 |
| 3 | Kota Malang | `kota-malang` | 35.73 |
| 4 | Kota Probolinggo | `kota-probolinggo` | 35.74 |
| 5 | Kota Pasuruan | `kota-pasuruan` | 35.75 |
| 6 | Kota Mojokerto | `kota-mojokerto` | 35.76 |
| 7 | Kota Madiun | `kota-madiun` | 35.77 |
| 8 | Kota Surabaya | `kota-surabaya` | 35.78 |
| 9 | Kota Batu | `kota-batu` | 35.79 |

Totals: 1 province + 29 Kabupaten + 9 Kota = **39 regions**.
All 39 slugs are globally unique; every name ≤ 100 chars.

---

## 4. Data Sources, Reference Dates, and Version Policy

### Categories

- Source: approved RENT-ALL database specification
  `docs/database/RENT-ALL-DATABASE-SPECIFICATION.md` §9 "Seeder strategy"
  (initial category examples), re-confirmed verbatim by the project owner
  on 2026-11-16 as the "Daftar kategori resmi RENT-ALL".
- Slugs, icons, and descriptions are implementation details proposed in
  this document; icons validated against `config/taxonomy.php`.

### Regions

- Administrative names and parent-child relationships: Kemendagri
  (Kementerian Dalam Negeri) administrative region codes, area code 35
  (Jawa Timur), as published in Permendagri No. 137 Tahun 2017 tentang
  Kode dan Data Wilayah Administrasi Pemerintahan.
- Machine-readable cross-check: emsifa/api-wilayah-indonesia public
  dataset (based on Permendagri 137/2017), fetched 2026-11-16:
  - `https://www.emsifa.com/api-wilayah-indonesia/api/provinces.json`
    → id 35 = `JAWA TIMUR`.
  - `https://www.emsifa.com/api-wilayah-indonesia/api/regencies/35.json`
    → 38 entries (3501–3529 Kabupaten, 3571–3579 Kota), matching this
    proposal one-for-one.
- Version policy: a single dataset version (Permendagri 137/2017) is used
  for the entire pilot. Jawa Timur's 38 Kabupaten/Kota are unchanged by
  later nationwide revisions (e.g. the 2022 Papua province splits), so
  this pilot does not mix dataset versions. Any future nationwide
  expansion must be proposed against one current official dataset
  (BPS/Kemendagri) and approved separately.
- Reference date: 2026-11-16.

---

## 5. Planned Seeder Architecture (implemented only after approval)

- `database/seeders/CategorySeeder.php` and
  `database/seeders/RegionSeeder.php`.
- Data lives in the seeder classes as plain arrays keyed by slug.
- Root records are inserted first; children resolve `parent_id` via the
  parent's slug (`Category::where('slug', …)`), never via hard-coded or
  assumed auto-increment IDs.
- `firstOrCreate(['slug' => …], […attributes…])`:
  - existing slug → record left completely untouched (name, description,
    icon, status, parent all preserved);
  - missing slug → created with the proposed attributes.
- Idempotent: repeated runs create no duplicates and never overwrite
  Admin customizations or reactivate intentionally deactivated records.
- `DatabaseSeeder` gains calls to the two new seeders; the existing
  seeding behavior is preserved unchanged.
- No migrations, no schema changes, no destructive operations, no `.env`
  changes.

## 6. Approval Request

**Result: both datasets and the seeder architecture were approved by the
project owner on 2026-11-16. The seeders have been implemented and run.**

Please review and approve (or request revisions to):

1. The 21-record category dataset (§2), including slugs, icons, and
   Indonesian descriptions.
2. The 39-record Jawa Timur region dataset (§3), including title-case
   normalization and `kabupaten-`/`kota-` slug prefixes.
3. The seeder architecture (§5).

After approval, the seeders will be implemented, executed, verified for
idempotency, covered by automated tests, and reported in
`docs/data/PHASE-16-CATEGORY-REGION-DATA-POPULATION-REPORT.md`.