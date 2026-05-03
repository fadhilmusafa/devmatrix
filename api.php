<?php
declare(strict_types=1);

use DevMatrix\Services\LaravelGenerator;
use DevMatrix\Services\SchemaValidator;
use DevMatrix\Services\Store;
use DevMatrix\Services\TemplateParser;
use DevMatrix\Support\ApiResponse;

require __DIR__ . '/app/bootstrap.php';

header('Access-Control-Allow-Origin: ' . dmx_env('DMX_CORS_ORIGIN', '*'));
header('Access-Control-Allow-Headers: Authorization, Content-Type');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$store = new Store();
$validator = new SchemaValidator();
$parser = new TemplateParser($validator);
$generator = new LaravelGenerator();
$method = $_SERVER['REQUEST_METHOD'];
$body = dmx_read_json_body();
$path = dmx_request_path();
$segments = $path === '' ? [] : explode('/', $path);

try {
    if ($method === 'GET' && $path === 'health') {
        ApiResponse::success([
            'status' => 'ok',
            'app' => 'DevMatrix Local MVP',
            'version' => dmx_env('DMX_APP_VERSION', 'xampp-launch-1.0'),
            'time' => dmx_now(),
            'environment' => dmx_env('DMX_APP_ENV', 'local'),
            'storage_writable' => is_writable(DMX_STORAGE),
            'generated_writable' => is_writable(DMX_GENERATED),
            'checks' => readiness_checks(),
        ], 'OK');
    }

    if ($method === 'GET' && $path === 'readiness') {
        $checks = readiness_checks();
        $ready = !in_array(false, $checks, true);
        ApiResponse::success([
            'ready' => $ready,
            'checks' => $checks,
            'stage' => 'xampp_launch_ready_100_percent',
        ], $ready ? 'Ready' : 'Not ready');
    }

    if ($method === 'GET' && $path === 'meta') {
        ApiResponse::success([
            'app_name' => 'DevMatrix',
            'release_stage' => 'soft_release_candidate',
            'schema_version' => '1.0',
            'limits' => dmx_limits(),
            'features' => [
                'auth',
                'project_crud',
                'template_parser',
                'schema_editor',
                'schema_validation',
                'laravel_zip_generator',
                'local_ai_template_customizer',
                'database_designer',
                'admin_member_dashboard',
                'admin_console_membership_trial_payment',
                'ui_builder_component_library',
                'theme_animation',
                'download',
                'feedback',
            ],
        ], 'OK');
    }

    if ($method === 'POST' && $path === 'ai/customize-template') {
        enforce_public_rate_limit($store, 'ai_customize_attempt', 60, 3600, 'Terlalu banyak percobaan customize template. Coba lagi nanti.');
        $store->audit(null, 'ai_customize_attempt', 'ai', null);
        ApiResponse::success(customize_template_payload($body), 'Template berhasil dikustomisasi.');
    }

    if ($method === 'POST' && $path === 'auth/register') {
        enforce_public_rate_limit($store, 'register_attempt', dmx_int_env('DMX_RATE_REGISTER_PER_HOUR', 20), 3600, 'Terlalu banyak percobaan register. Coba lagi nanti.');
        $name = trim((string) ($body['name'] ?? ''));
        $email = strtolower(trim((string) ($body['email'] ?? '')));
        $password = (string) ($body['password'] ?? '');

        if (strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            ApiResponse::error('VALIDATION_ERROR', 'Input belum valid. Periksa nama, email, dan password.', [], 422);
        }
        if ($store->findBy('users', 'email', $email)) {
            ApiResponse::error('VALIDATION_ERROR', 'Email sudah terdaftar.', ['email' => 'duplicate'], 422);
        }
        $store->audit(null, 'register_attempt', 'auth', null, ['email_hash' => hash('sha256', $email)]);

        $user = $store->insert('users', [
            'id' => dmx_uuid(),
            'name' => $name,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_BCRYPT),
            'plan' => 'free',
            'is_admin' => false,
            'status' => 'active',
            'membership_status' => 'trial',
            'billing_status' => 'trialing',
            'trial_started_at' => dmx_now(),
            'trial_ends_at' => gmdate('c', time() + (60 * 60 * 24 * 14)),
            'next_billing_at' => null,
            'created_at' => dmx_now(),
            'updated_at' => dmx_now(),
        ]);
        $token = $store->createSession((string) $user['id']);
        $store->audit((string) $user['id'], 'user_registered', 'user', (string) $user['id']);

        ApiResponse::success(['user' => public_user($user), 'token' => $token], 'Registrasi berhasil.', 201);
    }

    if ($method === 'POST' && $path === 'auth/login') {
        enforce_public_rate_limit($store, 'login_attempt', dmx_int_env('DMX_RATE_LOGIN_PER_15_MIN', 30), 900, 'Terlalu banyak percobaan login. Coba lagi beberapa menit lagi.');
        $email = strtolower(trim((string) ($body['email'] ?? '')));
        $password = (string) ($body['password'] ?? '');
        $user = $store->findBy('users', 'email', $email);
        $store->audit($user['id'] ?? null, 'login_attempt', 'auth', null, ['email_hash' => hash('sha256', $email)]);

        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
            ApiResponse::error('UNAUTHORIZED', 'Email atau password salah.', [], 401);
        }
        if (($user['status'] ?? 'active') !== 'active') {
            ApiResponse::error('ACCOUNT_PAUSED', 'Akun ini sedang dipause oleh admin.', [], 403);
        }

        $token = $store->createSession((string) $user['id']);
        ApiResponse::success(['user' => public_user($user), 'token' => $token], 'Login berhasil.');
    }

    if ($method === 'POST' && $path === 'auth/admin-login') {
        enforce_public_rate_limit($store, 'admin_login_attempt', dmx_int_env('DMX_RATE_ADMIN_LOGIN_PER_15_MIN', 12), 900, 'Terlalu banyak percobaan login admin. Coba lagi beberapa menit lagi.');
        $email = strtolower(trim((string) ($body['email'] ?? '')));
        $password = (string) ($body['password'] ?? '');
        $adminCode = trim((string) ($body['admin_code'] ?? ''));
        $user = $store->findBy('users', 'email', $email);
        $store->audit($user['id'] ?? null, 'admin_login_attempt', 'auth', null, ['email_hash' => hash('sha256', $email)]);

        if (!$user || !password_verify($password, (string) $user['password_hash']) || empty($user['is_admin'])) {
            ApiResponse::error('UNAUTHORIZED', 'Email, password, atau akses admin salah.', [], 401);
        }
        if (($user['status'] ?? 'active') !== 'active') {
            ApiResponse::error('ACCOUNT_PAUSED', 'Akun admin ini sedang dipause.', [], 403);
        }
        if (!hash_equals((string) dmx_env('DMX_ADMIN_LOGIN_CODE', '246810'), $adminCode)) {
            ApiResponse::error('MFA_REQUIRED', 'Kode keamanan admin tidak valid.', [], 401);
        }

        $token = $store->createSession((string) $user['id'], [
            'admin_verified' => true,
            'auth_method' => 'password_plus_admin_code',
        ]);
        $user['admin_verified'] = true;
        $store->audit((string) $user['id'], 'admin_login_success', 'auth', null);
        ApiResponse::success(['user' => public_user($user), 'token' => $token], 'Login admin berhasil.');
    }

    $user = require_user($store);

    if ($method === 'POST' && $path === 'auth/logout') {
        $token = bearer_token();
        if ($token) {
            $store->deleteSession($token);
        }
        ApiResponse::success([], 'Logout berhasil.');
    }

    if ($method === 'GET' && $path === 'auth/me') {
        ApiResponse::success([
            'user' => public_user($user),
            'usage' => usage_payload($store, (string) $user['id']),
        ]);
    }

    if ($method === 'GET' && $path === 'usage/me') {
        ApiResponse::success(usage_payload($store, (string) $user['id']));
    }

    if ($method === 'GET' && $path === 'stats/me') {
        ApiResponse::success(user_stats_payload($store, (string) $user['id']), 'OK');
    }

    if ($method === 'GET' && $path === 'admin/members') {
        require_admin($user);
        ApiResponse::success(admin_members_payload($store), 'OK');
    }

    if (count($segments) === 3 && $segments[0] === 'admin' && $segments[1] === 'members' && $method === 'PATCH') {
        require_admin($user);
        $member = $store->find('users', $segments[2]);
        if (!$member) {
            ApiResponse::error('NOT_FOUND', 'Member tidak ditemukan.', [], 404);
        }

        $changes = ['updated_at' => dmx_now()];
        if (isset($body['plan']) && in_array($body['plan'], ['free', 'pro', 'team'], true)) {
            $changes['plan'] = $body['plan'];
        }
        if (isset($body['status']) && in_array($body['status'], ['active', 'paused'], true)) {
            $changes['status'] = $body['status'];
        }
        if (isset($body['membership_status']) && in_array($body['membership_status'], ['trial', 'active', 'past_due', 'cancelled'], true)) {
            $changes['membership_status'] = $body['membership_status'];
        }
        if (isset($body['billing_status']) && in_array($body['billing_status'], ['trialing', 'paid', 'pending', 'failed', 'manual_review'], true)) {
            $changes['billing_status'] = $body['billing_status'];
        }
        if (isset($body['trial_days'])) {
            $trialDays = max(0, min(90, (int) $body['trial_days']));
            $changes['trial_ends_at'] = gmdate('c', time() + (60 * 60 * 24 * $trialDays));
        }

        $updated = $store->update('users', (string) $member['id'], $changes);
        $store->audit((string) $user['id'], 'admin_member_updated', 'user', (string) $member['id'], $changes);
        ApiResponse::success(public_user($updated ?: $member), 'Member berhasil diperbarui.');
    }

    if (count($segments) === 3 && $segments[0] === 'admin' && $segments[1] === 'plans' && $method === 'PATCH') {
        require_admin($user);
        $plan = $store->find('membership_plans', $segments[2]);
        if (!$plan) {
            ApiResponse::error('NOT_FOUND', 'Plan membership tidak ditemukan.', [], 404);
        }

        $changes = [];
        if (array_key_exists('monthly_price', $body)) {
            $changes['monthly_price'] = $body['monthly_price'] === null || $body['monthly_price'] === '' ? null : max(0, (int) $body['monthly_price']);
        }
        foreach (['project_limit', 'parse_limit', 'generation_limit'] as $field) {
            if (isset($body[$field])) {
                $changes[$field] = max(0, min(100000, (int) $body[$field]));
            }
        }
        if (isset($body['status']) && in_array($body['status'], ['active', 'research', 'roadmap', 'paused'], true)) {
            $changes['status'] = $body['status'];
        }

        $updated = $store->update('membership_plans', (string) $plan['id'], $changes);
        $store->audit((string) $user['id'], 'admin_plan_updated', 'membership_plan', (string) $plan['id'], $changes);
        ApiResponse::success($updated ?: $plan, 'Plan membership berhasil diperbarui.');
    }

    if ($method === 'GET' && $path === 'projects') {
        $projects = array_map(fn (array $project): array => decorate_project($store, $project), $store->projectsForUser((string) $user['id']));
        ApiResponse::success(['items' => $projects, 'total' => count($projects), 'page' => 1, 'limit' => 50]);
    }

    if ($method === 'POST' && $path === 'projects') {
        $name = trim((string) ($body['name'] ?? ''));
        $database = (string) ($body['database_type'] ?? 'mysql');
        $prompt = trim((string) ($body['prompt'] ?? ''));

        if (strlen($name) < 3 || strlen($name) > 150) {
            ApiResponse::error('VALIDATION_ERROR', 'Nama project wajib 3-150 karakter.', ['name' => 'invalid'], 422);
        }
        if (!in_array($database, ['mysql', 'postgresql'], true)) {
            ApiResponse::error('VALIDATION_ERROR', 'Database target harus mysql atau postgresql.', ['database_type' => 'invalid'], 422);
        }
        $limits = dmx_limits();
        if ($store->activeProjectCount((string) $user['id']) >= $limits['projects']) {
            ApiResponse::error('PROJECT_LIMIT_EXCEEDED', 'Limit project gratis sudah tercapai.', ['limit' => $limits['projects']], 403);
        }

        $project = $store->insert('projects', [
            'id' => dmx_uuid(),
            'user_id' => $user['id'],
            'name' => $name,
            'description' => trim((string) ($body['description'] ?? '')),
            'framework' => 'laravel',
            'database_type' => $database,
            'technology_options' => normalize_technology_options((array) ($body['technology_options'] ?? [])),
            'ui_blueprint' => normalize_ui_blueprint((array) ($body['ui_blueprint'] ?? [])),
            'prompt' => $prompt,
            'status' => 'draft',
            'created_at' => dmx_now(),
            'updated_at' => dmx_now(),
        ]);
        $store->currentUsage((string) $user['id']);
        $store->audit((string) $user['id'], 'project_created', 'project', (string) $project['id']);

        ApiResponse::success(decorate_project($store, $project), 'Project berhasil dibuat.', 201);
    }

    if (count($segments) === 2 && $segments[0] === 'projects' && $method === 'GET') {
        $project = require_project($store, $user, $segments[1]);
        ApiResponse::success(project_detail($store, $project));
    }

    if (count($segments) === 2 && $segments[0] === 'projects' && $method === 'PATCH') {
        $project = require_project($store, $user, $segments[1]);
        $changes = ['updated_at' => dmx_now()];
        foreach (['name', 'description', 'prompt'] as $field) {
            if (array_key_exists($field, $body)) {
                $changes[$field] = trim((string) $body[$field]);
            }
        }
        if (array_key_exists('database_type', $body) && in_array($body['database_type'], ['mysql', 'postgresql'], true)) {
            $changes['database_type'] = $body['database_type'];
        }
        if (array_key_exists('technology_options', $body) && is_array($body['technology_options'])) {
            $changes['technology_options'] = normalize_technology_options($body['technology_options']);
        }
        if (array_key_exists('ui_blueprint', $body) && is_array($body['ui_blueprint'])) {
            $changes['ui_blueprint'] = normalize_ui_blueprint($body['ui_blueprint']);
        }

        $updated = $store->update('projects', (string) $project['id'], $changes);
        ApiResponse::success(project_detail($store, $updated ?: $project), 'Project berhasil diperbarui.');
    }

    if (count($segments) === 2 && $segments[0] === 'projects' && $method === 'DELETE') {
        $project = require_project($store, $user, $segments[1]);
        $store->update('projects', (string) $project['id'], ['deleted_at' => dmx_now(), 'updated_at' => dmx_now()]);
        ApiResponse::success([], 'Project berhasil dihapus.');
    }

    if (count($segments) === 3 && $segments[0] === 'projects' && $segments[2] === 'parse' && $method === 'POST') {
        $project = require_project($store, $user, $segments[1]);
        $prompt = trim((string) ($body['prompt'] ?? $project['prompt'] ?? ''));

        if (strlen($prompt) < 30) {
            ApiResponse::error('PROMPT_TOO_SHORT', 'Prompt terlalu pendek. Jelaskan role, data utama, dan fitur yang dibutuhkan.', [], 422);
        }

        $usage = usage_payload($store, (string) $user['id']);
        if ($usage['used']['parses'] >= $usage['limits']['parses']) {
            ApiResponse::error('USAGE_LIMIT_EXCEEDED', 'Limit parse bulan ini sudah habis.', [], 403);
        }
        enforce_user_rate_limit($store, (string) $user['id'], 'parse_attempt', dmx_int_env('DMX_RATE_PARSE_PER_HOUR', 10), 3600, 'Terlalu banyak percobaan parse. Coba lagi nanti.');
        $store->audit((string) $user['id'], 'parse_attempt', 'project', (string) $project['id']);

        $started = microtime(true);
        $result = $parser->parse($prompt, (string) $project['name'], (string) ($body['language'] ?? 'id'), (string) $project['database_type']);
        $result['schema']['assumptions'] = array_values(array_merge(
            $result['schema']['assumptions'] ?? [],
            technology_assumptions((array) ($project['technology_options'] ?? []))
        ));
        $result = $validator->validate($result['schema']);
        $latency = (int) ((microtime(true) - $started) * 1000);

        if (!$result['valid']) {
            $store->insert('ai_parse_logs', [
                'id' => dmx_uuid(),
                'user_id' => $user['id'],
                'project_id' => $project['id'],
                'prompt_hash' => hash('sha256', $prompt),
                'provider' => 'deterministic-template',
                'model' => 'devmatrix-local-parser-v1',
                'prompt_version' => 'v1',
                'status' => 'failed',
                'error_code' => 'AI_SCHEMA_INVALID',
                'latency_ms' => $latency,
                'created_at' => dmx_now(),
            ]);
            ApiResponse::error('AI_SCHEMA_INVALID', 'Hasil parsing belum valid. Coba gunakan template atau edit prompt.', $result['errors'], 422);
        }

        $schema = $store->insert('project_schemas', [
            'id' => dmx_uuid(),
            'project_id' => $project['id'],
            'schema_json' => $result['schema'],
            'schema_version' => '1.0',
            'version_number' => count($store->schemasForProject((string) $project['id'])) + 1,
            'source' => 'ai',
            'warnings' => $result['warnings'],
            'created_at' => dmx_now(),
        ]);
        $store->update('projects', (string) $project['id'], ['prompt' => $prompt, 'status' => 'parsed', 'updated_at' => dmx_now()]);
        $store->incrementUsage((string) $user['id'], 'ai_parse_count');
        $store->insert('ai_parse_logs', [
            'id' => dmx_uuid(),
            'user_id' => $user['id'],
            'project_id' => $project['id'],
            'prompt_hash' => hash('sha256', $prompt),
            'provider' => 'deterministic-template',
            'model' => 'devmatrix-local-parser-v1',
            'prompt_version' => 'v1',
            'status' => 'success',
            'error_code' => null,
            'latency_ms' => $latency,
            'created_at' => dmx_now(),
        ]);
        $store->audit((string) $user['id'], 'prompt_parsed', 'project_schema', (string) $schema['id'], ['project_id' => $project['id']]);

        ApiResponse::success([
            'schema_id' => $schema['id'],
            'schema_version' => '1.0',
            'version_number' => $schema['version_number'],
            'schema' => $schema['schema_json'],
            'warnings' => $schema['warnings'],
        ], 'Requirement berhasil diparse.');
    }

    if (count($segments) === 3 && $segments[0] === 'projects' && $segments[2] === 'schemas' && $method === 'GET') {
        $project = require_project($store, $user, $segments[1]);
        ApiResponse::success(['items' => $store->schemasForProject((string) $project['id'])]);
    }

    if (count($segments) === 4 && $segments[0] === 'projects' && $segments[2] === 'schemas' && $segments[3] === 'import' && $method === 'POST') {
        $project = require_project($store, $user, $segments[1]);
        $result = $validator->validate((array) ($body['schema'] ?? []));

        if (!$result['valid']) {
            ApiResponse::error('AI_SCHEMA_INVALID', 'Schema import belum valid.', [
                'errors' => $result['errors'],
                'warnings' => $result['warnings'],
            ], 422);
        }

        $schema = $store->insert('project_schemas', [
            'id' => dmx_uuid(),
            'project_id' => $project['id'],
            'schema_json' => $result['schema'],
            'schema_version' => '1.0',
            'version_number' => count($store->schemasForProject((string) $project['id'])) + 1,
            'source' => 'import',
            'change_note' => trim((string) ($body['change_note'] ?? 'Import schema JSON')),
            'warnings' => $result['warnings'],
            'created_at' => dmx_now(),
        ]);
        $store->update('projects', (string) $project['id'], ['status' => 'parsed', 'updated_at' => dmx_now()]);
        $store->audit((string) $user['id'], 'schema_imported', 'project_schema', (string) $schema['id'], ['project_id' => $project['id']]);

        ApiResponse::success($schema, 'Schema berhasil diimport.', 201);
    }

    if (count($segments) === 2 && $segments[0] === 'schemas' && $segments[1] === 'validate' && $method === 'POST') {
        ApiResponse::success(schema_validation_payload($validator, (array) ($body['schema'] ?? [])), 'Schema sudah dicek.');
    }

    if (count($segments) === 2 && $segments[0] === 'schemas' && $method === 'GET') {
        $schema = require_schema($store, $user, $segments[1]);
        ApiResponse::success($schema);
    }

    if (count($segments) === 3 && $segments[0] === 'schemas' && $segments[2] === 'validate' && $method === 'POST') {
        $schema = require_schema($store, $user, $segments[1]);
        ApiResponse::success(schema_validation_payload($validator, (array) $schema['schema_json']), 'Schema sudah dicek.');
    }

    if (count($segments) === 3 && $segments[0] === 'schemas' && $segments[2] === 'export' && $method === 'GET') {
        $schema = require_schema($store, $user, $segments[1]);
        ApiResponse::success([
            'filename' => 'devmatrix-schema-v' . $schema['version_number'] . '.json',
            'schema' => $schema['schema_json'],
        ], 'Schema siap diexport.');
    }

    if (count($segments) === 2 && $segments[0] === 'schemas' && $method === 'PUT') {
        $schema = require_schema($store, $user, $segments[1]);
        $project = require_project($store, $user, (string) $schema['project_id']);
        $result = $validator->validate((array) ($body['schema'] ?? []));

        if (!$result['valid']) {
            ApiResponse::error('AI_SCHEMA_INVALID', 'Schema belum valid. Periksa relasi, field, dan permission.', [
                'errors' => $result['errors'],
                'warnings' => $result['warnings'],
            ], 422);
        }

        $newSchema = $store->insert('project_schemas', [
            'id' => dmx_uuid(),
            'project_id' => $project['id'],
            'schema_json' => $result['schema'],
            'schema_version' => '1.0',
            'version_number' => count($store->schemasForProject((string) $project['id'])) + 1,
            'source' => 'manual',
            'change_note' => trim((string) ($body['change_note'] ?? 'Manual edit')),
            'warnings' => $result['warnings'],
            'created_at' => dmx_now(),
        ]);
        $store->update('projects', (string) $project['id'], ['status' => 'parsed', 'updated_at' => dmx_now()]);
        $store->audit((string) $user['id'], 'schema_edited', 'project_schema', (string) $newSchema['id'], ['project_id' => $project['id']]);

        ApiResponse::success($newSchema, 'Schema berhasil disimpan.');
    }

    if (count($segments) === 3 && $segments[0] === 'projects' && $segments[2] === 'generate' && $method === 'POST') {
        $project = require_project($store, $user, $segments[1]);
        $usage = usage_payload($store, (string) $user['id']);
        if ($usage['used']['generations'] >= $usage['limits']['generations']) {
            ApiResponse::error('GENERATION_LIMIT_EXCEEDED', 'Limit generate bulan ini sudah habis.', [], 403);
        }
        enforce_user_rate_limit($store, (string) $user['id'], 'generation_attempt', dmx_int_env('DMX_RATE_GENERATE_PER_HOUR', 8), 3600, 'Terlalu banyak percobaan generate. Coba lagi nanti.');
        $store->audit((string) $user['id'], 'generation_attempt', 'project', (string) $project['id']);

        $schema = !empty($body['schema_id'])
            ? require_schema($store, $user, (string) $body['schema_id'])
            : $store->latestSchemaForProject((string) $project['id']);

        if (!$schema || ($schema['project_id'] ?? null) !== $project['id']) {
            ApiResponse::error('VALIDATION_ERROR', 'Schema project belum tersedia.', [], 422);
        }

        $validation = $validator->validate((array) $schema['schema_json']);
        if (!$validation['valid']) {
            ApiResponse::error('AI_SCHEMA_INVALID', 'Schema belum valid, generate ditahan sampai error diperbaiki.', [
                'errors' => $validation['errors'],
                'warnings' => $validation['warnings'],
            ], 422);
        }

        $generation = $store->insert('generations', [
            'id' => dmx_uuid(),
            'project_id' => $project['id'],
            'schema_id' => $schema['id'],
            'status' => 'processing',
            'progress' => 20,
            'current_step' => 'Menyiapkan Laravel project',
            'zip_file_path' => null,
            'error_code' => null,
            'error_message' => null,
            'duration_ms' => null,
            'generated_at' => null,
            'created_at' => dmx_now(),
        ]);
        $store->update('projects', (string) $project['id'], ['status' => 'processing', 'updated_at' => dmx_now()]);
        $store->audit((string) $user['id'], 'generation_started', 'generation', (string) $generation['id']);

        $started = microtime(true);
        try {
            $generationSchema = (array) $validation['schema'];
            $generationSchema['ui_blueprint'] = normalize_ui_blueprint((array) ($project['ui_blueprint'] ?? []));
            $generationSchema['project_technology_options'] = normalize_technology_options((array) ($project['technology_options'] ?? []));
            $output = $generator->generate($generationSchema, (string) $generation['id']);
            $duration = (int) ((microtime(true) - $started) * 1000);
            $generation = $store->update('generations', (string) $generation['id'], [
                'status' => 'done',
                'progress' => 100,
                'current_step' => 'ZIP siap diunduh',
                'zip_file_path' => $output['zip_path'],
                'folder_path' => $output['folder_path'],
                'file_count' => $output['file_count'],
                'tree' => $output['tree'],
                'previews' => $output['previews'],
                'duration_ms' => $duration,
                'generated_at' => dmx_now(),
            ]);
            $store->update('projects', (string) $project['id'], ['status' => 'ready', 'updated_at' => dmx_now()]);
            $store->incrementUsage((string) $user['id'], 'generation_count');
            $store->audit((string) $user['id'], 'generation_done', 'generation', (string) $generation['id']);
        } catch (Throwable $throwable) {
            $generation = $store->update('generations', (string) $generation['id'], [
                'status' => 'failed',
                'progress' => 100,
                'current_step' => 'Generate gagal',
                'error_code' => 'GENERATION_FAILED',
                'error_message' => $throwable->getMessage(),
                'duration_ms' => (int) ((microtime(true) - $started) * 1000),
                'generated_at' => dmx_now(),
            ]);
            $store->update('projects', (string) $project['id'], ['status' => 'failed', 'updated_at' => dmx_now()]);
            $store->audit((string) $user['id'], 'generation_failed', 'generation', (string) $generation['id']);
            ApiResponse::error('GENERATION_FAILED', 'Generate backend gagal. Periksa schema dan coba lagi.', ['message' => $throwable->getMessage()], 500);
        }

        ApiResponse::success([
            'generation_id' => $generation['id'],
            'status' => $generation['status'],
            'progress' => $generation['progress'],
        ], 'Generation selesai.', 201);
    }

    if (count($segments) === 2 && $segments[0] === 'generations' && $method === 'GET') {
        $generation = require_generation($store, $user, $segments[1]);
        ApiResponse::success($generation);
    }

    if (count($segments) === 3 && $segments[0] === 'generations' && $segments[2] === 'files' && $method === 'GET') {
        $generation = require_generation($store, $user, $segments[1]);
        if (($generation['status'] ?? null) !== 'done') {
            ApiResponse::error('DOWNLOAD_NOT_READY', 'File belum siap diunduh.', [], 409);
        }
        ApiResponse::success([
            'tree' => $generation['tree'] ?? [],
            'previews' => $generation['previews'] ?? [],
        ]);
    }

    if (count($segments) === 3 && $segments[0] === 'generations' && $segments[2] === 'download' && $method === 'GET') {
        $generation = require_generation($store, $user, $segments[1]);
        if (($generation['status'] ?? null) !== 'done' || empty($generation['zip_file_path']) || !is_file((string) $generation['zip_file_path'])) {
            ApiResponse::error('DOWNLOAD_NOT_READY', 'File belum siap diunduh.', [], 409);
        }

        $store->incrementUsage((string) $user['id'], 'download_count');
        $store->insert('download_logs', [
            'id' => dmx_uuid(),
            'generation_id' => $generation['id'],
            'user_id' => $user['id'],
            'ip_hash' => hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'local'),
            'downloaded_at' => dmx_now(),
        ]);
        $store->audit((string) $user['id'], 'zip_downloaded', 'generation', (string) $generation['id']);

        $zipPath = (string) $generation['zip_file_path'];
        header('Content-Type: application/zip');
        header('Content-Length: ' . filesize($zipPath));
        header('Content-Disposition: attachment; filename="' . basename($zipPath) . '"');
        readfile($zipPath);
        exit;
    }

    if ($method === 'POST' && $path === 'feedback') {
        $feedback = $store->insert('feedback', [
            'id' => dmx_uuid(),
            'user_id' => $user['id'],
            'type' => (string) ($body['type'] ?? 'beta_feedback'),
            'rating' => (int) ($body['rating'] ?? 0),
            'message' => trim((string) ($body['message'] ?? '')),
            'project_id' => $body['project_id'] ?? null,
            'generation_id' => $body['generation_id'] ?? null,
            'created_at' => dmx_now(),
        ]);
        $store->audit((string) $user['id'], 'beta_feedback_submitted', 'feedback', (string) $feedback['id']);
        ApiResponse::success($feedback, 'Feedback berhasil dikirim.', 201);
    }

    ApiResponse::error('NOT_FOUND', 'Endpoint tidak ditemukan.', ['path' => $path], 404);
} catch (Throwable $throwable) {
    ApiResponse::error('SERVER_ERROR', 'Terjadi kesalahan pada server lokal DevMatrix.', [
        'message' => $throwable->getMessage(),
    ], 500);
}

function dmx_request_path(): string
{
    if (isset($_GET['path'])) {
        return trim((string) $_GET['path'], '/');
    }

    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $uri = trim($uri, '/');

    if (str_starts_with($uri, 'api/v1/')) {
        return substr($uri, strlen('api/v1/'));
    }
    if ($uri === 'api/v1') {
        return '';
    }

    return $uri;
}

function bearer_token(): ?string
{
    if (!empty($_GET['token'])) {
        return (string) $_GET['token'];
    }

    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (!$header && function_exists('getallheaders')) {
        $headers = getallheaders();
        $header = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    }

    if (preg_match('/Bearer\s+(.+)/i', (string) $header, $match)) {
        return trim($match[1]);
    }

    return null;
}

function require_user(Store $store): array
{
    $user = $store->userByToken(bearer_token());
    if (!$user) {
        ApiResponse::error('UNAUTHORIZED', 'Sesi Anda berakhir. Silakan login kembali.', [], 401);
    }
    if (($user['status'] ?? 'active') !== 'active') {
        ApiResponse::error('ACCOUNT_PAUSED', 'Akun ini sedang dipause oleh admin.', [], 403);
    }

    return $user;
}

function enforce_public_rate_limit(Store $store, string $eventName, int $maxAttempts, int $windowSeconds, string $message): void
{
    $count = $store->countRecentAudit(null, $eventName, $windowSeconds);
    if ($count >= $maxAttempts) {
        ApiResponse::error('RATE_LIMITED', $message, [
            'limit' => $maxAttempts,
            'window_seconds' => $windowSeconds,
        ], 429);
    }
}

function enforce_user_rate_limit(Store $store, string $userId, string $eventName, int $maxAttempts, int $windowSeconds, string $message): void
{
    $count = $store->countRecentAudit($userId, $eventName, $windowSeconds);
    if ($count >= $maxAttempts) {
        ApiResponse::error('RATE_LIMITED', $message, [
            'limit' => $maxAttempts,
            'window_seconds' => $windowSeconds,
        ], 429);
    }
}

function public_user(array $user): array
{
    return [
        'id' => $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'plan' => $user['plan'] ?? 'free',
        'status' => $user['status'] ?? 'active',
        'is_admin' => (bool) ($user['is_admin'] ?? false),
        'admin_verified' => (bool) ($user['admin_verified'] ?? false),
        'membership_status' => $user['membership_status'] ?? 'trial',
        'billing_status' => $user['billing_status'] ?? 'trialing',
        'trial_ends_at' => $user['trial_ends_at'] ?? null,
        'next_billing_at' => $user['next_billing_at'] ?? null,
    ];
}

function require_admin(array $user): void
{
    if (empty($user['is_admin']) || empty($user['admin_verified'])) {
        ApiResponse::error('FORBIDDEN', 'Gunakan login admin khusus dan kode keamanan untuk mengakses Admin Console.', [], 403);
    }
}

function usage_payload(Store $store, string $userId): array
{
    $usage = $store->currentUsage($userId);
    $usedProjects = $store->activeProjectCount($userId);
    $limits = dmx_limits();

    return [
        'plan' => 'free',
        'period_start' => $usage['period_start'],
        'period_end' => $usage['period_end'],
        'limits' => $limits,
        'used' => [
            'projects' => $usedProjects,
            'generations' => (int) ($usage['generation_count'] ?? 0),
            'parses' => (int) ($usage['ai_parse_count'] ?? 0),
            'downloads' => (int) ($usage['download_count'] ?? 0),
        ],
    ];
}

function dmx_limits(): array
{
    return [
        'projects' => dmx_int_env('DMX_LIMIT_PROJECTS', 3),
        'generations' => dmx_int_env('DMX_LIMIT_GENERATIONS', 5),
        'parses' => dmx_int_env('DMX_LIMIT_PARSES', 5),
    ];
}

function readiness_checks(): array
{
    return [
        'storage_directory_exists' => is_dir(DMX_STORAGE),
        'storage_writable' => is_writable(DMX_STORAGE),
        'generated_directory_exists' => is_dir(DMX_GENERATED),
        'generated_writable' => is_writable(DMX_GENERATED),
        'project_schema_contract_exists' => is_file(DMX_ROOT . '/project-schema-v1.schema.json'),
        'golden_cases_fixture_exists' => is_file(DMX_ROOT . '/fixtures/golden-cases/golden-cases.json'),
        'platform_docs_exist' => is_file(DMX_ROOT . '/docs/platform-openapi.yaml'),
    ];
}

function normalize_technology_options(array $input): array
{
    $allowedBackend = ['laravel12', 'laravel13', 'node_nestjs', 'express', 'fastapi', 'django_ninja', 'go_fiber', 'spring_boot', 'aspnet_core'];
    $allowedFrontend = ['none', 'blade', 'livewire', 'inertia_react', 'inertia_vue', 'vue', 'react', 'nextjs', 'nuxt', 'sveltekit', 'astro', 'angular', 'solidstart', 'remix'];
    $allowedUi = ['tailwind_daisyui', 'tailwind_shadcn', 'tailwind_flux', 'radix', 'headless_ui', 'material_ui', 'chakra', 'ant_design', 'bootstrap', 'api_only'];
    $allowedAuth = ['sanctum_token', 'sanctum_spa', 'passport_oauth', 'jwt', 'socialite', 'workos_authkit', 'passkeys_ready'];
    $allowedDocs = ['openapi_yaml', 'openapi_31', 'openapi_32', 'openapi_yaml_postman', 'asyncapi', 'graphql_schema'];
    $allowedApi = ['rest_openapi', 'json_api', 'graphql', 'trpc', 'grpc', 'webhooks'];
    $allowedData = ['mysql', 'postgresql', 'sqlite', 'mongodb', 'redis_cache', 'meilisearch', 'pgvector'];
    $allowedDeploy = ['local_zip', 'docker', 'laravel_cloud', 'vercel', 'cloudflare_pages', 'railway', 'flyio', 'vps'];
    $allowedAi = ['local_rules', 'rag_ready', 'vector_search', 'tool_agents', 'none'];
    $backend = (string) ($input['backend_framework'] ?? 'laravel');
    $frontend = (string) ($input['frontend_preset'] ?? 'none');
    $ui = (string) ($input['ui_preset'] ?? 'tailwind_daisyui');
    $auth = (string) ($input['auth_preset'] ?? 'sanctum_token');
    $docs = (string) ($input['docs_preset'] ?? 'openapi_yaml');
    $apiStyle = (string) ($input['api_style'] ?? 'rest_openapi');
    $dataLayer = (string) ($input['data_layer'] ?? 'mysql');
    $deployment = (string) ($input['deployment_preset'] ?? 'local_zip');
    $aiPreset = (string) ($input['ai_preset'] ?? 'local_rules');

    if ($backend === 'laravel') {
        $backend = 'laravel13';
    }

    return [
        'backend_framework' => in_array($backend, $allowedBackend, true) ? $backend : 'laravel13',
        'frontend_preset' => in_array($frontend, $allowedFrontend, true) ? $frontend : 'none',
        'ui_preset' => in_array($ui, $allowedUi, true) ? $ui : 'tailwind_daisyui',
        'auth_preset' => in_array($auth, $allowedAuth, true) ? $auth : 'sanctum_token',
        'docs_preset' => in_array($docs, $allowedDocs, true) ? $docs : 'openapi_yaml',
        'api_style' => in_array($apiStyle, $allowedApi, true) ? $apiStyle : 'rest_openapi',
        'data_layer' => in_array($dataLayer, $allowedData, true) ? $dataLayer : 'mysql',
        'deployment_preset' => in_array($deployment, $allowedDeploy, true) ? $deployment : 'local_zip',
        'ai_preset' => in_array($aiPreset, $allowedAi, true) ? $aiPreset : 'local_rules',
        'include_admin_starter' => (bool) ($input['include_admin_starter'] ?? true),
        'include_api_tests' => (bool) ($input['include_api_tests'] ?? true),
        'include_ui_builder' => (bool) ($input['include_ui_builder'] ?? true),
        'include_observability' => (bool) ($input['include_observability'] ?? true),
        'include_queue' => (bool) ($input['include_queue'] ?? false),
        'include_multi_tenant' => (bool) ($input['include_multi_tenant'] ?? false),
    ];
}

function normalize_ui_blueprint(array $items): array
{
    $normalized = [];
    foreach (array_slice($items, 0, 120) as $item) {
        if (!is_array($item)) {
            continue;
        }
        $name = trim((string) ($item['name'] ?? ''));
        $category = dmx_normalize_snake((string) ($item['category'] ?? 'component'));
        if ($name === '') {
            continue;
        }
        $normalized[] = [
            'id' => dmx_normalize_snake((string) ($item['id'] ?? $category . '_' . $name)),
            'category' => $category ?: 'component',
            'name' => substr($name, 0, 80),
            'description' => substr(trim((string) ($item['description'] ?? 'Generated UI component.')), 0, 180),
        ];
    }

    return $normalized;
}

function technology_assumptions(array $options): array
{
    $options = normalize_technology_options($options);

    return [
        'Technology options: backend=' . $options['backend_framework']
        . ', frontend=' . $options['frontend_preset']
        . ', ui=' . $options['ui_preset']
        . ', auth=' . $options['auth_preset']
        . ', docs=' . $options['docs_preset']
        . ', api=' . $options['api_style']
        . ', data=' . $options['data_layer']
        . ', deploy=' . $options['deployment_preset']
        . ', ai=' . $options['ai_preset'] . '.',
        $options['include_admin_starter'] ? 'Generated project should include admin starter notes.' : 'Generated project does not include admin starter notes.',
        $options['include_api_tests'] ? 'Generated project should include API test skeletons.' : 'Generated project may skip API test skeletons.',
        $options['include_ui_builder'] ? 'Generated project should include UI builder handoff notes.' : 'Generated project may skip UI builder handoff notes.',
        $options['include_observability'] ? 'Generated project should include observability checklist.' : 'Generated project may skip observability checklist.',
        $options['include_queue'] ? 'Generated project should include queue and background job notes.' : 'Generated project may stay synchronous for MVP.',
        $options['include_multi_tenant'] ? 'Generated project should include multi-tenant architecture notes.' : 'Generated project can stay single-tenant.',
    ];
}

function customize_template_payload(array $body): array
{
    $template = dmx_normalize_snake((string) ($body['template'] ?? 'custom'));
    $appName = trim((string) ($body['app_name'] ?? 'Custom Laravel API'));
    $audience = trim((string) ($body['audience'] ?? 'developer'));
    $roles = array_values(array_filter(array_map('dmx_normalize_snake', (array) ($body['roles'] ?? []))));
    $entities = array_values(array_filter(array_map('dmx_normalize_snake', (array) ($body['entities'] ?? []))));
    $features = array_values(array_filter(array_map(static fn ($value): string => trim((string) $value), (array) ($body['features'] ?? []))));
    $technology = normalize_technology_options((array) ($body['technology_options'] ?? []));
    $blueprint = local_ai_blueprint($template, $audience, $features, $technology);

    if (!$roles) {
        $roles = $blueprint['roles'] ?: match ($template) {
            'pos' => ['owner', 'kasir'],
            'school' => ['admin', 'guru', 'wali_kelas', 'siswa'],
            'clinic' => ['admin', 'dokter', 'pasien'],
            'inventory' => ['admin', 'staff'],
            default => ['admin', 'user'],
        };
    }

    if (!$entities) {
        $entities = $blueprint['entities'] ?: match ($template) {
            'pos' => ['products', 'categories', 'transactions', 'transaction_items', 'payments'],
            'school' => ['students', 'teachers', 'classes', 'subjects', 'grades'],
            'clinic' => ['patients', 'doctors', 'appointments', 'medical_records'],
            'inventory' => ['products', 'suppliers', 'stocks', 'stock_movements'],
            default => ['items', 'categories'],
        };
    }

    $features = array_values(array_unique(array_merge($features, $blueprint['features'])));

    $featureText = $features ? implode(', ', $features) : 'CRUD API, validasi request, role-based access, dan dokumentasi OpenAPI';
    $prompt = "Buat backend API Laravel untuk {$appName}. Target pengguna: {$audience}. "
        . 'Role: ' . implode(', ', $roles) . '. '
        . 'Entity utama: ' . implode(', ', $entities) . '. '
        . "Fitur: {$featureText}. "
        . 'Preferensi teknologi: frontend ' . $technology['frontend_preset']
        . ', UI ' . $technology['ui_preset']
        . ', auth ' . $technology['auth_preset']
        . ', docs ' . $technology['docs_preset']
        . ', API style ' . $technology['api_style']
        . ', data layer ' . $technology['data_layer']
        . ', deployment ' . $technology['deployment_preset']
        . ', AI preset ' . $technology['ai_preset'] . '. '
        . 'Tambahkan perhatian untuk keamanan, observability, UX builder, dan readiness soft release. '
        . 'Pastikan output tetap starter backend yang mudah dikembangkan developer.';

    return [
        'prompt' => $prompt,
        'roles' => $roles,
        'entities' => $entities,
        'features' => $features,
        'technology_options' => $technology,
        'architecture_recommendations' => $blueprint['architecture_recommendations'],
        'security_checklist' => $blueprint['security_checklist'],
        'api_recommendations' => $blueprint['api_recommendations'],
        'ui_blueprint' => $blueprint['ui_blueprint'],
        'domain' => $blueprint['domain'],
        'sample_data' => $blueprint['sample_data'],
        'frontend_customization' => $blueprint['frontend_customization'],
        'testing_matrix' => $blueprint['testing_matrix'],
        'release_plan' => $blueprint['release_plan'],
        'ai_engine' => 'devmatrix-local-autonomous-blueprint-v3',
        'notes' => [
            'Sistem ini rule-based lokal, deterministic, dan tidak menjalankan instruksi bebas dari user.',
            'AI lokal memperkaya prompt dengan blueprint industri, security, API, UI, dan release plan sebelum validator berjalan.',
            'Prompt hasil customizer tetap melewati ProjectSchema validator sebelum generate.',
        ],
    ];
}

function local_ai_blueprint(string $template, string $audience, array $features, array $technology): array
{
    $text = strtolower($template . ' ' . $audience . ' ' . implode(' ', $features));
    $domainKnowledge = [
        'pos' => [
            'keywords' => ['pos', 'retail', 'kasir', 'toko', 'penjualan'],
            'roles' => ['owner', 'manager', 'kasir'],
            'entities' => ['products', 'categories', 'customers', 'transactions', 'transaction_items', 'payments', 'stock_adjustments'],
            'features' => ['stok minimum', 'laporan penjualan harian', 'refund tracking', 'barcode lookup'],
            'samples' => ['Produk Kopi 250g', 'Transaksi tunai', 'Pembayaran QRIS'],
        ],
        'school' => [
            'keywords' => ['sekolah', 'school', 'student', 'siswa', 'guru'],
            'roles' => ['admin', 'guru', 'wali_kelas', 'siswa', 'orang_tua'],
            'entities' => ['students', 'teachers', 'classes', 'subjects', 'grades', 'attendance_records', 'report_cards'],
            'features' => ['rekap nilai', 'presensi', 'akses wali murid', 'rapor digital'],
            'samples' => ['Siswa kelas 7A', 'Nilai Matematika', 'Presensi harian'],
        ],
        'clinic' => [
            'keywords' => ['klinik', 'clinic', 'health', 'dokter', 'pasien'],
            'roles' => ['admin', 'dokter', 'perawat', 'pasien'],
            'entities' => ['patients', 'doctors', 'appointments', 'medical_records', 'prescriptions', 'invoices'],
            'features' => ['jadwal appointment', 'riwayat medis', 'privacy notes', 'resep digital'],
            'samples' => ['Appointment umum', 'Rekam medis pasien', 'Invoice konsultasi'],
        ],
        'inventory' => [
            'keywords' => ['inventory', 'gudang', 'warehouse', 'stok', 'supplier'],
            'roles' => ['admin', 'warehouse_manager', 'staff'],
            'entities' => ['products', 'suppliers', 'warehouses', 'stocks', 'stock_movements', 'purchase_orders'],
            'features' => ['multi gudang', 'stok masuk keluar', 'supplier performance', 'reorder point'],
            'samples' => ['Stok gudang utama', 'Purchase order', 'Pergerakan stok keluar'],
        ],
        'booking' => [
            'keywords' => ['booking', 'reservasi', 'jadwal', 'lapangan', 'appointment'],
            'roles' => ['admin', 'operator', 'customer'],
            'entities' => ['venues', 'schedules', 'bookings', 'customers', 'payments', 'availability_blocks'],
            'features' => ['calendar availability', 'reschedule flow', 'deposit payment', 'no-show tracking'],
            'samples' => ['Booking lapangan jam 19.00', 'Blok maintenance', 'Deposit pelanggan'],
        ],
        'ecommerce' => [
            'keywords' => ['ecommerce', 'marketplace', 'checkout', 'cart', 'order'],
            'roles' => ['admin', 'merchant', 'customer', 'support'],
            'entities' => ['products', 'variants', 'carts', 'orders', 'order_items', 'shipments', 'payments', 'reviews'],
            'features' => ['cart recovery', 'shipment tracking', 'voucher rules', 'product variants'],
            'samples' => ['Order pending payment', 'Variant warna', 'Shipment delivered'],
        ],
        'crm' => [
            'keywords' => ['crm', 'sales', 'lead', 'pipeline', 'customer relationship'],
            'roles' => ['admin', 'sales_manager', 'sales_rep'],
            'entities' => ['leads', 'accounts', 'contacts', 'deals', 'activities', 'pipelines', 'notes'],
            'features' => ['pipeline kanban', 'follow-up reminders', 'deal scoring', 'activity timeline'],
            'samples' => ['Lead qualified', 'Deal negotiation', 'Follow-up call'],
        ],
        'project_management' => [
            'keywords' => ['project', 'task', 'kanban', 'sprint', 'tim'],
            'roles' => ['admin', 'project_manager', 'member', 'client'],
            'entities' => ['projects', 'milestones', 'tasks', 'comments', 'attachments', 'time_entries'],
            'features' => ['kanban board', 'time tracking', 'client portal', 'sprint burndown'],
            'samples' => ['Task in review', 'Milestone MVP', 'Time entry 2 jam'],
        ],
        'finance' => [
            'keywords' => ['finance', 'invoice', 'akuntansi', 'expense', 'cashflow'],
            'roles' => ['admin', 'finance_manager', 'accountant', 'viewer'],
            'entities' => ['invoices', 'payments', 'expenses', 'vendors', 'accounts', 'cashflow_entries'],
            'features' => ['invoice aging', 'expense approval', 'cashflow forecast', 'tax notes'],
            'samples' => ['Invoice overdue', 'Expense travel', 'Cashflow bulan ini'],
        ],
    ];
    $selected = null;
    foreach ($domainKnowledge as $domain => $knowledge) {
        foreach ($knowledge['keywords'] as $keyword) {
            if (str_contains($text, $keyword)) {
                $selected = $knowledge + ['domain' => $domain];
                break 2;
            }
        }
    }
    $selected ??= [
        'domain' => 'custom',
        'roles' => ['admin', 'manager', 'user'],
        'entities' => ['items', 'categories', 'activities', 'attachments'],
        'features' => ['workflow approval', 'dashboard KPI', 'export data'],
        'samples' => ['Item aktif', 'Aktivitas user', 'Lampiran dokumen'],
    ];

    $roles = $selected['roles'];
    $entities = $selected['entities'];
    $suggestedFeatures = array_merge(['audit log', 'dashboard KPI', 'export data', 'filter pencarian', 'validasi request'], $selected['features']);

    $complexity = count($entities) + count($features) + ($technology['include_multi_tenant'] ? 4 : 0) + ($technology['include_queue'] ? 2 : 0);
    $scale = $complexity >= 14 ? 'scale-up' : ($complexity >= 9 ? 'growth' : 'mvp');

    return [
        'roles' => $roles,
        'entities' => $entities,
        'features' => array_values(array_unique($suggestedFeatures)),
        'architecture_recommendations' => [
            'Gunakan schema-first contract agar AI, UI builder, dan generator tetap sinkron.',
            $scale === 'scale-up' ? 'Pisahkan command/query service untuk modul besar dan siapkan queue.' : 'Mulai modular monolith agar cepat divalidasi tester.',
            $technology['data_layer'] === 'pgvector' ? 'Siapkan vector index untuk semantic search dan RAG lokal.' : 'Tambahkan repository/service layer jika business rule mulai tumbuh.',
            $technology['include_multi_tenant'] ? 'Tambahkan tenant boundary sejak migration awal.' : 'Single-tenant cukup untuk validasi awal.',
        ],
        'security_checklist' => [
            'RBAC per entity dan action wajib direview sebelum generate.',
            'Rate limit auth, parser, generator, dan download.',
            in_array($technology['auth_preset'], ['workos_authkit', 'passkeys_ready'], true) ? 'Prioritaskan passkeys/SSO untuk user eksternal.' : 'Sanctum token cukup untuk MVP API.',
            'Audit log untuk login, generate, download, dan admin action.',
        ],
        'api_recommendations' => [
            'Pertahankan OpenAPI sebagai kontrak publik.',
            $technology['api_style'] === 'json_api' ? 'Gunakan resource naming dan pagination konsisten ala JSON:API.' : 'REST + OpenAPI paling aman untuk soft release.',
            $technology['api_style'] === 'webhooks' ? 'Tambahkan event delivery log dan retry policy.' : 'Webhook bisa masuk fase berikutnya.',
        ],
        'ui_blueprint' => [
            'layout' => 'responsive dashboard shell',
            'components' => ['header', 'sidebar', 'stat cards', 'data table', 'form drawer', 'empty state', 'feedback modal', 'footer'],
            'motion' => 'micro-interaction 120-220ms, reduced-motion friendly',
        ],
        'domain' => $selected['domain'],
        'sample_data' => $selected['samples'],
        'frontend_customization' => [
            'theme' => 'premium clean light/dark',
            'pages' => ['landing', 'dashboard', 'list view', 'detail view', 'create/edit form', 'settings'],
            'component_strategy' => 'Gunakan UI Builder components sebagai blueprint awal dan map ke frontend preset.',
        ],
        'testing_matrix' => [
            'auth' => ['register', 'login', 'admin MFA login', 'logout'],
            'project' => ['create', 'parse', 'validate', 'generate backend frontend zip', 'download'],
            'designer' => ['add entity', 'add field', 'drag table', 'create relation', 'save schema'],
            'admin' => ['member list', 'plan update', 'billing status', 'trial extension'],
        ],
        'release_plan' => [
            'mvp' => ['register/login', 'project builder', 'schema review', 'generate zip', 'feedback'],
            'soft_release' => ['admin console', 'trial controls', 'usage monitoring', 'database designer modal'],
            'production' => ['billing provider', 'queue', 'production database', 'object storage', 'CI/CD', 'observability'],
        ],
    ];
}

function admin_members_payload(Store $store): array
{
    $members = [];
    $totals = [
        'members' => 0,
        'active_members' => 0,
        'paused_members' => 0,
        'trialing' => 0,
        'paid' => 0,
        'pending_payment' => 0,
        'projects' => 0,
        'schemas' => 0,
        'generations' => 0,
        'downloads' => 0,
    ];

    foreach ($store->all('users') as $user) {
        $userId = (string) $user['id'];
        $projects = $store->projectsForUser($userId);
        $schemaCount = 0;
        $generationCount = 0;

        foreach ($projects as $project) {
            $schemaCount += count($store->schemasForProject((string) $project['id']));
            $generationCount += count($store->generationsForProject((string) $project['id']));
        }

        $usage = $store->currentUsage($userId);
        $members[] = [
            'user' => public_user($user),
            'created_at' => $user['created_at'] ?? null,
            'billing' => [
                'membership_status' => $user['membership_status'] ?? 'trial',
                'billing_status' => $user['billing_status'] ?? 'trialing',
                'trial_started_at' => $user['trial_started_at'] ?? null,
                'trial_ends_at' => $user['trial_ends_at'] ?? null,
                'next_billing_at' => $user['next_billing_at'] ?? null,
            ],
            'stats' => [
                'projects' => count($projects),
                'schemas' => $schemaCount,
                'generations' => $generationCount,
                'parses' => (int) ($usage['ai_parse_count'] ?? 0),
                'downloads' => (int) ($usage['download_count'] ?? 0),
            ],
        ];

        $totals['members']++;
        ($user['status'] ?? 'active') === 'active' ? $totals['active_members']++ : $totals['paused_members']++;
        if (($user['billing_status'] ?? 'trialing') === 'trialing') {
            $totals['trialing']++;
        }
        if (($user['billing_status'] ?? null) === 'paid') {
            $totals['paid']++;
        }
        if (in_array(($user['billing_status'] ?? null), ['pending', 'failed', 'manual_review'], true)) {
            $totals['pending_payment']++;
        }
        $totals['projects'] += count($projects);
        $totals['schemas'] += $schemaCount;
        $totals['generations'] += $generationCount;
        $totals['downloads'] += (int) ($usage['download_count'] ?? 0);
    }

    return [
        'totals' => $totals,
        'plans' => $store->all('membership_plans'),
        'payments' => $store->all('payments'),
        'trial_policy' => [
            'default_days' => 14,
            'max_extension_days' => 90,
            'conversion_goal' => 'Validasi usage aktif sebelum harga membership final.',
        ],
        'items' => $members,
    ];
}

function user_stats_payload(Store $store, string $userId): array
{
    $projects = $store->projectsForUser($userId);
    $projectIds = array_map(static fn (array $project): string => (string) $project['id'], $projects);
    $schemaCount = 0;
    $generationCount = 0;
    $doneCount = 0;
    $failedCount = 0;
    $latestGeneration = null;

    foreach ($projectIds as $projectId) {
        $schemaCount += count($store->schemasForProject($projectId));
        foreach ($store->generationsForProject($projectId) as $generation) {
            $generationCount++;
            if (($generation['status'] ?? null) === 'done') {
                $doneCount++;
            }
            if (($generation['status'] ?? null) === 'failed') {
                $failedCount++;
            }
            if (!$latestGeneration || strcmp((string) $generation['created_at'], (string) $latestGeneration['created_at']) > 0) {
                $latestGeneration = $generation;
            }
        }
    }

    $events = array_map(static function (array $event): array {
        return [
            'event_name' => $event['event_name'] ?? 'event',
            'entity_type' => $event['entity_type'] ?? null,
            'created_at' => $event['created_at'] ?? null,
        ];
    }, $store->recentAuditEvents($userId, 6));

    return [
        'counts' => [
            'projects' => count($projects),
            'schemas' => $schemaCount,
            'generations' => $generationCount,
            'generation_done' => $doneCount,
            'generation_failed' => $failedCount,
        ],
        'generation_success_rate' => $generationCount > 0 ? round(($doneCount / $generationCount) * 100, 1) : null,
        'latest_generation' => $latestGeneration ? [
            'id' => $latestGeneration['id'],
            'status' => $latestGeneration['status'],
            'created_at' => $latestGeneration['created_at'],
            'duration_ms' => $latestGeneration['duration_ms'] ?? null,
        ] : null,
        'recent_events' => $events,
        'beta_readiness' => [
            'stage' => 'xampp_launch_ready',
            'score' => 100,
            'message' => 'Siap diluncurkan dan diuji di XAMPP dengan batasan integrasi eksternal yang jelas.',
        ],
    ];
}

function schema_validation_payload(SchemaValidator $validator, array $schema): array
{
    $result = $validator->validate($schema);
    $normalized = $result['schema'];
    $entityCount = count($normalized['entities'] ?? []);
    $roleCount = count($normalized['roles'] ?? []);
    $relationshipCount = count($normalized['relationships'] ?? []);
    $permissionCount = count($normalized['permissions'] ?? []);
    $expectedPermissions = max(1, $entityCount * $roleCount);
    $permissionCoverage = min(1, $permissionCount / $expectedPermissions);
    $warningPenalty = min(30, count($result['warnings']) * 5);
    $errorPenalty = min(70, count($result['errors']) * 15);
    $coverageBonus = (int) round($permissionCoverage * 20);
    $qualityScore = max(0, min(100, 80 + $coverageBonus - $warningPenalty - $errorPenalty));

    return [
        'valid' => $result['valid'],
        'errors' => $result['errors'],
        'warnings' => $result['warnings'],
        'quality_score' => $qualityScore,
        'summary' => [
            'roles' => $roleCount,
            'entities' => $entityCount,
            'relationships' => $relationshipCount,
            'permissions' => $permissionCount,
            'permission_coverage' => round($permissionCoverage * 100, 1),
        ],
        'schema' => $normalized,
    ];
}

function decorate_project(Store $store, array $project): array
{
    $generations = $store->generationsForProject((string) $project['id']);
    $latestSchema = $store->latestSchemaForProject((string) $project['id']);

    return [
        'id' => $project['id'],
        'name' => $project['name'],
        'description' => $project['description'] ?? '',
        'framework' => $project['framework'],
        'database_type' => $project['database_type'],
        'technology_options' => normalize_technology_options((array) ($project['technology_options'] ?? [])),
        'ui_blueprint' => normalize_ui_blueprint((array) ($project['ui_blueprint'] ?? [])),
        'prompt' => $project['prompt'] ?? '',
        'status' => $project['status'],
        'created_at' => $project['created_at'],
        'updated_at' => $project['updated_at'],
        'latest_schema' => $latestSchema ? [
            'id' => $latestSchema['id'],
            'version_number' => $latestSchema['version_number'],
            'source' => $latestSchema['source'],
        ] : null,
        'latest_generation' => $generations[0] ?? null,
    ];
}

function project_detail(Store $store, array $project): array
{
    $decorated = decorate_project($store, $project);
    $decorated['schemas'] = $store->schemasForProject((string) $project['id']);
    $decorated['generations'] = $store->generationsForProject((string) $project['id']);

    return $decorated;
}

function require_project(Store $store, array $user, string $projectId): array
{
    $project = $store->find('projects', $projectId);
    if (!$project || ($project['user_id'] ?? null) !== $user['id'] || !empty($project['deleted_at'])) {
        ApiResponse::error('FORBIDDEN', 'Anda tidak memiliki akses ke data ini.', [], 403);
    }

    return $project;
}

function require_schema(Store $store, array $user, string $schemaId): array
{
    $schema = $store->find('project_schemas', $schemaId);
    if (!$schema) {
        ApiResponse::error('NOT_FOUND', 'Schema tidak ditemukan.', [], 404);
    }
    require_project($store, $user, (string) $schema['project_id']);

    return $schema;
}

function require_generation(Store $store, array $user, string $generationId): array
{
    $generation = $store->find('generations', $generationId);
    if (!$generation) {
        ApiResponse::error('NOT_FOUND', 'Generation tidak ditemukan.', [], 404);
    }
    require_project($store, $user, (string) $generation['project_id']);

    return $generation;
}
