<?php
declare(strict_types=1);

use DevMatrix\Services\LaravelGenerator;
use DevMatrix\Services\SchemaValidator;
use DevMatrix\Services\TemplateParser;

require __DIR__ . '/../app/bootstrap.php';

$fixturesPath = __DIR__ . '/../fixtures/golden-cases/golden-cases.json';
$fixtures = json_decode((string) file_get_contents($fixturesPath), true);

if (!is_array($fixtures)) {
    fail('Fixture golden-cases.json tidak bisa dibaca.');
}

$validator = new SchemaValidator();
$parser = new TemplateParser($validator);
$generator = new LaravelGenerator();
$passed = 0;
$generatedRoots = [];

foreach ($fixtures as $fixture) {
    $id = (string) $fixture['id'];
    $result = $parser->parse((string) $fixture['prompt'], (string) $fixture['app_name'], 'id', 'mysql');

    assertTrue($result['valid'], "$id schema invalid: " . implode('; ', $result['errors']));

    $schema = $result['schema'];
    assertSubset($fixture['expected_roles'], array_column($schema['roles'], 'name'), "$id roles");
    assertSubset($fixture['expected_entities'], array_column($schema['entities'], 'name'), "$id entities");

    $generationId = 'smoke-' . strtolower($id);
    $output = $generator->generate($schema, $generationId);
    $generatedRoots[] = dirname((string) $output['folder_path']);

    assertTrue(is_file($output['zip_path']), "$id ZIP tidak dibuat.");
    assertRequiredGeneratedFiles($output['folder_path'], $schema);
    lintGeneratedPhp($output['folder_path'], $id);

    $passed++;
    echo "$id OK - {$fixture['name']} ({$output['file_count']} files)\n";
}

foreach ($generatedRoots as $root) {
    cleanupSmokeRoot($root);
}

echo "Smoke test selesai: $passed golden cases lulus.\n";

function assertRequiredGeneratedFiles(string $base, array $schema): void
{
    $required = [
        'composer.json',
        '.env.example',
        'phpunit.xml',
        'routes/api.php',
        'docs/openapi.yaml',
        'README.md',
        'bootstrap/app.php',
        'bootstrap/providers.php',
        'config/app.php',
        'config/auth.php',
        'config/database.php',
        'config/sanctum.php',
        'app/Providers/AppServiceProvider.php',
        'app/Http/Controllers/Controller.php',
        'app/Http/Controllers/Api/AuthController.php',
        'app/Http/Middleware/RoleMiddleware.php',
        'app/Models/User.php',
        'app/Models/Role.php',
        'database/migrations/2026_01_01_000001_create_users_table.php',
        'database/migrations/2026_01_01_000002_create_roles_table.php',
        'database/migrations/2026_01_01_000003_add_role_id_to_users_table.php',
        'database/migrations/2026_01_01_000004_create_personal_access_tokens_table.php',
        'database/seeders/DatabaseSeeder.php',
        'tests/TestCase.php',
    ];

    foreach ($schema['entities'] as $entity) {
        $model = modelName((string) $entity['name']);
        $required[] = "app/Models/$model.php";
        $required[] = "app/Http/Controllers/Api/{$model}Controller.php";
        $required[] = "app/Http/Requests/Store{$model}Request.php";
        $required[] = "app/Http/Requests/Update{$model}Request.php";
        $required[] = "app/Http/Resources/{$model}Resource.php";
    }

    foreach ($required as $relative) {
        assertTrue(is_file($base . '/' . $relative), "Generated file hilang: $relative");
    }
}

function lintGeneratedPhp(string $base, string $caseId): void
{
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base));
    foreach ($files as $file) {
        if (!$file->isFile() || $file->getExtension() !== 'php') {
            continue;
        }

        $command = 'php -l ' . escapeshellarg($file->getPathname());
        exec($command, $output, $code);
        assertTrue($code === 0, "$caseId generated PHP lint gagal: " . $file->getPathname() . ' / ' . implode(' ', $output));
    }
}

function assertSubset(array $expected, array $actual, string $label): void
{
    $missing = array_values(array_diff($expected, $actual));
    assertTrue(count($missing) === 0, "$label missing: " . implode(', ', $missing));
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

function cleanupSmokeRoot(string $root): void
{
    $normalizedRoot = str_replace('\\', '/', $root);
    $generatedRoot = str_replace('\\', '/', DMX_GENERATED);

    if (!str_starts_with($normalizedRoot, $generatedRoot . '/smoke-') || !is_dir($root)) {
        return;
    }

    $items = array_diff(scandir($root) ?: [], ['.', '..']);
    foreach ($items as $item) {
        $path = $root . '/' . $item;
        is_dir($path) ? cleanupDirectory($path) : unlink($path);
    }
    rmdir($root);
}

function cleanupDirectory(string $root): void
{
    $items = array_diff(scandir($root) ?: [], ['.', '..']);
    foreach ($items as $item) {
        $path = $root . '/' . $item;
        is_dir($path) ? cleanupDirectory($path) : unlink($path);
    }
    rmdir($root);
}

function modelName(string $table): string
{
    $special = [
        'classes' => 'SchoolClass',
        'leaves' => 'LeaveRequest',
    ];
    if (isset($special[$table])) {
        return $special[$table];
    }

    return studly(singularize($table));
}

function studly(string $value): string
{
    return str_replace(' ', '', ucwords(str_replace('_', ' ', $value)));
}

function singularize(string $value): string
{
    $special = [
        'classes' => 'class',
        'leaves' => 'leave_request',
    ];
    if (isset($special[$value])) {
        return $special[$value];
    }
    if (str_ends_with($value, 'ies')) {
        return substr($value, 0, -3) . 'y';
    }
    if (str_ends_with($value, 's')) {
        return substr($value, 0, -1);
    }

    return $value;
}
