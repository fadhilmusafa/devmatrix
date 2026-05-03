# DevMatrix - Progress Menuju Soft Release User Luar

Status ini memakai dokumen pendukung yang sudah disiapkan sebagai acuan. Target pada tahap ini adalah **private beta / soft release terbatas** untuk user luar yang benar-benar mencoba generate backend, bukan production publik penuh.

## Ringkasan Kesiapan

| Target | Kesiapan Saat Ini |
|---|---:|
| Demo lokal | 90% |
| Internal alpha | 82% |
| Soft release user luar terbatas | 72% |
| Public beta luas | 52% |
| Production MVP penuh | 42% |

## Progress Berdasarkan Dokumen Acuan

| Dokumen | Status | Progress | Catatan |
|---|---|---:|---|
| `00_ANALISIS_PRD_DAN_REKOMENDASI.md` | MVP flow utama berjalan | 72% | Scope CRUD Laravel starter sudah terwujud. Sisa besar: parser LLM sungguhan dan hardening production. |
| `01_TECHNICAL_DESIGN_DOCUMENT.md` | Arsitektur lokal berjalan | 55% | Prinsip schema-first dan deterministic generator sudah jalan. Belum Next.js/NestJS/PostgreSQL/Redis/Object Storage. |
| `02_DATA_MODEL_DAN_ERD_SPEC.md` | Data platform lokal tersedia | 58% | `users`, `projects`, `project_schemas`, `generations`, usage, audit, feedback tersimpan di JSON dengan file lock. Belum DB relasional production. |
| `03_API_CONTRACT_SPEC.md` | Mayoritas endpoint MVP ada | 78% | Auth, project, parse, schema, generate, files, download, usage, feedback, health/meta sudah ada. |
| `04_AI_PARSER_SPEC.md` | Parser aman tapi belum LLM | 58% | Output tetap `ProjectSchema v1`, validasi dan golden cases jalan. Masih deterministic template, belum structured output AI provider. |
| `05_LARAVEL_CODE_GENERATOR_SPEC.md` | Generator Laravel kuat untuk beta | 74% | Auth, RBAC, CRUD, migration, seeder, OpenAPI, README, test skeleton, config minimal sudah dibuat. Belum smoke test `composer install/migrate/route:list` otomatis. |
| `06_SPRINT_BACKLOG_12_MINGGU.md` | Backlog minggu 1-10 sebagian besar diprototype | 63% | Fondasi, project, prompt, parser, schema editor, generator sudah ada. Export/docs sebagian ada. Beta ops belum lengkap. |
| `07_QA_TEST_PLAN_DAN_GOLDEN_CASES.md` | Golden cases hijau | 68% | 10 golden cases lulus, generated PHP lint otomatis. Belum generated app full runtime smoke test. |
| `08_UX_FLOW_DAN_SCREEN_SPEC.md` | UX happy path dan auth beta ada | 80% | Register/login, dashboard, create, schema review, permission matrix, generation result, feedback berjalan. |
| `09_DEVOPS_SECURITY_OBSERVABILITY_RUNBOOK.md` | Hardening awal | 38% | Health endpoint, rate limit sederhana, audit event, no directory index, session expiry, file lock. Belum CI/CD, monitoring, queue worker, object storage. |
| `10_DEVELOPER_ONBOARDING_DAN_WORKFLOW.md` | Onboarding lokal cukup | 62% | `README_APP.md`, status docs, smoke test, fixture golden cases tersedia. Belum repo monorepo production. |
| `project-schema-v1.schema.json` | Kontrak schema dipakai | 82% | Validator dan normalizer mengikuti schema v1. Belum memakai library JSON Schema formal sepenuhnya. |

## Yang Baru Ditambahkan Untuk Soft Release

- Register/login UI untuk user luar. Auto-login demo dimatikan.
- Logout dari UI.
- API `GET /api/v1/health` untuk pengecekan service.
- API `GET /api/v1/meta` untuk metadata private beta.
- Rate limit sederhana untuk register, login, parse, dan generate.
- Session expiry 30 hari.
- JSON storage memakai file lock agar lebih aman untuk tester kecil.
- Header keamanan dasar dan directory listing dimatikan.
- Schema editor tetap lengkap: roles, entities, fields, relationships, permission matrix, raw JSON, check schema, export JSON.

## Batasan Soft Release

- Cocok untuk 5-20 tester awal pada environment terkontrol.
- Jangan dipasarkan sebagai production-ready.
- ZIP Laravel adalah starter backend yang wajib direview developer.
- Parser belum memahami prompt bebas sebaik LLM karena masih template/golden-case based.
- Jika trafik meningkat, pindahkan storage JSON ke database dan generate ke queue.

## Gate Sebelum Mengundang Tester

- Jalankan `php tests/smoke.php`.
- Jalankan HTTP happy path: register -> create project -> parse -> validate -> generate -> download.
- Pastikan folder `storage/` writable.
- Pastikan URL publik memakai HTTPS jika di-host di luar lokal.
- Beri disclaimer private beta di komunikasi user.

