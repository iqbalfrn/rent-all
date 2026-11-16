# RENT-ALL — Owner Profile, Public Contact & Listing Pricing Enhancement

**Laporan Implementasi (Phase 15)**
Tanggal: 2026-11-16
Status keseluruhan: **Implemented & Tested** — menunggu review pengguna.
Cakupan: Owner Profile (alamat opsional + WhatsApp wajib), kontak WhatsApp publik pada katalog, dan validasi harga sewa integer.

> Dokumen ini tidak memuat kredensial, isi `.env`, atau data pribadi pengguna nyata.
> Semua verifikasi browser menggunakan akun/data sementara yang telah dihapus kembali (lihat §13–§14).

---

## 1. Ringkasan Eksekutif

Fase ini menambahkan tiga kemampuan yang saling terkait tanpa mengubah aturan bisnis yang sudah disetujui:

1. **Owner Profile** — halaman `GET /owner/profile` dan `PATCH /owner/profile` bagi owner untuk mengelola **alamat lengkap (opsional)** dan **nomor WhatsApp (wajib)**. Field identitas yang sudah ada (username, full name, email) tidak diduplikasi dan tetap read-only pada halaman ini.
2. **Public Contact** — kartu katalog dan halaman detail menampilkan nama tampilan owner, alamat (bila ada), dan tombol **WhatsApp** berupa tautan langsung `https://wa.me/{nomor_internasional}` dengan pesan pembuka ter-encode. Nomor diambil dari database, bukan dari query parameter.
3. **Listing Pricing** — harga sewa menjadi **wajib, integer (bilangan bulat) saja**, dengan input `type="number"` di form dan validasi backend `required|integer|min:0|max:9999999999`. Perilaku `rental_price_unit` dan constraint pasangan (price/unit) dipertahankan.

Prinsip yang dijunjung: migrasi **additive forward-only**, kolom WhatsApp **tetap nullable** selama masa transisi, **tidak ada nomor palsu/otomatis/nomor admin**, **tidak ada penghapusan akun**, aturan visibility `PublicCatalogService` dari Phase 13 **tidak diubah**, dan **tidak ada commit** yang dibuat.

Seluruh pemeriksaan statis dan test dijalankan ulang pada sesi ini dan **lulus** (lihat §11–§12). Verifikasi browser dilakukan secara struktural/DOM; screenshot visual tidak tersedia karena surface browser tersembunyi (lihat §14).

---

## 2. File yang Dibuat dan Dimodifikasi

### 2.1 File baru (10 kode + 1 laporan)

| File | Peran |
|---|---|
| `database/migrations/2026_11_16_000001_add_contact_fields_to_users_table.php` | Migrasi additive: `users.address` (text, nullable) + `users.whatsapp_number` (string 20, nullable) |
| `app/Services/WhatsAppNormalizer.php` | Normalisasi nomor, pembuat tautan `wa.me`, dan masking untuk audit |
| `app/Http/Requests/Owner/UpdateProfileRequest.php` | Form Request: otorisasi owner + validasi address/whatsapp |
| `app/Services/Owner/OwnerProfileService.php` | Service Layer: diff perubahan, transaksi, audit ter-mask |
| `app/Http/Controllers/Owner/ProfileController.php` | Controller tipis: `edit()` + `update()` |
| `resources/views/owner/profile/edit.blade.php` | Halaman profil: kartu akun read-only + form kontak + notice legacy |
| `tests/Unit/WhatsAppNormalizerTest.php` | 11 test unit normalisasi/link/mask |
| `tests/Feature/Owner/OwnerProfileTest.php` | 16 test fitur profil |
| `tests/Feature/PublicOwnerContactTest.php` | 13 test fitur kontak publik |
| `tests/Feature/Owner/OwnerListingPriceTest.php` | 12 test fitur harga integer |
| `docs/owner/OWNER-PROFILE-PUBLIC-CONTACT-PRICING-IMPLEMENTATION-REPORT.md` | Laporan ini |

### 2.2 File dimodifikasi (11)

| File | Perubahan |
|---|---|
| `app/Models/User.php` | Menambah `address`, `whatsapp_number` ke atribut `#[Fillable]`. `#[Hidden]` (password, remember_token) **tidak berubah** |
| `tests/Concerns/CreatesAuthSchema.php` | Builder tabel `users` menambah kolom `address` + `whatsapp_number` (nullable) agar skema test selaras |
| `routes/owner.php` | Menambah `GET owner/profile` (`owner.profile.edit`) + `PATCH owner/profile` (`owner.profile.update`) |
| `resources/views/layouts/owner/app.blade.php` | Menambah item navigasi sidebar "Profile" |
| `app/Services/PublicCatalogService.php` | Select eager-load `owner` menambah `address,whatsapp_number` (paginate/featured/detail). **Aturan visibility tidak diubah** |
| `resources/views/catalog/_card.blade.php` | Footer kartu (di luar anchor listing): nama owner, alamat bila ada, tombol WhatsApp / fallback |
| `resources/views/catalog/show.blade.php` | Kartu "Offered by": blok alamat kondisional + tombol "Hubungi via WhatsApp" / fallback |
| `app/Http/Requests/Owner/StoreListingRequest.php` | `rental_price` → `required\|integer\|min:0\|max:9999999999`; `rental_price_unit` → `required\|string\|max:20`; trim price/unit |
| `resources/views/owner/listings/_form.blade.php` | Input harga `type="number" step="1" min="0" required`, label "Rental price (Rp)", helper integer; unit required; tampilan nilai edit tanpa desimal (string rtrim, tanpa float) |
| `tests/Feature/Admin/AdminRegionManagementTest.php` | **Fixture saja**: `listingPayload()` menambah `rental_price`+`rental_price_unit` valid. Assertion tidak diubah |
| `tests/Feature/Admin/AdminCategoryManagementTest.php` | **Fixture saja**: sama seperti di atas. Assertion tidak diubah |

> `UpdateListingRequest` extends `StoreListingRequest` sehingga aturan harga baru otomatis berlaku pada update (tidak perlu modifikasi terpisah).

---

## 3. Perubahan Database (Migration)

**Satu migrasi additive forward-only**, sudah diterapkan (`migrate:status` → `[10] Ran`):

```php
Schema::table('users', function (Blueprint $table) {
    $table->text('address')->nullable();
    $table->string('whatsapp_number', 20)->nullable();
});
```

Ketentuan yang dipatuhi:
- **Tidak** mengedit migration lama yang sudah applied.
- **Tidak** menjalankan `migrate:fresh`, `db:wipe`, atau destructive SQL.
- **Tidak** menghapus data existing.
- `whatsapp_number` **tetap nullable** selama transisi. Penegakan "wajib" dilakukan di **lapisan validasi backend** (`UpdateProfileRequest`), bukan constraint NOT NULL, sampai seluruh owner terdampak melengkapi data **dan** prosedur NOT NULL disetujui pengguna. Status NOT NULL: **Pending approval**.
- Kolom `rental_price` **tidak diubah tipenya**. Pemeriksaan skema aktual: `decimal(12,2)` nullable dengan CHECK pasangan (price/unit sama-sama NULL atau sama-sama NOT NULL). Integer ≤ 9.999.999.999 tersimpan aman di `decimal(12,2)` (maks 10 digit sebelum koma), sehingga **tidak perlu migration tipe**. Cast `decimal:2` dipertahankan (diasertasi `DomainModelsTest`); required ditegakkan di validasi.
- `rental_records` **tidak** menyimpan harga/transaksi; snapshot `equipment_name_snapshot` **tidak berubah**.

Skema test (`CreatesAuthSchema`) diselaraskan agar kolom baru tersedia di SQLite `:memory:`.

---

## 4. Implementasi Owner Profile

**Rute** (grup `['auth','owner']`, prefix `owner`, name `owner.`):
- `GET owner/profile` → `owner.profile.edit` → `ProfileController@edit`
- `PATCH owner/profile` → `owner.profile.update` → `ProfileController@update`

Penamaan konsisten (`profile.edit` / `profile.update`). `route:list --name=owner.profile` menampilkan tepat 2 rute (GET|HEAD + PATCH).

**Alur:**
1. `ProfileController@edit` mengembalikan view dengan `owner = auth()->user()`.
2. `UpdateProfileRequest@authorize` memastikan pengguna adalah owner (`isOwner()`); middleware `EnsureOwner` sudah menolak guest/non-owner/owner non-aktif (403).
3. Validasi: `address` `nullable|string|max:500`; `whatsapp_number` `required|string|max:30` + closure yang gagal bila `WhatsAppNormalizer::normalize()` mengembalikan `null`.
4. `OwnerProfileService@update` menghitung diff **hanya field berubah**, menyimpan dalam `DB::transaction`, dan menulis audit ter-mask. No-op (tidak ada perubahan) → tidak save, tidak audit.
5. Redirect kembali ke `owner.profile.edit` dengan flash `success` (toast).

**View** (`owner/profile/edit.blade.php`):
- Kartu "Account" read-only: username, full name, email + catatan "never shown publicly". Field ini **tidak diduplikasi** ke form dan tidak dapat diubah di sini (perilaku existing dipertahankan).
- Notice kondisional bila `whatsapp_number === null`: pesan pelengkapan profil (role=status).
- Form PATCH: `x-forms.textarea name=address` (opsional, rows 3, maxlength 500, hint contoh) dan `x-forms.input name=whatsapp_number type=tel inputmode=tel maxlength=30 required` (hint normalisasi). Komponen form mendukung `old()` sehingga input lama dipertahankan saat error.
- Alamat kosong disimpan sebagai `null` (bukan string kosong); tampilan publik memakai fallback informatif, bukan label kosong.

**Legacy owner (tanpa WhatsApp):** mekanisme pelengkapan forward-only — kolom nullable, notice di halaman profil, aturan wajib ditegakkan backend saat save. Tidak ada nomor palsu/otomatis/nomor admin, tidak ada penghapusan akun. Terverifikasi browser: owner legacy melengkapi profil → listing miliknya langsung menampilkan tautan `wa.me` yang benar.

---

## 5. Strategi Normalisasi WhatsApp

`App\Services\WhatsAppNormalizer::normalize(string $input): ?string`

Urutan aturan (bukan sekadar strip karakter lalu tebak kode negara):
1. `trim`; string kosong → `null`.
2. Deteksi leading `+` (`$hasPlus`), lalu buang formatting **hanya** spasi, dash, kurung: `preg_replace('/[\s\-()]/', '', $input)`.
3. Buang satu `+` di depan bila ada.
4. Wajib seluruhnya digit: `preg_match('/^\d+$/') === 1`, jika tidak `null` (menolak huruf, titik, `+` di tengah).
5. Tolak prefiks `00` (bukan format internasional yang didukung).
6. Prefiks `0` (lokal Indonesia) → ganti jadi `62` + sisa digit. Ditolak bila `$hasPlus` (kombinasi `+0…` tidak valid).
7. Panjang digit wajib **8–15** (E.164), jika tidak `null`.
8. Prefiks `62` wajib panjang **≥ 10**, jika tidak `null`.
9. Nomor internasional lain yang sudah valid (mis. `+14155552671`, `+60…`) dipertahankan apa adanya (digit-only).

Contoh: `081234567890` → `6281234567890`; `+62 812-3456-7890` → `6281234567890`; `6281234567890` tetap; `+14155552671` → `14155552671`.

**Tautan:** `link(string $normalizedNumber, string $equipmentName): string`
```
https://wa.me/{number}?text={rawurlencode(message)}
message = "Halo, saya tertarik untuk menyewa {Equipment Name}. Apakah peralatan tersebut masih tersedia?"
```
- Hanya **HTTPS**.
- Nomor dari **database** (kolom ter-normalisasi), bukan query parameter.
- Pesan di-encode dengan `rawurlencode` (aman terhadap spasi, koma, tanda tanya, dan karakter khusus nama equipment).

**Masking audit:** `mask()` menyimpan 2 digit awal + `*` sepanjang (len−4) + 2 digit akhir (mis. `62*********90`); nomor ≤ 4 digit → seluruh `*`. Nilai penuh **tidak pernah** masuk log.

---

## 6. Integrasi Public Catalog & Kontak

**Service** (`PublicCatalogService`): select eager-load owner diperluas menjadi `owner:id,full_name,username,address,whatsapp_number` (paginate/featured) dan `…,created_at` (detail). Ini menambah kolom kontak yang dibutuhkan view **tanpa** mengubah aturan eligibility Phase 13 (published + owner role aktif + kategori/region effectively-active). Eager loading dengan select kolom menjaga tidak ada N+1 dan tidak mengekspos kredensial.

**Kartu katalog** (`catalog/_card.blade.php`):
- Anchor utama listing membungkus gambar + info (nama, harga, kategori, region) — tidak berubah.
- **Footer baru di luar anchor** (menghindari nested-anchor): nama tampilan owner (`full_name ?: username`), alamat `line-clamp-1` + atribut `title` bila ada, dan tombol WhatsApp.
- Tombol: `href` dari `WhatsAppNormalizer::link(...)`, `target="_blank" rel="noopener noreferrer"`, gaya brand-700, ikon message-circle, `aria-label` "Contact {name} via WhatsApp about {equipment}".
- Bila owner belum punya WhatsApp: fallback "WhatsApp contact not available yet." dan **tidak ada** tautan `wa.me`.
- Alamat kosong → **tidak ada** label/baris alamat kosong.

**Detail** (`catalog/show.blade.php`):
- Kartu "Offered by": nama owner, blok **Address** kondisional (label uppercase + nilai `whitespace-pre-line`), tombol full-width min-h-11 **"Hubungi via WhatsApp"** (atribut sama), atau fallback "This owner has not provided a WhatsApp contact yet."
- Ramah mobile (tombol full-width, target sentuh memadai).

**Keamanan tampilan:** semua nilai melalui escaping Blade (`e()`); nama equipment dengan `<script>`/`<b>` ter-escape (terverifikasi test XSS). Email, hash password, `remember_token`, dan username **tidak** bocor ke katalog/detail/landing (terverifikasi test). Nomor tidak dibagi antar-owner (terverifikasi dua arah). Manipulasi query parameter diabaikan (nomor selalu dari DB).

---

## 7. Perubahan Rental Price (Integer)

**Backend** (`StoreListingRequest`, diwarisi `UpdateListingRequest`):
- `rental_price` → `['required','integer','min:0','max:9999999999']`.
- `rental_price_unit` → `['required','string','max:20']`.
- `prepareForValidation`: trim price bila string (tanpa koersi null), unit di-trim atau null.
- Aturan `integer` Laravel memakai `filter_var` → **menolak** desimal (`150000.50`, `150000.00`, `150000,5`), non-numerik (`12abc`), negatif, dan overflow (`10000000000`, `99999999999999999999`). Tidak ada konversi float.
- Maksimum aman `9999999999` (10 digit) muat di `decimal(12,2)`.

**Frontend** (`owner/listings/_form.blade.php`):
- Input `type="number" step="1" min="0" required`, label **"Rental price (Rp)"**, helper "Required. Whole rupiah amount without decimals, e.g. 150000." (prefix Rp pada label, sesuai komponen yang ada).
- Unit menjadi required dengan hint "Required, e.g. day, week, month."
- Nilai edit ditampilkan tanpa desimal melalui **string** `rtrim(rtrim($value,'0'),'.')` (mis. `150000.00` → `150000`), **tanpa** float.
- Input lama dipertahankan saat error (`old()`), terverifikasi `12abc` tampil kembali.

**Yang dipertahankan:** perilaku `rental_price_unit`, constraint pasangan price/unit (CHECK di MySQL; ditegakkan lapisan aplikasi di test SQLite), `rental_records` tanpa harga, snapshot tidak berubah. Kolom tetap nullable untuk kompatibilitas legacy; required ditegakkan di validasi.

**Penyelarasan fixture (bukan pelemahan test):** dua test admin (`AdminRegionManagementTest`, `AdminCategoryManagementTest`) memiliki helper `listingPayload()` yang sebelumnya tidak menyertakan harga. Karena harga kini wajib, payload fixture ditambah `rental_price`+`rental_price_unit` valid agar test dapat mencapai assertion taxonomy yang dituju. **Tidak ada assertion yang dihapus/dilemahkan/di-skip.**

---

## 8. Otorisasi & Kontrol Akses

- **Guest** ditolak (redirect login) oleh middleware `auth`.
- **Owner** hanya dapat mengubah profilnya sendiri: `ProfileController` memakai `auth()->user()`; `UpdateProfileRequest@authorize` = `isOwner()`. Payload `id`/`user_id` yang disuntikkan diabaikan (terverifikasi test cross-owner: owner lain tidak berubah).
- **Owner non-aktif** ditolak 403 oleh `EnsureOwner` (`isOwner() && isActive()`), konsisten aturan auth existing.
- **Admin** tidak memperoleh kemampuan mengubah kontak owner: rute berada di grup `owner`, middleware `EnsureOwner` menolak admin (403 pada GET maupun PATCH — terverifikasi test).
- Penegakan di **backend** (Form Request + middleware + Service), bukan hanya frontend. Controller tipis; logika bisnis di Service Layer.
- Listing: kebijakan existing (owner hanya miliknya; archived/suspended read-only) tetap berlaku dan lulus regression.

---

## 9. Privasi & Keamanan

- **Tidak pernah** menampilkan email owner, password/hash, `remember_token`, atau info auth lain ke publik. Select eager-load owner hanya kolom yang diperlukan (`id,full_name,username,address,whatsapp_number[,created_at]`).
- `#[Hidden]` pada model User tetap `password, remember_token`.
- WhatsApp & alamat: nilai penuh **tidak** masuk audit log (di-mask, lihat §10).
- Tautan WhatsApp: HTTPS saja, nomor dari DB, pesan `rawurlencode`, `target="_blank" rel="noopener noreferrer"` (mencegah reverse-tabnabbing).
- Escaping Blade pada semua output; test XSS memastikan `<script>`/`<b>` tidak dirender mentah.
- Validasi upload gambar tetap di server (image/mimes/max) — tidak berubah.
- CSRF, mass-assignment protection (`#[Fillable]` eksplisit), dan validasi server-side dipertahankan.
- Tidak ada dependensi baru yang ditambahkan.
- `.env` tidak dibaca/dicetak/disertakan; `.env.example` dipertahankan.

---

## 10. Audit Log

Memakai infrastruktur `AuditLog` existing, format **tidak diubah**:
- `action` = `owner.profile_updated`
- `actor_id`, `actor_username` (snapshot), `actor_role` = `owner`
- `target_type` = `App\Models\User`, `target_id` = id owner
- `old_values` / `new_values` JSON, **hanya field berubah**
- No-op → **tidak ada** record audit (terverifikasi: 0 audit, `updated_at` tidak berubah)
- Ditulis dalam `DB::transaction` bersama perubahan profil
- **Tidak** mencatat password/kredensial/session token

**Masking nilai kontak (wajib):**
- `whatsapp_number`: `WhatsAppNormalizer::mask()` → 2 digit awal + `*` + 2 digit akhir (mis. `62*********90`).
- `address`: `mb_strlen > 6` → 6 karakter pertama + `…` (mis. `Jl. Ra…`); ≤ 6 → `******`; `null` tetap `null`.

Terverifikasi browser + DB: perubahan profil owner legacy menghasilkan tepat 1 audit dengan `old={"address":null,"whatsapp_number":null}`, `new={"address":"Jl. Le…","whatsapp_number":"62*********10"}` — nilai penuh tidak muncul. Test fitur juga meng-asersi kunci audit hanya field berubah dan nilai ter-mask.

Audit listing existing (`listing.created`, `listing.updated`, `listing.availability_updated`, `listing.archived`, `listing.deleted`) tetap berjalan; perubahan harga tercatat pada `listing.updated` (terverifikasi browser: old `150000.00` → new `175000.00`).

---

## 11. Hasil Pengujian (Exact Counts)

Semua test dijalankan ulang pada sesi ini (SQLite `:memory:` untuk test; tidak menyentuh data MySQL).

| Cakupan | Tests | Assertions | Hasil |
|---|---:|---:|---|
| Baseline (Phase 14, full suite) | 331 | 1823 | OK |
| **Baru Phase 15** (phase filter) | **52** | **225** | **OK** |
| **Full suite (final)** | **383** | **2048** | **OK (16.5s)** |

Rincian 52 test baru:
- `tests/Unit/WhatsAppNormalizerTest.php` — **11** (0→62, 62 tetap, formatting stripped, internasional dipertahankan, kosong/whitespace null, huruf/mixed/interior-plus null, unsupported dots/00/+0 null, pendek/panjang null, link URL exact, link encode karakter khusus, mask).
- `tests/Feature/Owner/OwnerProfileTest.php` — **16** (guest redirect; owner aktif view; owner non-aktif + admin 403 GET/PATCH; update address; clear address; opsional + max 500; whatsapp required; normalisasi 0→62; formatted +62 & +1; invalid ditolak; unsupported ditolak; cross-owner injection diabaikan; no-op tanpa audit; audit changed-fields-only + mask + actor snapshot; kredensial/nilai penuh tidak masuk audit; alur pelengkapan legacy).
- `tests/Feature/PublicOwnerContactTest.php` — **13** (card nama+alamat; card tanpa alamat kosong + fallback + tanpa wa.me; card href exact + target/rel; detail alamat+tombol; detail tanpa label Address bila kosong; detail fallback; nomor tidak dibagi antar-owner dua arah; query-param diabaikan; tanpa bocor email/hash/remember_token di catalog/detail/home; listing ineligible hidden + 404; visibility/pagination tidak berubah; N+1 guard ≤10 query; XSS escaping).
- `tests/Feature/Owner/OwnerListingPriceTest.php` — **12** (price+unit required; integer diterima → cast `.00`; nol; maks; huruf ditolak; desimal ditolak; negatif ditolak; overflow ditolak; edit form tampil integer tanpa desimal + atribut type/step/min; update pertahankan lalu ubah harga; old input `12abc` tampil kembali; unit `week` + max 20).

**Regression:** seluruh test Phase 5–14 tetap lulus (383 total). **Tidak ada** test lama yang dihapus, dilemahkan, atau di-skip. Dua fixture admin diselaraskan dengan aturan harga wajib (lihat §7), assertion tetap utuh.

Perintah:
```
vendor/bin/phpunit                                   # OK (383 tests, 2048 assertions)
vendor/bin/phpunit tests/Unit/WhatsAppNormalizerTest.php tests/Feature/Owner/OwnerProfileTest.php \
  tests/Feature/PublicOwnerContactTest.php tests/Feature/Owner/OwnerListingPriceTest.php   # OK (52 tests, 225 assertions)
```

---

## 12. Hasil Build & Pemeriksaan Statis

Semua dijalankan ulang sesi ini:

| Pemeriksaan | Perintah | Hasil |
|---|---|---|
| Syntax PHP (16 file fase) | `php -l <file>` | **16/16 No syntax errors** |
| Full test | `vendor/bin/phpunit` | **OK 383 / 2048** |
| Phase filter | `vendor/bin/phpunit <4 file>` | **OK 52 / 225** |
| Style | `vendor/bin/pint --test <16 file>` | **PASS 16 files** |
| JS tests | `node --test tests/JavaScript/alpine-components.test.js` | **4/4 pass** |
| Production build | `npm run build` | **✓ built in 511ms** |
| Blade compile | `php artisan view:cache` lalu `view:clear` | **cached successfully** |
| Rute owner | `php artisan route:list --name=owner` | **20 rute**; profile = GET + PATCH saja |
| Whitespace | `git diff --check` | **exit 0** (warning CRLF pre-existing hanya pada `navbar.blade.php` & `welcome.blade.php`, bukan file fase) |
| Migrasi | `php artisan migrate:status` | additive `[10] Ran` |

Artefak build (hash stabil, tidak berubah karena tidak ada aset JS/CSS baru):
- `public/build/assets/app-Df0_2S9J.css` — 54.92 kB (gzip 10.13 kB)
- `public/build/assets/app-Bf9b6aLW.js` — 56.27 kB (gzip 19.69 kB)

Catatan: isu style Pint pre-existing di file lain (di luar 16 file fase) **tidak disentuh** agar tidak ada modifikasi unrelated.

---

## 13. Browser Verification

Verifikasi dilakukan pada server lokal (`php artisan serve`, `127.0.0.1:8000`) memakai **akun/data sementara** yang kemudian dihapus (§14). Pemeriksaan bersifat **struktural/DOM** (snapshot + `evaluate_script` + query DB), karena screenshot visual tidak tersedia (§14).

| Skenario | Hasil |
|---|---|
| Halaman profil + notice legacy | **Verified** (notice tampil saat whatsapp null) |
| Update alamat + WhatsApp (normalisasi `089876543210` → `6289876543210`) | **Verified** (toast sukses, notice hilang) |
| Audit masking di DB | **Verified** (nilai ter-mask, 1 record, actor snapshot benar) |
| Kartu katalog: nama, alamat, harga, kategori, region, nama owner, tombol WhatsApp | **Verified** (href `wa.me` + pesan ter-encode, `target=_blank`, `rel=noopener noreferrer`) |
| Detail: alamat, nama owner, "Hubungi via WhatsApp", harga | **Verified** (tanpa bocor email/username) |
| Tujuan WhatsApp (wa.me + pesan) | **Verified** |
| Fallback owner tanpa WhatsApp (card + detail) | **Verified** (tanpa tautan wa.me) |
| Pelengkapan legacy → listing langsung tampil kontak | **Verified** |
| **Rental Price Create** (listing baru, harga 275000) | **Verified** (DB `275000.00`, render "Rp 275.000/day", toast "Listing created") |
| **Rental Price Edit** (form tampil `value="150000"` tanpa desimal → ubah 175000) | **Verified** (DB `175000.00`, audit old `150000.00`→new `175000.00`, render "Rp 175.000/day") |
| Atribut input harga (`type=number min=0 step=1 required`, label "Rental price (Rp)", unit required) | **Verified** (create + edit) |
| **Mobile responsiveness** (viewport 634×652) | **Verified** (tidak ada horizontal overflow pada katalog & detail; `scrollWidth == clientWidth`) |
| Console errors (katalog & detail) | **Verified** (tidak ada pesan console) |

Catatan sesi: percobaan submit form pertama via `requestSubmit()` sempat kehilangan sesi; diatasi dengan login ulang (Remember me) dan submit via **klik tombol** — Create & Edit berhasil tanpa kehilangan sesi. Ini keterbatasan lingkungan browser, bukan defect aplikasi (test fitur terkait lulus).

---

## 14. Keterbatasan yang Diketahui (Known Limitations)

1. **Screenshot visual NOT TESTED.** In-app browser tidak menyediakan surface terlihat (`visibilityState=hidden`, `NATIVE_BROWSER_VIEWPORT_UNAVAILABLE`). Verifikasi visual digantikan pemeriksaan struktural/DOM (dimensi, overflow, atribut, teks, href). Status: **Not tested (environment limitation)**.
2. **Lebar desktop NOT TESTED secara visual.** Viewport browser tetap ~634×652 (mobile). Responsiveness mobile terverifikasi struktural; layout lebar desktop tidak diverifikasi visual. Status: **Not tested (environment limitation)**.
3. **WhatsApp NOT NULL: Pending approval.** Kolom tetap nullable selama transisi. Penegakan NOT NULL menunggu seluruh owner terdampak melengkapi data **dan** persetujuan prosedur dari pengguna. Saat ini aturan wajib ditegakkan di validasi backend.
4. **Data verifikasi sementara telah dihapus.** Semua akun/listing/kategori/region/audit/file storage sementara untuk verifikasi browser dihapus; DB dikembalikan ke kondisi pre-seed (2 akun existing: 1 owner + 1 admin; 0 listing/kategori/region/image/audit). Migrasi skema additive **tetap applied** (forward-only). Akun nyata tidak disentuh (kontak tetap NULL, tanpa nomor palsu).
5. **Isu style Pint pre-existing** di file di luar cakupan fase tidak diperbaiki (menghindari modifikasi unrelated).
6. **Warning CRLF pre-existing** pada `navbar.blade.php` & `welcome.blade.php` (bukan file fase); `git diff --check` tetap exit 0.

---

## 15. Status Git

- Branch: **main** (tidak diubah).
- **Tidak ada commit** yang dibuat (sesuai instruksi).
- **Tidak ada** reset working tree, penghapusan uncommitted changes, atau pengubahan branch.
- Working tree memuat akumulasi pekerjaan fase (modified + untracked) yang belum di-commit, termasuk seluruh file Phase 15 (§2).
- `git diff --check`: **exit 0** (hanya warning CRLF pre-existing pada dua file non-fase).
- `.env` **tidak** disentuh/disertakan; `.env.example` **dipertahankan**.
- ZIP repository terbaru dibuat **di luar repo** (direktori sesi), mengecualikan `.env`, `.git`, `node_modules`, `vendor`, `public/build`, `public/storage`, cache/runtime, dump DB, dan data produksi (lihat §17).

---

## 16. Preservasi Phase 5–13 (dan Phase 14)

- **PublicCatalogService visibility rules (Phase 13): tidak diubah.** Hanya select kolom eager-load owner yang diperluas; eligibility (published + owner aktif + kategori/region effectively-active), pencarian hybrid, dan pagination tetap. Terverifikasi test visibility/pagination + N+1 guard.
- **Phase 5–6 (Auth):** registrasi/login/reset/password policy tidak berubah; `#[Hidden]` User tetap; test auth lulus.
- **Phase 7 (Owner Dashboard):** layout/sidebar dipertahankan (hanya menambah item "Profile"); test dashboard lulus.
- **Phase 8 (Owner Listing CRUD):** status archived/suspended/unavailable, foto, kebijakan owner-only tetap; hanya aturan harga yang diperketat (integer wajib). Test listing lulus (fixture admin diselaraskan, assertion utuh).
- **Phase 9 (Owner Rental Records):** `rental_records` tanpa harga, snapshot `equipment_name_snapshot` tetap, preservasi history saat listing dihapus. Test rental lulus.
- **Phase 10–12 (Admin Categories/Regions/Users/Listings):** hierarki, deactivation, larangan hapus region, suspensi listing tetap. Test admin lulus.
- **Phase 13 (Public Catalog):** kartu/detail diperluas dengan kontak, aturan visibility tetap. Test katalog lulus.
- **Phase 14 (Admin Rental Records read-only):** tidak disentuh; test lulus.
- **DomainModelsTest:** cast `decimal:2` dipertahankan; lulus.

Full suite **383/2048 OK** membuktikan tidak ada regresi.

---

## 17. Status Implementasi & Stop Condition

### 17.1 Status per fitur

| Fitur | Status |
|---|---|
| Migrasi additive contact fields | **Implemented & Tested** |
| WhatsAppNormalizer (normalize/link/mask) | **Implemented & Tested** |
| Owner Profile (GET/PATCH, view, service, audit) | **Implemented & Tested** |
| Normalisasi + validasi backend WhatsApp wajib | **Implemented & Tested** |
| Alamat opsional + fallback publik | **Implemented & Tested** |
| Kontak publik card + detail (wa.me, escaping, rel) | **Implemented & Tested** |
| Rental price integer (form + backend) | **Implemented & Tested** |
| Otorisasi (guest/owner/admin/non-aktif) | **Implemented & Tested** |
| Privasi (tanpa bocor kredensial, audit ter-mask) | **Implemented & Tested** |
| Regression Phase 5–14 | **Tested (383/2048 OK)** |
| Build / Pint / JS / Blade / routes / php -l / git check | **Tested (PASS)** |
| Browser: profil, kontak, create/edit harga, mobile, console | **Tested (structural/DOM)** |
| Browser: screenshot visual & lebar desktop | **Not tested (environment limitation)** |
| WhatsApp NOT NULL constraint | **Pending approval** |
| Final Integration, Security & QA | **Belum dimulai (sesuai stop condition)** |

### 17.2 Repository ZIP

ZIP terbaru: **`rent-all-phase15.zip`** di direktori sesi (di luar repo), **266 file / 414.2 KB**, memakai pola eksklusi yang sama dengan fase sebelumnya:
- **Hard exclude:** `.git`, `node_modules`, `vendor`, `public/build`, `public/storage`.
- **Runtime exclude** (hanya placeholder `.gitignore` yang dipertahankan): `bootstrap/cache`, `storage/framework/{cache/data,cache/locks,sessions,views,testing}`, `storage/logs`, `storage/app/{private,public}`.
- **File exclude:** `.env`, `.phpunit.result.cache`, `database/database.sqlite` (artifact runtime kosong yang di-gitignore).
- **Disertakan:** seluruh kode sumber, `docs/` (termasuk laporan ini), `.env.example`, konfigurasi, migration, test.
- **Tidak disertakan:** kredensial, dump DB, data produksi, file temporary.

Verifikasi isi ZIP (dijalankan): `.env` **tidak ada**; `.env.example` **ada**; laporan ini **ada**; 10/10 file kode fase baru **ada**; **0** entri terlarang (`.git`/`vendor`/`node_modules`/`public/build`/`public/storage`/`.env`/`*.sql`/`*.sqlite`/`*.log`); direktori runtime hanya memuat `.gitignore` (**0** file runtime lain).

### 17.3 Stop Condition

Implementasi, pengujian, dokumentasi, dan pembersihan data verifikasi **selesai**.

**STOP.** Sesuai instruksi:
- **Tidak** memulai Final Integration, Security & Quality Assurance pada fase ini.
- **Tidak** membuat commit tanpa instruksi.
- Menunggu **review pengguna** terhadap hasil implementasi dan repository ZIP terbaru.

Langkah berikutnya menunggu keputusan pengguna (mis. persetujuan prosedur NOT NULL WhatsApp, atau instruksi melanjutkan ke Final QA).