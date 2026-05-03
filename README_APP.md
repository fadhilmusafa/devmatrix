# DevMatrix Local MVP

Implementasi lokal ini mengikuti dokumen pendukung DevMatrix MVP:

- API base path: `/api/v1`
- Parser menghasilkan `ProjectSchema v1`, bukan kode bebas.
- Generator membaca schema final dan membuat ZIP starter Laravel secara deterministik.
- Storage lokal memakai `storage/database.json` dan `storage/generated`.
- Schema editor mendukung roles, entities, fields, relationships, permission matrix, raw JSON, validasi, dan export JSON.
- Database designer visual mendukung drag/drop tabel dan tarik relasi antar entity memakai kursor.
- Database designer dibuka sebagai popup lebar agar area drag/drop lebih lega.
- AI template customizer lokal v2 membantu menyesuaikan template, role, entity, fitur, audience, opsi teknologi, security checklist, UI blueprint, dan release plan.
- Admin Console terpisah membantu mengelola member, membership, trial, pembayaran, plan, status akun, dan usage beta.
- UI Builder menyediakan 100+ komponen awal dari header sampai footer untuk menyusun blueprint tampilan.
- Generator Laravel membuat auth Sanctum, RBAC sederhana, model, migration, controller, request, resource, OpenAPI, seeder, config minimal, dan test skeleton.
- Generator frontend membuat starter React/Vite, UI blueprint JSON, styles, dan README frontend.
- Generator juga menulis `docs/technology-profile.md` sesuai pilihan frontend/UI/auth/docs.
- UI memakai build lokal Tailwind CSS v4 + daisyUI v5 di `assets/framework.css`.

## Jalankan

Jika memakai XAMPP Apache:

```bash
http://localhost/Dev%20Matrix/
```

Jika memakai PHP built-in server:

```bash
php -S 127.0.0.1:8099 router.php
```

Lalu buka:

```bash
http://127.0.0.1:8099/
```

## Akun demo

Untuk private beta, user masuk lewat form register/login di halaman awal. Akun demo lokal masih tersedia jika diperlukan untuk pengujian manual:

```text
demo@devmatrix.local
password123
```

## Verifikasi

```bash
npm install
npm run build:css
php -l api.php
php -l app/Services/LaravelGenerator.php
node --check assets/app.js
php tests/smoke.php
php tests/http_smoke.php
php tests/feature_matrix.php
php tests/release_check.php
```

`tests/smoke.php` menjalankan 10 golden cases, validasi schema, generate ZIP, cek file wajib, dan lint semua file PHP hasil generator.
`tests/http_smoke.php` menjalankan flow HTTP private beta saat server lokal aktif.
`tests/release_check.php` memeriksa asset framework, docs, storage, dan ekstensi runtime wajib.

Health check:

```bash
curl http://127.0.0.1:8099/api/v1/health
```

## Status pengembangan

Prototype lokal ini sekarang berada di 100% untuk launch/test lokal di XAMPP dan sekitar 82% menuju production cloud penuh:

- Happy path utama sudah berjalan end-to-end.
- Schema editor sudah cukup lengkap untuk beta internal.
- Landing page, dark/light animation, AI local v3, database designer popup, UI builder, frontend generator, dan admin console MFA sudah bisa dicoba.
- 10 golden cases lulus smoke test.
- Output Laravel sudah jauh lebih lengkap, tapi belum menggantikan full Laravel installer.
- Sisa production utama: integrasi LLM sungguhan, queue Redis, database platform production, object storage, CI/CD, billing, monitoring cloud, dan test generated app sampai `composer install`, `migrate`, `route:list`.

Lihat rincian terbaru di `100_PERCENT_XAMPP_LAUNCH_STATUS.md`, checkpoint 90% di `90_PERCENT_LAUNCH_PROGRESS.md`, roadmap industri di `INDUSTRY_TECH_ROADMAP_2026.md`, progres production MVP di `75_PERCENT_PRODUCTION_MVP_STATUS.md`, checkpoint 80% dokumen di `80_PERCENT_STATUS.md`, dan riwayat checkpoint sebelumnya di `SOFT_RELEASE_PROGRESS.md`.
