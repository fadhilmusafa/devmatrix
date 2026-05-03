# DevMatrix - Flow Audit dan Perapihan Alur

Tanggal: 2026-05-03

## Masalah yang Ditemukan

1. Admin Console masih memakai shell member, sehingga project list, usage panel, right panel, billing member, dan fitur admin terasa bercampur.
2. UI Builder berada di layout tiga kolom bersama sidebar dan right panel, sehingga library komponen dan blueprint mudah menumpuk di viewport sedang.
3. Katalog aplikasi terlalu sedikit untuk positioning produk sebagai generator banyak use case.
4. Halaman utama sudah punya dokumentasi, tetapi belum cukup eksplisit membedakan alur member dan alur admin.
5. Copy produk masih sesekali menyebut backend saja, padahal generator sudah menghasilkan backend dan frontend starter.

## Alur Member yang Dirapikan

1. Pilih aplikasi awal dari katalog industri.
2. Customize AI lokal untuk role, entity, fitur, teknologi, UI, API, data layer, dan deploy target.
3. Parse requirement menjadi ProjectSchema.
4. Review schema, permission, database designer, dan relasi.
5. Generate app backend Laravel plus frontend React/Vite.
6. Buka Launch Center untuk preview, deploy XAMPP local, local package, atau handoff external.
7. Download ZIP dan kirim feedback.

## Alur Admin yang Dipisahkan

1. Login admin memakai password plus kode keamanan.
2. Masuk ke Admin Console shell khusus, tanpa sidebar project member.
3. Kelola member, status akun, plan, trial, limit, harga, invoice, payment, dan refund simulasi.
4. Konfirmasi payment lokal dari dashboard admin.
5. Kembali ke Member Workspace hanya jika admin sengaja ingin menguji flow user.

## Perubahan Implementasi

- Admin mode kini memakai `admin-layout` dan `admin-main-panel` sendiri.
- Member sidebar tidak lagi menampilkan Admin Console.
- UI Builder memakai `builder-workspace`, tanpa right panel, dengan grid responsif dan teks yang tidak menumpuk.
- Landing page menambahkan bagian pemisahan area kerja Member/User dan Admin.
- Workspace member menampilkan flow guide lima langkah.
- Katalog aplikasi diperluas menjadi 24 template awal.
- AI lokal backend diperluas dengan domain knowledge untuk aplikasi tambahan.

## Referensi Teknis yang Dipakai

- Tailwind CSS v4: CSS-first, performa build, container queries, dan design tokens berbasis CSS variables.
- daisyUI 5: kompatibel Tailwind CSS 4 dan fokus pada package/CSS yang lebih kecil.
- shadcn/ui: pola komponen yang dimiliki oleh project, cocok untuk UI builder yang dapat dikustomisasi.
- Laravel 13 starter kits: auth modern, 2FA, rate limiting, dan variasi starter React/Vue/Svelte/Livewire.
- OpenAPI 3.2: kontrak API terbaru untuk dokumentasi dan integrasi.

## Release Gate Setelah Perapihan

- Lint PHP dan JS lulus.
- CSS build lulus.
- HTTP smoke lulus untuk auth, generate, billing, admin MFA, payment, deploy.
- Feature matrix lulus untuk role separation, katalog aplikasi, UI Builder, dark mode, dan deployment.
- Golden cases tetap lulus.
