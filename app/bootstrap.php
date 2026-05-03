<?php
declare(strict_types=1);

const DMX_ROOT = __DIR__ . '/..';
const DMX_STORAGE = DMX_ROOT . '/storage';
const DMX_GENERATED = DMX_STORAGE . '/generated';
const DMX_DEPLOYMENTS = DMX_STORAGE . '/deployments';

date_default_timezone_set('UTC');

dmx_load_env(DMX_ROOT . '/.env');

spl_autoload_register(static function (string $class): void {
    $prefix = 'DevMatrix\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $path = __DIR__ . '/' . $relative . '.php';

    if (is_file($path)) {
        require $path;
    }
});

foreach ([DMX_STORAGE, DMX_GENERATED, DMX_DEPLOYMENTS] as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
}

function dmx_now(): string
{
    return gmdate('c');
}

function dmx_load_env(string $path): void
{
    if (!is_file($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value, " \t\n\r\0\x0B\"'");
        if ($key !== '' && getenv($key) === false) {
            putenv("$key=$value");
            $_ENV[$key] = $value;
        }
    }
}

function dmx_env(string $key, mixed $default = null): mixed
{
    $value = getenv($key);

    return $value === false ? $default : $value;
}

function dmx_int_env(string $key, int $default): int
{
    $value = dmx_env($key);

    return is_numeric($value) ? (int) $value : $default;
}

function dmx_uuid(): string
{
    $data = random_bytes(16);
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);

    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function dmx_slug(string $value): string
{
    $value = strtolower(trim($value));
    $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? $value;
    $value = trim($value, '-');

    return $value !== '' ? $value : 'devmatrix-project';
}

function dmx_read_json_body(): array
{
    $raw = file_get_contents('php://input') ?: '';
    if (trim($raw) === '') {
        return [];
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return [];
    }

    return $decoded;
}

function dmx_safe_json_encode(mixed $value): string
{
    return json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}

function dmx_normalize_snake(string $value): string
{
    $value = strtolower(trim($value));
    $value = preg_replace('/[^a-z0-9]+/', '_', $value) ?? $value;
    $value = trim($value, '_');

    return $value !== '' ? $value : 'item';
}
