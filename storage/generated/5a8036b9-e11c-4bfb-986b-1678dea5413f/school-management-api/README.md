# School Management API

Generated Laravel REST API starter by DevMatrix.

## Technology profile
laravel13 / none / tailwind_daisyui / sanctum_token

Detail pilihan teknologi tersedia di docs/technology-profile.md.

## Setup lokal
1. composer install
2. cp .env.example .env
3. php artisan key:generate
4. set DB config
5. php artisan migrate --seed
6. php artisan serve
7. buka docs/openapi.yaml dengan Swagger UI

## Akun awal
- Email: admin@example.com
- Password: password123

## Batasan MVP
Starter ini berisi auth Sanctum, RBAC sederhana, migration, model, CRUD controller,
request validation, resource response, route API, seeder, dan OpenAPI draft.
Review business logic khusus tetap diperlukan sebelum production.