<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

$required = [
    'api.php',
    'index.php',
    'assets/framework.css',
    'assets/app.css',
    'assets/app.js',
    'docs/platform-openapi.yaml',
    'project-schema-v1.schema.json',
    'fixtures/golden-cases/golden-cases.json',
    'README_APP.md',
    'Dockerfile',
    'railway.json',
    '100_PERCENT_XAMPP_LAUNCH_STATUS.md',
    'FLOW_AUDIT_ADMIN_MEMBER_SEPARATION.md',
    'INDUSTRY_TECH_ROADMAP_2026.md',
];

foreach ($required as $file) {
    assertTrue(is_file(DMX_ROOT . '/' . $file), "File wajib hilang: $file");
}

$checks = [
    'storage_exists' => is_dir(DMX_STORAGE),
    'storage_writable' => is_writable(DMX_STORAGE),
    'generated_exists' => is_dir(DMX_GENERATED),
    'generated_writable' => is_writable(DMX_GENERATED),
    'deployments_exists' => is_dir(DMX_DEPLOYMENTS),
    'deployments_writable' => is_writable(DMX_DEPLOYMENTS),
    'zip_extension' => extension_loaded('zip'),
    'json_extension' => extension_loaded('json'),
    'openssl_extension' => extension_loaded('openssl'),
];

foreach ($checks as $name => $passed) {
    assertTrue($passed, "Release check gagal: $name");
}

echo "Release check lulus: dokumen, asset framework, storage, dan ekstensi runtime siap.\n";

function assertTrue(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: $message\n");
        exit(1);
    }
}
