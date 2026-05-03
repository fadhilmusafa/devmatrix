<?php
declare(strict_types=1);

$baseUrl = rtrim(getenv('DEV_MATRIX_BASE_URL') ?: 'http://127.0.0.1:8099/api/v1', '/');
$email = 'http-smoke-' . time() . '@devmatrix.local';
$prompt = 'Buat backend API untuk POS sederhana. Role owner dan kasir. Owner mengelola produk, kategori, laporan transaksi. Kasir membuat transaksi dan mencatat pembayaran. Entity: produk, kategori, transaksi, item transaksi, pembayaran.';

$health = request('GET', "$baseUrl/health");
assertTrue(($health['data']['status'] ?? null) === 'ok', 'Health endpoint tidak OK.');
$readiness = request('GET', "$baseUrl/readiness");
assertTrue(($readiness['data']['ready'] ?? false) === true, 'Readiness endpoint belum ready.');

$customized = request('POST', "$baseUrl/ai/customize-template", [
    'template' => 'pos',
    'app_name' => 'HTTP Smoke POS API',
    'audience' => 'tester soft release',
    'roles' => ['owner', 'kasir'],
    'entities' => ['products', 'transactions', 'payments'],
    'features' => ['laporan transaksi', 'stok minimum'],
    'technology_options' => [
        'frontend_preset' => 'react',
        'ui_preset' => 'tailwind_daisyui',
        'auth_preset' => 'sanctum_token',
        'docs_preset' => 'openapi_yaml_postman',
        'api_style' => 'rest_openapi',
        'data_layer' => 'mysql',
        'deployment_preset' => 'local_zip',
        'ai_preset' => 'rag_ready',
        'include_admin_starter' => true,
        'include_api_tests' => true,
        'include_ui_builder' => true,
    ],
]);
assertTrue(str_contains((string) ($customized['data']['prompt'] ?? ''), 'HTTP Smoke POS API'), 'AI customizer tidak menghasilkan prompt.');
assertTrue(($customized['data']['ai_engine'] ?? '') === 'devmatrix-local-autonomous-blueprint-v3', 'AI engine belum v3.');
assertTrue(isset($customized['data']['security_checklist'], $customized['data']['frontend_customization'], $customized['data']['testing_matrix']), 'AI blueprint belum lengkap.');

$register = request('POST', "$baseUrl/auth/register", [
    'name' => 'HTTP Smoke Tester',
    'email' => $email,
    'password' => 'password123',
]);
$token = (string) ($register['data']['token'] ?? '');
assertTrue($token !== '', 'Register tidak mengembalikan token.');

$project = request('POST', "$baseUrl/projects", [
    'name' => 'HTTP Smoke POS API',
    'framework' => 'laravel',
    'database_type' => 'mysql',
    'prompt' => $prompt,
    'technology_options' => $customized['data']['technology_options'],
    'ui_blueprint' => [
        ['id' => 'header-1', 'category' => 'header', 'name' => 'SaaS navbar', 'description' => 'Header utama'],
        ['id' => 'dashboard-1', 'category' => 'dashboard', 'name' => 'KPI cards', 'description' => 'Kartu metrik'],
        ['id' => 'footer-1', 'category' => 'footer', 'name' => 'Simple footer', 'description' => 'Footer sederhana'],
    ],
], $token);
$projectId = (string) $project['data']['id'];
assertTrue(($project['data']['technology_options']['frontend_preset'] ?? null) === 'react', 'Technology options project tidak tersimpan.');

$parse = request('POST', "$baseUrl/projects/$projectId/parse", [
    'prompt' => $prompt,
    'language' => 'id',
], $token);
$schemaId = (string) $parse['data']['schema_id'];
assertTrue($schemaId !== '', 'Parse tidak mengembalikan schema_id.');

$validation = request('POST', "$baseUrl/schemas/validate", [
    'schema' => $parse['data']['schema'],
], $token);
assertTrue(($validation['data']['valid'] ?? false) === true, 'Schema hasil parse tidak valid.');

$generate = request('POST', "$baseUrl/projects/$projectId/generate", [
    'schema_id' => $schemaId,
], $token);
$generationId = (string) $generate['data']['generation_id'];
assertTrue($generationId !== '', 'Generate tidak mengembalikan generation_id.');

$files = request('GET', "$baseUrl/generations/$generationId/files", null, $token);
assertTrue(isset($files['data']['previews']['routes/api.php']), 'Preview routes/api.php tidak ada.');
assertTrue(isset($files['data']['previews']['docs/technology-profile.md']), 'Preview technology profile tidak ada.');
assertTrue(isset($files['data']['previews']['frontend/src/App.jsx']), 'Preview frontend App.jsx tidak ada.');

$deploy = request('POST', "$baseUrl/generations/$generationId/deploy", [
    'target' => 'preview',
], $token);
assertTrue(($deploy['data']['deployment']['status'] ?? null) === 'deployed', 'One-click preview deploy gagal.');

$stats = request('GET', "$baseUrl/stats/me", null, $token);
assertTrue(($stats['data']['counts']['generation_done'] ?? 0) >= 1, 'Stats tidak mencatat generation done.');

$checkout = request('POST', "$baseUrl/billing/checkout", [
    'plan_id' => 'pro',
    'method' => 'devmatrix_pay_local',
], $token);
$paymentId = (string) ($checkout['data']['payment']['id'] ?? '');
assertTrue($paymentId !== '', 'Checkout DevMatrix Pay tidak mengembalikan payment id.');
$paid = request('POST', "$baseUrl/payments/$paymentId/pay", [
    'reference' => 'HTTP-SMOKE',
], $token);
assertTrue(($paid['data']['payment']['status'] ?? null) === 'paid', 'Pembayaran lokal tidak paid.');
$adminCheckout = request('POST', "$baseUrl/billing/checkout", [
    'plan_id' => 'team',
    'method' => 'manual_transfer',
], $token);
$adminPaymentId = (string) ($adminCheckout['data']['payment']['id'] ?? '');
assertTrue($adminPaymentId !== '', 'Checkout untuk verifikasi admin tidak mengembalikan payment id.');

$regularAdminLogin = request('POST', "$baseUrl/auth/login", [
    'email' => 'demo@devmatrix.local',
    'password' => 'password123',
]);
$regularAdminToken = (string) ($regularAdminLogin['data']['token'] ?? '');
$blockedMembers = request('GET', "$baseUrl/admin/members", null, $regularAdminToken, false);
assertTrue(($blockedMembers['status'] ?? 0) === 403, 'Admin console tidak boleh terbuka lewat login biasa.');
request('POST', "$baseUrl/auth/logout", null, $regularAdminToken);

$wrongAdminLogin = request('POST', "$baseUrl/auth/admin-login", [
    'email' => 'demo@devmatrix.local',
    'password' => 'password123',
    'admin_code' => '000000',
], null, false);
assertTrue(($wrongAdminLogin['status'] ?? 0) === 401, 'Admin login harus menolak kode keamanan salah.');

$adminLogin = request('POST', "$baseUrl/auth/admin-login", [
    'email' => 'demo@devmatrix.local',
    'password' => 'password123',
    'admin_code' => getenv('DMX_ADMIN_LOGIN_CODE') ?: '246810',
]);
$adminToken = (string) ($adminLogin['data']['token'] ?? '');
$members = request('GET', "$baseUrl/admin/members", null, $adminToken);
assertTrue(($members['data']['totals']['members'] ?? 0) >= 1, 'Admin members tidak mengembalikan daftar member.');
$adminPaid = request('PATCH', "$baseUrl/admin/payments/$adminPaymentId", [
    'status' => 'paid',
    'reference' => 'ADMIN-SMOKE',
], $adminToken);
assertTrue(($adminPaid['data']['payment']['status'] ?? null) === 'paid', 'Admin gagal mengonfirmasi pembayaran.');
$plan = request('PATCH', "$baseUrl/admin/plans/pro", [
    'monthly_price' => 99000,
    'project_limit' => 30,
    'parse_limit' => 120,
    'generation_limit' => 70,
    'status' => 'research',
], $adminToken);
assertTrue(($plan['data']['monthly_price'] ?? 0) === 99000, 'Update harga plan gagal.');
request('POST', "$baseUrl/auth/logout", null, $adminToken);

request('POST', "$baseUrl/auth/logout", null, $token);
$revoked = request('GET', "$baseUrl/auth/me", null, $token, false);
assertTrue(($revoked['status'] ?? 0) === 401, 'Token belum dicabut setelah logout.');

echo "HTTP smoke selesai: AI v3, frontend generator, one-click deploy, DevMatrix Pay, admin MFA, plan pricing, register, parse, validate, generate, stats, logout lulus.\n";

function request(string $method, string $url, ?array $body = null, ?string $token = null, bool $expectSuccess = true): array
{
    $headers = ['Content-Type: application/json'];
    if ($token) {
        $headers[] = 'Authorization: Bearer ' . $token;
    }

    $context = stream_context_create([
        'http' => [
            'method' => $method,
            'header' => implode("\r\n", $headers),
            'content' => $body !== null ? json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : '',
            'ignore_errors' => true,
            'timeout' => 30,
        ],
    ]);

    $raw = file_get_contents($url, false, $context);
    $status = 0;
    foreach ($http_response_header ?? [] as $header) {
        if (preg_match('/^HTTP\/\S+\s+(\d+)/', $header, $match)) {
            $status = (int) $match[1];
            break;
        }
    }

    $decoded = json_decode((string) $raw, true);
    $decoded = is_array($decoded) ? $decoded : [];
    $decoded['status'] = $status;

    if ($expectSuccess && ($status < 200 || $status >= 300 || ($decoded['success'] ?? false) !== true)) {
        fail("$method $url gagal: HTTP $status " . substr((string) $raw, 0, 500));
    }

    return $decoded;
}

function assertTrue(bool $condition, string $message): void
{
    if (!$condition) {
        fail($message);
    }
}

function fail(string $message): never
{
    fwrite(STDERR, "FAIL: $message\n");
    exit(1);
}
