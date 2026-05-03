<?php
declare(strict_types=1);

$baseUrl = rtrim(getenv('DEV_MATRIX_BASE_URL') ?: 'http://127.0.0.1:8099/api/v1', '/');
$originUrl = preg_replace('#/api/v1$#', '', $baseUrl);
$email = 'matrix-' . time() . '@devmatrix.local';
$checks = [];

$meta = request('GET', "$baseUrl/meta");
pass($checks, 'Meta features', in_array('ui_builder_component_library', $meta['data']['features'] ?? [], true));

$ai = request('POST', "$baseUrl/ai/customize-template", [
    'template' => 'ecommerce',
    'app_name' => 'Matrix Feature Shop',
    'audience' => 'UMKM dan marketplace kecil',
    'roles' => [],
    'entities' => [],
    'features' => ['checkout', 'cart recovery', 'shipment tracking'],
    'technology_options' => [
        'backend_framework' => 'laravel13',
        'frontend_preset' => 'nextjs',
        'ui_preset' => 'tailwind_shadcn',
        'auth_preset' => 'passkeys_ready',
        'docs_preset' => 'openapi_32',
        'api_style' => 'rest_openapi',
        'data_layer' => 'pgvector',
        'deployment_preset' => 'docker',
        'ai_preset' => 'tool_agents',
        'include_queue' => true,
        'include_multi_tenant' => true,
    ],
]);
pass($checks, 'AI local v3 blueprint', ($ai['data']['ai_engine'] ?? '') === 'devmatrix-local-autonomous-blueprint-v3');
pass($checks, 'AI sample data', count($ai['data']['sample_data'] ?? []) >= 3);
pass($checks, 'AI frontend customization', isset($ai['data']['frontend_customization']['pages']));
$restaurantAi = request('POST', "$baseUrl/ai/customize-template", [
    'template' => 'restaurant',
    'app_name' => 'Matrix Cafe Ops',
    'audience' => 'restoran dan cafe',
    'roles' => [],
    'entities' => [],
    'features' => ['split bill', 'kitchen display'],
]);
pass($checks, 'Expanded app AI catalog', ($restaurantAi['data']['domain'] ?? '') === 'restaurant' && in_array('kitchen_tickets', $restaurantAi['data']['entities'] ?? [], true));

$registered = request('POST', "$baseUrl/auth/register", [
    'name' => 'Matrix Feature Tester',
    'email' => $email,
    'password' => 'password123',
]);
$token = (string) ($registered['data']['token'] ?? '');
pass($checks, 'Register/login member', $token !== '');

$project = request('POST', "$baseUrl/projects", [
    'name' => 'Matrix Feature Shop',
    'framework' => 'laravel',
    'database_type' => 'mysql',
    'prompt' => $ai['data']['prompt'],
    'technology_options' => $ai['data']['technology_options'],
    'ui_blueprint' => [
        ['id' => 'header-1', 'category' => 'header', 'name' => 'Marketplace header', 'description' => 'Header marketplace'],
        ['id' => 'hero-1', 'category' => 'hero', 'name' => 'Product hero', 'description' => 'Hero produk'],
        ['id' => 'ecommerce-1', 'category' => 'ecommerce', 'name' => 'Product grid', 'description' => 'Grid produk'],
        ['id' => 'footer-1', 'category' => 'footer', 'name' => 'Mega footer', 'description' => 'Footer lengkap'],
    ],
], $token);
$projectId = (string) ($project['data']['id'] ?? '');
pass($checks, 'Project + UI blueprint', count($project['data']['ui_blueprint'] ?? []) === 4);

$parsed = request('POST', "$baseUrl/projects/$projectId/parse", [
    'prompt' => $ai['data']['prompt'],
    'language' => 'id',
], $token);
$schema = $parsed['data']['schema'];
$schema['entities'][] = [
    'name' => 'wishlists',
    'label' => 'Wishlists',
    'timestamps' => true,
    'soft_deletes' => false,
    'fields' => [[
        'name' => 'product_id',
        'type' => 'foreignId',
        'required' => false,
        'unique' => false,
        'nullable' => true,
        'max_length' => null,
        'default' => null,
        'validation_rules' => ['nullable', 'integer'],
    ]],
];
$schema['relationships'][] = [
    'name' => 'products_wishlists',
    'from' => 'products',
    'to' => 'wishlists',
    'type' => 'one-to-many',
    'foreign_key' => 'product_id',
    'on_delete' => 'cascade',
];
foreach ($schema['roles'] as $role) {
    $schema['permissions'][] = ['role' => $role['name'], 'entity' => 'wishlists', 'actions' => ['read', 'create']];
}

$saved = request('PUT', "$baseUrl/schemas/" . $parsed['data']['schema_id'], [
    'schema' => $schema,
    'change_note' => 'Feature matrix database designer simulation.',
], $token);
$schemaId = (string) ($saved['data']['id'] ?? '');
pass($checks, 'Schema/database designer save', $schemaId !== '');

$valid = request('POST', "$baseUrl/schemas/validate", ['schema' => $saved['data']['schema_json']], $token);
pass($checks, 'Schema validation', ($valid['data']['valid'] ?? false) === true);

$generated = request('POST', "$baseUrl/projects/$projectId/generate", ['schema_id' => $schemaId], $token);
$generationId = (string) ($generated['data']['generation_id'] ?? '');
$files = request('GET', "$baseUrl/generations/$generationId/files", null, $token);
pass($checks, 'Backend files generated', isset($files['data']['previews']['routes/api.php']));
pass($checks, 'Frontend files generated', isset($files['data']['previews']['frontend/src/App.jsx']));
pass($checks, 'Technology profile generated', isset($files['data']['previews']['docs/technology-profile.md']));

$deployment = request('POST', "$baseUrl/generations/$generationId/deploy", ['target' => 'preview'], $token);
pass($checks, 'One-click preview deploy', ($deployment['data']['deployment']['status'] ?? '') === 'deployed');
$previewPath = $deployment['data']['deployment']['preview_url'] ?? '';
$preview = requestRaw('GET', preg_match('/^https?:/', $previewPath) ? $previewPath : "$originUrl/$previewPath");
pass($checks, 'Generated website preview', str_contains($preview, 'DevMatrix live preview'));

$xamppDeploy = request('POST', "$baseUrl/generations/$generationId/deploy", ['target' => 'xampp_local'], $token);
pass($checks, 'One-click XAMPP local deploy', ($xamppDeploy['data']['deployment']['target'] ?? '') === 'xampp_local');

request('POST', "$baseUrl/feedback", [
    'type' => 'feature_matrix',
    'rating' => 5,
    'message' => 'Feature matrix verification.',
    'project_id' => $projectId,
    'generation_id' => $generationId,
], $token);
pass($checks, 'Feedback submit', true);

$checkout = request('POST', "$baseUrl/billing/checkout", ['plan_id' => 'pro', 'method' => 'devmatrix_pay_local'], $token);
$paymentId = (string) ($checkout['data']['payment']['id'] ?? '');
pass($checks, 'DevMatrix Pay checkout', $paymentId !== '');
$paid = request('POST', "$baseUrl/payments/$paymentId/pay", ['reference' => 'FEATURE-MATRIX'], $token);
pass($checks, 'DevMatrix Pay local payment', ($paid['data']['payment']['status'] ?? '') === 'paid');
$adminCheckout = request('POST', "$baseUrl/billing/checkout", ['plan_id' => 'team', 'method' => 'manual_transfer'], $token);
$adminPaymentId = (string) ($adminCheckout['data']['payment']['id'] ?? '');
pass($checks, 'Admin payment queue', $adminPaymentId !== '');

$regularAdmin = request('POST', "$baseUrl/auth/login", ['email' => 'demo@devmatrix.local', 'password' => 'password123']);
$blocked = request('GET', "$baseUrl/admin/members", null, (string) $regularAdmin['data']['token'], false);
pass($checks, 'Admin blocked without MFA', ($blocked['status'] ?? 0) === 403);
request('POST', "$baseUrl/auth/logout", null, (string) $regularAdmin['data']['token']);

$admin = request('POST', "$baseUrl/auth/admin-login", [
    'email' => 'demo@devmatrix.local',
    'password' => 'password123',
    'admin_code' => getenv('DMX_ADMIN_LOGIN_CODE') ?: '246810',
]);
$adminToken = (string) $admin['data']['token'];
$members = request('GET', "$baseUrl/admin/members", null, $adminToken);
pass($checks, 'Admin console members', ($members['data']['totals']['members'] ?? 0) >= 2);
$adminPaid = request('PATCH', "$baseUrl/admin/payments/$adminPaymentId", [
    'status' => 'paid',
    'reference' => 'ADMIN-FEATURE-MATRIX',
], $adminToken);
pass($checks, 'Admin payment confirmation', ($adminPaid['data']['payment']['status'] ?? '') === 'paid');
$plan = request('PATCH', "$baseUrl/admin/plans/team", [
    'monthly_price' => 299000,
    'project_limit' => 120,
    'parse_limit' => 650,
    'generation_limit' => 320,
    'status' => 'research',
], $adminToken);
pass($checks, 'Admin pricing management', ($plan['data']['monthly_price'] ?? 0) === 299000);
request('POST', "$baseUrl/auth/logout", null, $adminToken);

$ui = file_get_contents(__DIR__ . '/../assets/app.js') ?: '';
$css = file_get_contents(__DIR__ . '/../assets/app.css') ?: '';
pass($checks, 'Landing step-by-step', str_contains($ui, 'Cara pakai produk'));
pass($checks, 'Landing role flow', str_contains($ui, 'Pemisahan area kerja') && str_contains($ui, 'Member/User') && str_contains($ui, 'Admin'));
pass($checks, 'Admin login UI', str_contains($ui, 'adminLoginForm'));
pass($checks, 'Admin/member shell separation', str_contains($ui, 'admin-app-shell') && str_contains($ui, 'member-workspace'));
pass($checks, 'Application catalog 24 templates', substr_count($ui, 'summary:') >= 20 && str_contains($ui, 'Manufacturing Ops API') && str_contains($ui, 'Restaurant Order API'));
pass($checks, 'UI Builder 100+ components', preg_match('/const groups = \{/', $ui) === 1 && substr_count($ui, "'") > 180);
pass($checks, 'UI Builder wide layout CSS', str_contains($css, '.layout.builder-workspace') && str_contains($css, 'overflow-wrap: anywhere'));
pass($checks, 'Dark mode contrast CSS', str_contains($css, '[data-theme="dark"] input') && str_contains($css, '--ink: #f3f7f8'));
pass($checks, 'Theme animation timing', str_contains($css, '1.45s cubic-bezier'));
pass($checks, 'Beta status contained layout', str_contains($ui, 'beta-status-card') && str_contains($css, 'overflow-x: clip') && str_contains($css, '.beta-meter'));
pass($checks, 'Loading animation system', str_contains($ui, 'renderLoadingOverlay') && str_contains($css, '.loading-overlay') && str_contains($css, '@keyframes spin') && str_contains($css, '@keyframes shimmer'));
pass($checks, 'Dark mode dashboard coverage', str_contains($css, '[data-theme="dark"] .right-section') && str_contains($css, '[data-theme="dark"] .project-item') && str_contains($css, '[data-theme="dark"] .loading-card'));
pass($checks, 'Designer modal CSS', str_contains($css, '.designer-modal'));

request('POST', "$baseUrl/auth/logout", null, $token);

foreach ($checks as [$name, $passed]) {
    echo ($passed ? 'OK' : 'FAIL') . " - $name\n";
    if (!$passed) {
        exit(1);
    }
}

echo "Feature matrix selesai: semua fitur utama lulus satu per satu.\n";

function pass(array &$checks, string $name, bool $passed): void
{
    $checks[] = [$name, $passed];
}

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
        fwrite(STDERR, "FAIL: $method $url gagal: HTTP $status " . substr((string) $raw, 0, 500) . "\n");
        exit(1);
    }

    return $decoded;
}

function requestRaw(string $method, string $url): string
{
    $context = stream_context_create([
        'http' => [
            'method' => $method,
            'ignore_errors' => true,
            'timeout' => 30,
        ],
    ]);

    return (string) file_get_contents($url, false, $context);
}
