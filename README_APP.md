# DevMatrix Local MVP

Implementasi lokal ini mengikuti dokumen pendukung DevMatrix MVP:

- API base path: `/api/v1`
- Parser menghasilkan `ProjectSchema v1`, bukan kode bebas.
- Generator membaca schema final dan membuat ZIP starter Laravel secara deterministik.
- Storage lokal memakai `storage/database.json` dan `storage/generated`.
- Schema editor mendukung roles, entities, fields, relationships, permission matrix, raw JSON, validasi, dan export JSON.
- Database designer visual mendukung drag/drop tabel dan tarik relasi antar entity memakai kursor.
- Database designer dibuka sebagai popup lebar agar area drag/drop lebih lega.
- AI template customizer lokal v3 membantu menyesuaikan template, role, entity, fitur, audience, opsi teknologi, security checklist, UI blueprint, frontend, testing matrix, dan release plan.
- Admin Console terpisah membantu mengelola member, membership, trial, invoice, pembayaran, konfirmasi payment lokal, plan, status akun, dan usage beta.
- UI Builder menyediakan 100+ komponen awal dari header sampai footer untuk menyusun blueprint tampilan.
- Katalog aplikasi awal diperluas menjadi 24 use case industri, dari sekolah, POS, klinik, finance, hotel, LMS, helpdesk, logistics, sampai manufacturing.
- Flow member dan admin dipisahkan supaya workspace user tidak bercampur dengan operasi admin.
- Panel `Beta status` sudah dikunci agar tidak keluar halaman di desktop maupun mobile.
- Loading overlay, skeleton shimmer, dan micro-interaction tombol ditambahkan untuk proses login, parse, generate, billing, dan deploy.
- Dark mode diaudit ulang untuk landing, member dashboard, admin dashboard, UI builder, database designer, billing, dan right panel.
- Generator Laravel membuat auth Sanctum, RBAC sederhana, model, migration, controller, request, resource, OpenAPI, seeder, config minimal, dan test skeleton.
- Generator frontend membuat starter React/Vite, UI blueprint JSON, styles, dan README frontend.
- Generator juga menulis `docs/technology-profile.md` sesuai pilihan frontend/UI/auth/docs.
- Launch Center menyediakan one-click preview, XAMPP local deploy, local package, dan handoff Docker/Vercel/Cloudflare/VPS.
- DevMatrix Pay Local menyediakan checkout membership dan simulasi payment gateway untuk testing XAMPP.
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

## Deploy Railway

Repo ini sudah memiliki `Dockerfile` dan `railway.json`. Railway akan memakai Dockerfile di root repo, lalu aplikasi mendengar pada `0.0.0.0:${PORT:-8080}` melalui `router.php`.

Checklist sebelum deploy:

```bash
npm run build:css
node --check assets/app.js
php tests/release_check.php
```

Di Railway, hubungkan repo GitHub, buat service dari repo ini, pastikan domain publik digenerate, lalu set variable penting seperti `DMX_ADMIN_LOGIN_CODE`, `DMX_CORS_ORIGIN`, dan limit beta bila ingin mengubah default.

## Status pengembangan

Prototype lokal ini sekarang berada di 100% untuk launch/test lokal di XAMPP dan sekitar 82% menuju production cloud penuh:

- Happy path utama sudah berjalan end-to-end.
- Schema editor sudah cukup lengkap untuk beta internal.
- Landing page, dark/light animation, AI local v3, database designer popup, UI builder, frontend generator, dan admin console MFA sudah bisa dicoba.
- 10 golden cases lulus smoke test.
- Output Laravel sudah jauh lebih lengkap, tapi belum menggantikan full Laravel installer.
- Sisa production cloud utama: integrasi LLM provider sungguhan, queue Redis, database platform production, object storage, CI/CD, payment gateway eksternal, monitoring cloud, dan test generated app sampai `composer install`, `migrate`, `route:list`.

Lihat rincian terbaru di `100_PERCENT_XAMPP_LAUNCH_STATUS.md`, audit alur di `FLOW_AUDIT_ADMIN_MEMBER_SEPARATION.md`, roadmap industri di `INDUSTRY_TECH_ROADMAP_2026.md`, dan riwayat soft release di `SOFT_RELEASE_PROGRESS.md`.
