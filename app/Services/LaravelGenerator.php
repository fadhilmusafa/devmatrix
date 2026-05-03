<?php
declare(strict_types=1);

namespace DevMatrix\Services;

use RuntimeException;
use ZipArchive;

final class LaravelGenerator
{
    /** @param array<string, mixed> $schema */
    public function generate(array $schema, string $generationId): array
    {
        $slug = \dmx_slug((string) $schema['app_name']);
        $generationRoot = DMX_GENERATED . '/' . $generationId;
        $base = $generationRoot . '/' . $slug;
        $zipPath = $generationRoot . '/' . $slug . '.zip';

        $this->prepareDirectory($generationRoot);
        mkdir($base, 0775, true);

        $this->write($base, 'composer.json', $this->composerJson($schema));
        $this->write($base, '.env.example', $this->envExample($schema));
        $this->write($base, 'README.md', $this->readme($schema));
        $this->write($base, 'phpunit.xml', $this->phpunitXml());
        $this->write($base, 'artisan', $this->artisan());
        $this->write($base, 'bootstrap/app.php', $this->bootstrapApp());
        $this->write($base, 'bootstrap/providers.php', $this->providers());
        $this->write($base, 'bootstrap/cache/.gitkeep', '');
        $this->write($base, 'public/index.php', $this->publicIndex());
        $this->write($base, 'storage/app/.gitkeep', '');
        $this->write($base, 'storage/framework/cache/.gitkeep', '');
        $this->write($base, 'storage/framework/sessions/.gitkeep', '');
        $this->write($base, 'storage/framework/views/.gitkeep', '');
        $this->write($base, 'storage/logs/.gitkeep', '');
        $this->write($base, 'config/app.php', $this->appConfig());
        $this->write($base, 'config/auth.php', $this->authConfig());
        $this->write($base, 'config/database.php', $this->databaseConfig());
        $this->write($base, 'config/sanctum.php', $this->sanctumConfig());
        $this->write($base, 'config/devmatrix.php', $this->devmatrixConfig($schema));
        $this->write($base, 'app/Providers/AppServiceProvider.php', $this->appServiceProvider());
        $this->write($base, 'app/Http/Controllers/Controller.php', $this->baseController());
        $this->write($base, 'app/Models/User.php', $this->userModel());
        $this->write($base, 'app/Models/Role.php', $this->roleModel());
        $this->write($base, 'routes/api.php', $this->routes($schema));
        $this->write($base, 'app/Http/Controllers/Api/AuthController.php', $this->authController());
        $this->write($base, 'app/Http/Middleware/RoleMiddleware.php', $this->roleMiddleware());
        $this->write($base, 'database/migrations/2026_01_01_000001_create_users_table.php', $this->usersMigration());
        $this->write($base, 'database/migrations/2026_01_01_000002_create_roles_table.php', $this->rolesMigration());
        $this->write($base, 'database/migrations/2026_01_01_000003_add_role_id_to_users_table.php', $this->roleUserMigration());
        $this->write($base, 'database/migrations/2026_01_01_000004_create_personal_access_tokens_table.php', $this->personalAccessTokensMigration());
        $this->write($base, 'database/seeders/DatabaseSeeder.php', $this->databaseSeeder($schema));
        $this->write($base, 'docs/openapi.yaml', $this->openapi($schema));
        $this->write($base, 'docs/technology-profile.md', $this->technologyProfileDoc($schema));
        $this->write($base, 'docs/ui-blueprint.json', $this->uiBlueprintJson($schema));
        foreach ($this->frontendFiles($schema) as $relative => $content) {
            $this->write($base, $relative, $content);
        }
        $this->write($base, 'tests/TestCase.php', $this->testCase());

        $index = 5;
        foreach ($schema['entities'] as $entity) {
            $model = $this->modelName((string) $entity['name']);
            $timestamp = sprintf('2026_01_01_%06d_create_%s_table.php', $index, $entity['name']);

            $this->write($base, "app/Models/$model.php", $this->model($entity, $schema['relationships']));
            $this->write($base, "app/Http/Controllers/Api/{$model}Controller.php", $this->controller($entity));
            $this->write($base, "app/Http/Requests/Store{$model}Request.php", $this->request($entity, 'Store'));
            $this->write($base, "app/Http/Requests/Update{$model}Request.php", $this->request($entity, 'Update'));
            $this->write($base, "app/Http/Resources/{$model}Resource.php", $this->resource($entity));
            $this->write($base, "database/migrations/$timestamp", $this->entityMigration($entity, $schema['relationships']));
            $this->write($base, "tests/Feature/{$model}ApiTest.php", $this->featureTest($entity));
            $index++;
        }

        $this->zipDirectory($base, $zipPath);

        return [
            'folder_path' => $base,
            'zip_path' => $zipPath,
            'zip_name' => basename($zipPath),
            'file_count' => count($this->flatFiles($base)),
            'tree' => $this->tree($base),
            'previews' => $this->previews($base),
        ];
    }

    /** @param array<string, mixed> $schema */
    private function composerJson(array $schema): string
    {
        $profile = $this->technologyProfile($schema);
        $phpConstraint = $profile['backend_framework'] === 'laravel13' ? '^8.3' : '^8.2';
        $laravelConstraint = $profile['backend_framework'] === 'laravel13' ? '^13.0' : '^12.0|^13.0';

        return \dmx_safe_json_encode([
            'name' => 'devmatrix/' . \dmx_slug((string) $schema['app_name']),
            'description' => 'Generated Laravel REST API starter by DevMatrix.',
            'type' => 'project',
            'require' => [
                'php' => $phpConstraint,
                'laravel/framework' => $laravelConstraint,
                'laravel/sanctum' => '^4.0',
            ],
            'require-dev' => [
                'fakerphp/faker' => '^1.23',
                'phpunit/phpunit' => '^11.0',
            ],
            'autoload' => [
                'psr-4' => [
                    'App\\' => 'app/',
                    'Database\\Factories\\' => 'database/factories/',
                    'Database\\Seeders\\' => 'database/seeders/',
                ],
            ],
            'autoload-dev' => [
                'psr-4' => [
                    'Tests\\' => 'tests/',
                ],
            ],
            'scripts' => [
                'post-autoload-dump' => [
                    'Illuminate\\Foundation\\ComposerScripts::postAutoloadDump',
                    '@php artisan package:discover --ansi',
                ],
            ],
            'minimum-stability' => 'stable',
            'prefer-stable' => true,
        ]);
    }

    /** @param array<string, mixed> $schema */
    private function envExample(array $schema): string
    {
        $name = addslashes((string) $schema['app_name']);
        $connection = $schema['database'] === 'postgresql' ? 'pgsql' : 'mysql';

        return <<<TXT
APP_NAME="$name"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8000

LOG_CHANNEL=stack
LOG_LEVEL=debug

DB_CONNECTION=$connection
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=devmatrix_generated
DB_USERNAME=root
DB_PASSWORD=

SANCTUM_STATEFUL_DOMAINS=localhost,127.0.0.1
SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
TXT;
    }

    private function artisan(): string
    {
        return <<<'PHP'
#!/usr/bin/env php
<?php

use Illuminate\Foundation\Application;
use Symfony\Component\Console\Input\ArgvInput;

define('LARAVEL_START', microtime(true));

require __DIR__.'/vendor/autoload.php';

/** @var Application $app */
$app = require_once __DIR__.'/bootstrap/app.php';
$app->handleCommand(new ArgvInput);
PHP;
    }

    private function phpunitXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:noNamespaceSchemaLocation="vendor/phpunit/phpunit/phpunit.xsd"
         bootstrap="vendor/autoload.php"
         colors="true">
  <testsuites>
    <testsuite name="Feature">
      <directory>tests/Feature</directory>
    </testsuite>
  </testsuites>
  <php>
    <env name="APP_ENV" value="testing"/>
    <env name="CACHE_STORE" value="array"/>
    <env name="SESSION_DRIVER" value="array"/>
    <env name="QUEUE_CONNECTION" value="sync"/>
  </php>
</phpunit>
XML;
    }

    private function bootstrapApp(): string
    {
        return <<<'PHP'
<?php

use App\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withProviders(require __DIR__.'/providers.php')
    ->withRouting(api: __DIR__.'/../routes/api.php')
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => RoleMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->create();
PHP;
    }

    private function providers(): string
    {
        return <<<'PHP'
<?php

return [
    App\Providers\AppServiceProvider::class,
];
PHP;
    }

    private function publicIndex(): string
    {
        return <<<'PHP'
<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

require __DIR__.'/../vendor/autoload.php';

/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->handleRequest(Request::capture());
PHP;
    }

    private function appConfig(): string
    {
        return <<<'PHP'
<?php

return [
    'name' => env('APP_NAME', 'Generated API'),
    'env' => env('APP_ENV', 'production'),
    'debug' => (bool) env('APP_DEBUG', false),
    'url' => env('APP_URL', 'http://localhost'),
    'timezone' => 'UTC',
    'locale' => 'id',
    'fallback_locale' => 'en',
    'faker_locale' => 'id_ID',
    'key' => env('APP_KEY'),
    'cipher' => 'AES-256-CBC',
];
PHP;
    }

    private function authConfig(): string
    {
        return <<<'PHP'
<?php

return [
    'defaults' => [
        'guard' => env('AUTH_GUARD', 'web'),
        'passwords' => env('AUTH_PASSWORD_BROKER', 'users'),
    ],
    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],
    ],
    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => App\Models\User::class,
        ],
    ],
    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => 'password_reset_tokens',
            'expire' => 60,
            'throttle' => 60,
        ],
    ],
    'password_timeout' => 10800,
];
PHP;
    }

    private function databaseConfig(): string
    {
        return <<<'PHP'
<?php

return [
    'default' => env('DB_CONNECTION', 'mysql'),
    'connections' => [
        'sqlite' => [
            'driver' => 'sqlite',
            'url' => env('DB_URL'),
            'database' => env('DB_DATABASE', database_path('database.sqlite')),
            'prefix' => '',
            'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
        ],
        'mysql' => [
            'driver' => 'mysql',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => env('DB_CHARSET', 'utf8mb4'),
            'collation' => env('DB_COLLATION', 'utf8mb4_unicode_ci'),
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
        ],
        'pgsql' => [
            'driver' => 'pgsql',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '5432'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => env('DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => 'prefer',
        ],
    ],
    'migrations' => [
        'table' => 'migrations',
    ],
];
PHP;
    }

    private function sanctumConfig(): string
    {
        return <<<'PHP'
<?php

return [
    'stateful' => explode(',', env('SANCTUM_STATEFUL_DOMAINS', 'localhost,127.0.0.1')),
    'guard' => ['web'],
    'expiration' => null,
    'middleware' => [
        'authenticate_session' => Laravel\Sanctum\Http\Middleware\AuthenticateSession::class,
        'encrypt_cookies' => Illuminate\Cookie\Middleware\EncryptCookies::class,
        'validate_csrf_token' => Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
    ],
];
PHP;
    }

    /** @param array<string, mixed> $schema */
    private function devmatrixConfig(array $schema): string
    {
        $encoded = var_export([
            'schema_version' => '1.0',
            'generated_from' => 'DevMatrix MVP',
            'app_name' => $schema['app_name'],
            'roles' => array_column($schema['roles'], 'name'),
            'technology_profile' => $this->technologyProfile($schema),
        ], true);

        return "<?php\n\nreturn $encoded;\n";
    }

    /** @param array<string, mixed> $schema */
    private function routes(array $schema): string
    {
        $uses = [
            'use App\\Http\\Controllers\\Api\\AuthController;',
            'use Illuminate\\Support\\Facades\\Route;',
        ];
        $resources = [];

        foreach ($schema['entities'] as $entity) {
            $model = $this->modelName((string) $entity['name']);
            $uses[] = "use App\\Http\\Controllers\\Api\\{$model}Controller;";
            $roles = $this->rolesAllowedForEntity((string) $entity['name'], $schema['permissions'] ?? []);
            $middleware = count($roles) ? "->middleware('role:" . implode(',', $roles) . "')" : '';
            $resources[] = "    Route::apiResource('{$entity['name']}', {$model}Controller::class)$middleware;";
        }

        sort($uses);

        return "<?php\n\n" . implode("\n", $uses) . "\n\n"
            . "Route::post('register', [AuthController::class, 'register']);\n"
            . "Route::post('login', [AuthController::class, 'login']);\n\n"
            . "Route::middleware('auth:sanctum')->group(function (): void {\n"
            . "    Route::post('logout', [AuthController::class, 'logout']);\n"
            . "    Route::get('user', [AuthController::class, 'user']);\n"
            . implode("\n", $resources)
            . "\n});\n";
    }

    /** @param array<int, array<string, mixed>> $permissions */
    private function rolesAllowedForEntity(string $entity, array $permissions): array
    {
        $roles = [];
        foreach ($permissions as $permission) {
            if (($permission['entity'] ?? null) !== $entity || empty($permission['actions'])) {
                continue;
            }
            $roles[] = (string) $permission['role'];
        }

        return array_values(array_unique($roles));
    }

    private function authController(): string
    {
        return <<<'PHP'
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:180', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        return response()->json([
            'success' => true,
            'data' => ['user' => $user, 'token' => $user->createToken('api')->plainTextToken],
            'message' => 'Registrasi berhasil.',
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $data['email'])->first();
        if (!$user || !Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => 'Email atau password salah.']);
        }

        return response()->json([
            'success' => true,
            'data' => ['user' => $user, 'token' => $user->createToken('api')->plainTextToken],
            'message' => 'Login berhasil.',
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['success' => true, 'data' => [], 'message' => 'Logout berhasil.']);
    }

    public function user(Request $request): JsonResponse
    {
        return response()->json(['success' => true, 'data' => ['user' => $request->user()], 'message' => 'OK']);
    }
}
PHP;
    }

    private function appServiceProvider(): string
    {
        return <<<'PHP'
<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        //
    }
}
PHP;
    }

    private function baseController(): string
    {
        return <<<'PHP'
<?php

namespace App\Http\Controllers;

abstract class Controller
{
    //
}
PHP;
    }

    private function userModel(): string
    {
        return <<<'PHP'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;
    use HasFactory;
    use Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }
}
PHP;
    }

    private function roleModel(): string
    {
        return <<<'PHP'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected $fillable = [
        'name',
        'description',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
PHP;
    }

    private function roleMiddleware(): string
    {
        return <<<'PHP'
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if (!$user || !$user->role || !in_array($user->role->name, $roles, true)) {
            abort(403, 'Anda tidak memiliki akses ke data ini.');
        }

        return $next($request);
    }
}
PHP;
    }

    private function usersMigration(): string
    {
        return <<<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table): void {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
PHP;
    }

    private function rolesMigration(): string
    {
        return <<<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->string('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};
PHP;
    }

    private function personalAccessTokensMigration(): string
    {
        return <<<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personal_access_tokens', function (Blueprint $table): void {
            $table->id();
            $table->morphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personal_access_tokens');
    }
};
PHP;
    }

    private function roleUserMigration(): string
    {
        return <<<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('role_id')->nullable()->constrained('roles')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('role_id');
        });
    }
};
PHP;
    }

    /** @param array<string, mixed> $schema */
    private function databaseSeeder(array $schema): string
    {
        $roles = var_export(array_map(static fn (array $role): array => [
            'name' => $role['name'],
            'description' => $role['description'],
        ], $schema['roles']), true);

        return <<<PHP
<?php

namespace Database\\Seeders;

use App\\Models\\User;
use Illuminate\\Database\\Seeder;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        \$roles = $roles;

        foreach (\$roles as \$role) {
            DB::table('roles')->updateOrInsert(['name' => \$role['name']], \$role);
        }

        \$adminRoleId = DB::table('roles')->where('name', \$roles[0]['name'])->value('id');

        User::query()->updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin',
                'password' => Hash::make('password123'),
                'role_id' => \$adminRoleId,
            ]
        );
    }
}
PHP;
    }

    /** @param array<string, mixed> $entity @param array<int, array<string, mixed>> $relationships */
    private function model(array $entity, array $relationships): string
    {
        $model = $this->modelName((string) $entity['name']);
        $table = (string) $entity['name'];
        $fillable = var_export(array_column($entity['fields'], 'name'), true);
        $casts = $this->casts($entity['fields']);
        $relationshipMethods = $this->relationshipMethods($table, $relationships);

        return <<<PHP
<?php

namespace App\\Models;

use Illuminate\\Database\\Eloquent\\Model;
use Illuminate\\Database\\Eloquent\\Relations\\BelongsTo;
use Illuminate\\Database\\Eloquent\\Relations\\HasMany;

class $model extends Model
{
    protected \$table = '$table';

    protected \$fillable = $fillable;

    protected \$casts = $casts;

$relationshipMethods
}
PHP;
    }

    /** @param array<int, array<string, mixed>> $fields */
    private function casts(array $fields): string
    {
        $casts = [];
        foreach ($fields as $field) {
            $name = (string) $field['name'];
            $type = (string) $field['type'];
            $cast = match ($type) {
                'integer', 'foreignId' => 'integer',
                'decimal' => 'decimal:2',
                'boolean' => 'boolean',
                'date' => 'date',
                'datetime' => 'datetime',
                'json' => 'array',
                default => null,
            };
            if ($cast) {
                $casts[$name] = $cast;
            }
        }

        return var_export($casts, true);
    }

    /** @param array<int, array<string, mixed>> $relationships */
    private function relationshipMethods(string $table, array $relationships): string
    {
        $methods = [];
        foreach ($relationships as $relationship) {
            if (($relationship['type'] ?? null) === 'many-to-many') {
                continue;
            }

            if (($relationship['to'] ?? null) === $table) {
                $parent = (string) $relationship['from'];
                $method = $this->relationMethodName($parent);
                $model = $this->modelName($parent);
                $foreignKey = (string) $relationship['foreign_key'];
                $methods[] = <<<PHP
    public function $method(): BelongsTo
    {
        return \$this->belongsTo($model::class, '$foreignKey');
    }
PHP;
            }

            if (($relationship['from'] ?? null) === $table && ($relationship['type'] ?? null) === 'one-to-many') {
                $child = (string) $relationship['to'];
                $method = $this->pluralRelationMethodName($child);
                $model = $this->modelName($child);
                $foreignKey = (string) $relationship['foreign_key'];
                $methods[] = <<<PHP
    public function $method(): HasMany
    {
        return \$this->hasMany($model::class, '$foreignKey');
    }
PHP;
            }
        }

        return count($methods) ? implode("\n\n", $methods) . "\n" : '';
    }

    /** @param array<string, mixed> $entity */
    private function controller(array $entity): string
    {
        $model = $this->modelName((string) $entity['name']);
        $var = lcfirst($model);
        $varRef = '$' . $var;

        return <<<PHP
<?php

namespace App\\Http\\Controllers\\Api;

use App\\Http\\Controllers\\Controller;
use App\\Http\\Requests\\Store{$model}Request;
use App\\Http\\Requests\\Update{$model}Request;
use App\\Http\\Resources\\{$model}Resource;
use App\\Models\\$model;
use Illuminate\\Http\\JsonResponse;

class {$model}Controller extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => {$model}Resource::collection($model::query()->latest()->paginate(15)),
            'message' => 'Success',
        ]);
    }

    public function store(Store{$model}Request \$request): JsonResponse
    {
        {$varRef} = $model::create(\$request->validated());

        return response()->json([
            'success' => true,
            'data' => new {$model}Resource({$varRef}),
            'message' => 'Data berhasil dibuat.',
        ], 201);
    }

    public function show($model {$varRef}): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => new {$model}Resource({$varRef}),
            'message' => 'Success',
        ]);
    }

    public function update(Update{$model}Request \$request, $model {$varRef}): JsonResponse
    {
        {$varRef}->update(\$request->validated());

        return response()->json([
            'success' => true,
            'data' => new {$model}Resource({$varRef}->refresh()),
            'message' => 'Data berhasil diperbarui.',
        ]);
    }

    public function destroy($model {$varRef}): JsonResponse
    {
        {$varRef}->delete();

        return response()->json([
            'success' => true,
            'data' => [],
            'message' => 'Data berhasil dihapus.',
        ]);
    }
}
PHP;
    }

    /** @param array<string, mixed> $entity */
    private function request(array $entity, string $type): string
    {
        $model = $this->modelName((string) $entity['name']);
        $rules = [];

        foreach ($entity['fields'] as $field) {
            $rules[$field['name']] = $this->validationRules($entity, $field, $type === 'Update');
        }

        $rulesExport = var_export($rules, true);

        return <<<PHP
<?php

namespace App\\Http\\Requests;

use Illuminate\\Foundation\\Http\\FormRequest;

class {$type}{$model}Request extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return $rulesExport;
    }
}
PHP;
    }

    /** @param array<string, mixed> $entity @param array<string, mixed> $field */
    private function validationRules(array $entity, array $field, bool $update): array
    {
        $rules = [$update ? 'sometimes' : ((bool) $field['required'] ? 'required' : 'nullable')];
        $rules[] = match ($field['type']) {
            'integer', 'foreignId' => 'integer',
            'decimal' => 'numeric',
            'boolean' => 'boolean',
            'date', 'datetime' => 'date',
            'enum' => 'in:' . implode(',', $field['enum_values'] ?? []),
            'json' => 'array',
            default => 'string',
        };

        if (($field['type'] ?? null) === 'string' && !empty($field['max_length'])) {
            $rules[] = 'max:' . (int) $field['max_length'];
        }

        if (!empty($field['unique'])) {
            $rules[] = 'unique:' . $entity['name'] . ',' . $field['name'];
        }

        return $rules;
    }

    /** @param array<string, mixed> $entity */
    private function resource(array $entity): string
    {
        $model = $this->modelName((string) $entity['name']);
        $lines = ["            'id' => \$this->id,"];
        foreach ($entity['fields'] as $field) {
            $name = (string) $field['name'];
            $lines[] = "            '$name' => \$this->$name,";
        }
        $lines[] = "            'created_at' => \$this->created_at,";
        $lines[] = "            'updated_at' => \$this->updated_at,";

        return <<<PHP
<?php

namespace App\\Http\\Resources;

use Illuminate\\Http\\Request;
use Illuminate\\Http\\Resources\\Json\\JsonResource;

class {$model}Resource extends JsonResource
{
    public function toArray(Request \$request): array
    {
        return [
{$this->indentLines($lines)}
        ];
    }
}
PHP;
    }

    /** @param array<string, mixed> $entity @param array<int, array<string, mixed>> $relationships */
    private function entityMigration(array $entity, array $relationships): string
    {
        $table = (string) $entity['name'];
        $lines = ["            \$table->id();"];

        foreach ($entity['fields'] as $field) {
            $lines[] = '            ' . $this->migrationLine($table, $field, $relationships);
        }

        if (!empty($entity['timestamps'])) {
            $lines[] = "            \$table->timestamps();";
        }
        if (!empty($entity['soft_deletes'])) {
            $lines[] = "            \$table->softDeletes();";
        }

        return <<<PHP
<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('$table', function (Blueprint \$table): void {
{$this->indentLines($lines)}
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('$table');
    }
};
PHP;
    }

    /** @param array<string, mixed> $field @param array<int, array<string, mixed>> $relationships */
    private function migrationLine(string $table, array $field, array $relationships): string
    {
        $name = (string) $field['name'];
        $nullable = !empty($field['nullable']) ? '->nullable()' : '';
        $unique = !empty($field['unique']) ? '->unique()' : '';

        if ($field['type'] === 'foreignId') {
            $target = $this->targetTableForForeignKey($table, $name, $relationships);
            $delete = $this->deleteRuleForForeignKey($table, $name, $relationships);

            return "\$table->foreignId('$name')" . $nullable . "->constrained('$target')->$delete();";
        }

        $line = match ($field['type']) {
            'text' => "\$table->text('$name')",
            'integer' => "\$table->integer('$name')",
            'decimal' => "\$table->decimal('$name', 12, 2)",
            'boolean' => "\$table->boolean('$name')",
            'date' => "\$table->date('$name')",
            'datetime' => "\$table->dateTime('$name')",
            'enum' => "\$table->enum('$name', " . $this->phpShortArray($field['enum_values'] ?? []) . ")",
            'json' => "\$table->json('$name')",
            default => "\$table->string('$name', " . (int) ($field['max_length'] ?? 150) . ")",
        };

        return $line . $nullable . $unique . ';';
    }

    /** @param array<int, array<string, mixed>> $relationships */
    private function targetTableForForeignKey(string $table, string $foreignKey, array $relationships): string
    {
        foreach ($relationships as $relationship) {
            if (($relationship['to'] ?? null) === $table && ($relationship['foreign_key'] ?? null) === $foreignKey) {
                return (string) $relationship['from'];
            }
        }

        return str_ends_with($foreignKey, '_id') ? substr($foreignKey, 0, -3) . 's' : $table;
    }

    /** @param array<int, array<string, mixed>> $relationships */
    private function deleteRuleForForeignKey(string $table, string $foreignKey, array $relationships): string
    {
        foreach ($relationships as $relationship) {
            if (($relationship['to'] ?? null) !== $table || ($relationship['foreign_key'] ?? null) !== $foreignKey) {
                continue;
            }

            return match ($relationship['on_delete'] ?? 'cascade') {
                'set null' => 'nullOnDelete',
                'restrict' => 'restrictOnDelete',
                default => 'cascadeOnDelete',
            };
        }

        return 'cascadeOnDelete';
    }

    private function testCase(): string
    {
        return <<<'PHP'
<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    //
}
PHP;
    }

    /** @param array<string, mixed> $entity */
    private function featureTest(array $entity): string
    {
        $model = $this->modelName((string) $entity['name']);
        $route = (string) $entity['name'];

        return <<<PHP
<?php

namespace Tests\\Feature;

use Tests\\TestCase;

class {$model}ApiTest extends TestCase
{
    public function test_index_requires_authentication(): void
    {
        \$this->getJson('/api/$route')->assertUnauthorized();
    }
}
PHP;
    }

    /** @param array<string, mixed> $schema */
    private function openapi(array $schema): string
    {
        $paths = [
            '  /api/register:',
            '    post:',
            '      summary: Register user',
            '      responses:',
            '        "201": { description: Registrasi berhasil }',
            '  /api/login:',
            '    post:',
            '      summary: Login user',
            '      responses:',
            '        "200": { description: Login berhasil }',
        ];

        foreach ($schema['entities'] as $entity) {
            $name = (string) $entity['name'];
            $title = $this->modelName($name);
            $paths[] = "  /api/$name:";
            $paths[] = "    get:";
            $paths[] = "      summary: List $title";
            $paths[] = '      security: [{ bearerAuth: [] }]';
            $paths[] = '      responses:';
            $paths[] = '        "200": { description: Success }';
            $paths[] = "    post:";
            $paths[] = "      summary: Create $title";
            $paths[] = '      security: [{ bearerAuth: [] }]';
            $paths[] = '      responses:';
            $paths[] = '        "201": { description: Data berhasil dibuat }';
            $paths[] = "  /api/$name/{id}:";
            $paths[] = "    get:";
            $paths[] = "      summary: Show $title";
            $paths[] = '      security: [{ bearerAuth: [] }]';
            $paths[] = '      responses:';
            $paths[] = '        "200": { description: Success }';
            $paths[] = "    put:";
            $paths[] = "      summary: Update $title";
            $paths[] = '      security: [{ bearerAuth: [] }]';
            $paths[] = '      responses:';
            $paths[] = '        "200": { description: Data berhasil diperbarui }';
            $paths[] = "    delete:";
            $paths[] = "      summary: Delete $title";
            $paths[] = '      security: [{ bearerAuth: [] }]';
            $paths[] = '      responses:';
            $paths[] = '        "200": { description: Data berhasil dihapus }';
        }

        return "openapi: 3.0.3\n"
            . "info:\n"
            . "  title: " . $schema['app_name'] . "\n"
            . "  version: 1.0.0\n"
            . "servers:\n"
            . "  - url: http://localhost:8000\n"
            . "components:\n"
            . "  securitySchemes:\n"
            . "    bearerAuth:\n"
            . "      type: http\n"
            . "      scheme: bearer\n"
            . "paths:\n"
            . implode("\n", $paths)
            . "\n";
    }

    /** @param array<string, mixed> $schema */
    private function technologyProfile(array $schema): array
    {
        $profile = [
            'backend_framework' => 'laravel13',
            'frontend_preset' => 'none',
            'ui_preset' => 'tailwind_daisyui',
            'auth_preset' => 'sanctum_token',
            'docs_preset' => 'openapi_yaml',
            'api_style' => 'rest_openapi',
            'data_layer' => 'mysql',
            'deployment_preset' => 'local_zip',
            'ai_preset' => 'local_rules',
            'include_admin_starter' => true,
            'include_api_tests' => true,
            'include_ui_builder' => true,
            'include_observability' => true,
            'include_queue' => false,
            'include_multi_tenant' => false,
        ];

        foreach ((array) ($schema['assumptions'] ?? []) as $assumption) {
            $text = (string) $assumption;
            if (preg_match('/backend=([^,]+), frontend=([^,]+), ui=([^,]+), auth=([^,]+), docs=([^,\.]+)(?:, api=([^,\.]+), data=([^,\.]+), deploy=([^,\.]+), ai=([^\.]+))?/', $text, $matches)) {
                $profile['backend_framework'] = trim($matches[1]);
                $profile['frontend_preset'] = trim($matches[2]);
                $profile['ui_preset'] = trim($matches[3]);
                $profile['auth_preset'] = trim($matches[4]);
                $profile['docs_preset'] = trim($matches[5]);
                $profile['api_style'] = trim($matches[6] ?? $profile['api_style']);
                $profile['data_layer'] = trim($matches[7] ?? $profile['data_layer']);
                $profile['deployment_preset'] = trim($matches[8] ?? $profile['deployment_preset']);
                $profile['ai_preset'] = trim($matches[9] ?? $profile['ai_preset']);
            }
            if (str_contains($text, 'does not include admin starter')) {
                $profile['include_admin_starter'] = false;
            }
            if (str_contains($text, 'may skip API test skeletons')) {
                $profile['include_api_tests'] = false;
            }
            if (str_contains($text, 'skip UI builder handoff')) {
                $profile['include_ui_builder'] = false;
            }
            if (str_contains($text, 'skip observability checklist')) {
                $profile['include_observability'] = false;
            }
            if (str_contains($text, 'queue and background job')) {
                $profile['include_queue'] = true;
            }
            if (str_contains($text, 'multi-tenant architecture')) {
                $profile['include_multi_tenant'] = true;
            }
        }

        return $profile;
    }

    /** @param array<string, mixed> $schema */
    private function technologyProfileDoc(array $schema): string
    {
        $profile = $this->technologyProfile($schema);
        $admin = $profile['include_admin_starter'] ? 'included as implementation notes' : 'not requested';
        $tests = $profile['include_api_tests'] ? 'included' : 'optional';
        $uiBuilder = $profile['include_ui_builder'] ? 'handoff notes included' : 'not requested';
        $observability = $profile['include_observability'] ? 'checklist included' : 'optional';
        $queue = $profile['include_queue'] ? 'recommended' : 'not required for MVP';
        $tenant = $profile['include_multi_tenant'] ? 'recommended' : 'single tenant';

        return <<<MD
# Technology Profile

Generated from DevMatrix technology options.

| Area | Selection |
| --- | --- |
| Backend | {$profile['backend_framework']} |
| Frontend preset | {$profile['frontend_preset']} |
| UI preset | {$profile['ui_preset']} |
| Auth | {$profile['auth_preset']} |
| Docs | {$profile['docs_preset']} |
| API style | {$profile['api_style']} |
| Data layer | {$profile['data_layer']} |
| Deployment | {$profile['deployment_preset']} |
| AI preset | {$profile['ai_preset']} |
| Admin starter | $admin |
| API tests | $tests |
| UI builder | $uiBuilder |
| Observability | $observability |
| Queue | $queue |
| Tenancy | $tenant |

## Integration notes
- Keep Laravel as the source of truth for API contracts, validation, auth, and RBAC.
- Use the frontend preset as a companion app or Blade starter, depending on the selected option.
- Review generated migrations and relationship behavior before production deployment.
MD;
    }

    /** @param array<string, mixed> $schema */
    private function uiBlueprintJson(array $schema): string
    {
        $items = (array) ($schema['ui_blueprint'] ?? []);
        if (!$items) {
            $items = [
                ['id' => 'header-default', 'category' => 'header', 'name' => 'App topbar', 'description' => 'Header utama aplikasi.'],
                ['id' => 'hero-default', 'category' => 'hero', 'name' => 'Product hero', 'description' => 'Hero produk dengan CTA.'],
                ['id' => 'dashboard-default', 'category' => 'dashboard', 'name' => 'KPI cards', 'description' => 'Ringkasan metrik utama.'],
                ['id' => 'table-default', 'category' => 'table', 'name' => 'Data table', 'description' => 'Tabel data CRUD.'],
                ['id' => 'footer-default', 'category' => 'footer', 'name' => 'Simple footer', 'description' => 'Footer ringan.'],
            ];
        }

        return \dmx_safe_json_encode([
            'app_name' => $schema['app_name'] ?? 'Generated App',
            'generated_by' => 'DevMatrix UI Builder',
            'components' => array_values($items),
        ]);
    }

    /**
     * @param array<string, mixed> $schema
     * @return array<string, string>
     */
    private function frontendFiles(array $schema): array
    {
        $profile = $this->technologyProfile($schema);
        if (($profile['frontend_preset'] ?? 'none') === 'none' && empty($profile['include_ui_builder'])) {
            return [
                'frontend/README.md' => "# Frontend Handoff\n\nFrontend tidak dipilih. API backend tetap siap digunakan.\n",
            ];
        }

        $appName = (string) ($schema['app_name'] ?? 'Generated App');
        $components = (array) ($schema['ui_blueprint'] ?? []);
        if (!$components) {
            $components = [
                ['category' => 'header', 'name' => 'App topbar'],
                ['category' => 'hero', 'name' => 'Product hero'],
                ['category' => 'dashboard', 'name' => 'KPI cards'],
                ['category' => 'table', 'name' => 'Data table'],
                ['category' => 'footer', 'name' => 'Simple footer'],
            ];
        }
        $componentRows = implode("\n", array_map(static function (array $component): string {
            $category = addslashes((string) ($component['category'] ?? 'component'));
            $name = addslashes((string) ($component['name'] ?? 'Component'));

            return "  { category: '$category', name: '$name' },";
        }, $components));
        $entities = implode("\n", array_map(static function (array $entity): string {
            $name = addslashes((string) ($entity['name'] ?? 'items'));
            $label = addslashes((string) ($entity['label'] ?? $name));

            return "  { name: '$name', label: '$label' },";
        }, (array) ($schema['entities'] ?? [])));

        $package = \dmx_safe_json_encode([
            'name' => \dmx_slug($appName) . '-frontend',
            'private' => true,
            'version' => '1.0.0',
            'type' => 'module',
            'scripts' => [
                'dev' => 'vite --host 127.0.0.1',
                'build' => 'vite build',
                'preview' => 'vite preview',
            ],
            'dependencies' => [
                '@vitejs/plugin-react' => '^5.0',
                'vite' => '^7.0',
                'react' => '^19.2',
                'react-dom' => '^19.2',
                'lucide-react' => '^0.468.0',
            ],
            'devDependencies' => [],
        ]);

        $readme = <<<MD
# $appName Frontend

Starter frontend dibuat oleh DevMatrix UI Builder.

## Jalankan
1. npm install
2. npm run dev
3. set API base URL ke backend Laravel hasil generate

Preset frontend: {$profile['frontend_preset']}
UI preset: {$profile['ui_preset']}
MD;

        $app = <<<JS
import React from 'react';
import { createRoot } from 'react-dom/client';
import { Boxes, Database, ShieldCheck, Wand2 } from 'lucide-react';
import './styles.css';

const components = [
$componentRows
];

const entities = [
$entities
];

function App() {
  return (
    <main className="app-shell">
      <header className="topbar">
        <strong>$appName</strong>
        <nav>
          <a href="#builder">Builder</a>
          <a href="#database">Database</a>
          <a href="#api">API</a>
        </nav>
      </header>
      <section className="hero">
        <span>Generated by DevMatrix</span>
        <h1>Frontend dan backend starter siap dikembangkan.</h1>
        <p>Blueprint UI, data model, API contract, dan teknologi sudah disiapkan dalam satu paket.</p>
      </section>
      <section id="builder" className="grid">
        {components.map((item, index) => (
          <article className="card" key={item.name + '-' + index}>
            <Wand2 size={20} />
            <small>{item.category}</small>
            <strong>{item.name}</strong>
          </article>
        ))}
      </section>
      <section id="database" className="panel">
        <div><Database size={22} /><h2>Database model</h2></div>
        <div className="entity-row">
          {entities.map((entity) => <span key={entity.name}>{entity.label}</span>)}
        </div>
      </section>
      <section id="api" className="panel split">
        <div><Boxes size={22} /><h2>API handoff</h2><p>Gunakan docs/openapi.yaml dari backend sebagai kontrak integrasi.</p></div>
        <div><ShieldCheck size={22} /><h2>Security first</h2><p>Auth, RBAC, validation, dan audit log menjadi baseline.</p></div>
      </section>
    </main>
  );
}

createRoot(document.getElementById('root')).render(<App />);
JS;

        $css = <<<'CSS'
:root {
  color-scheme: light dark;
  font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
  background: #f6f8f9;
  color: #152024;
}

body {
  margin: 0;
}

a {
  color: inherit;
  text-decoration: none;
}

.app-shell {
  width: min(1180px, calc(100% - 28px));
  margin: 0 auto;
  padding: 18px 0 48px;
}

.topbar,
.panel,
.card {
  border: 1px solid rgba(21, 32, 36, 0.1);
  border-radius: 10px;
  background: rgba(255, 255, 255, 0.88);
  box-shadow: 0 18px 48px rgba(21, 32, 36, 0.08);
}

.topbar {
  min-height: 62px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 16px;
}

.topbar nav {
  display: flex;
  gap: 14px;
  color: #65737b;
  font-size: 14px;
}

.hero {
  padding: 56px 0 28px;
}

.hero span {
  color: #0f8b8d;
  font-weight: 800;
}

.hero h1 {
  max-width: 760px;
  margin: 10px 0;
  font-size: clamp(36px, 7vw, 72px);
  line-height: 1;
}

.hero p {
  max-width: 640px;
  color: #65737b;
  font-size: 18px;
  line-height: 1.7;
}

.grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(190px, 1fr));
  gap: 12px;
}

.card {
  min-height: 120px;
  display: grid;
  align-content: start;
  gap: 8px;
  padding: 16px;
}

.card small {
  color: #65737b;
  text-transform: uppercase;
  font-weight: 800;
}

.panel {
  margin-top: 16px;
  padding: 18px;
}

.panel > div:first-child {
  display: flex;
  gap: 10px;
  align-items: center;
}

.entity-row {
  display: flex;
  flex-wrap: wrap;
  gap: 9px;
  margin-top: 12px;
}

.entity-row span {
  border-radius: 999px;
  background: #e8f4f4;
  color: #0a6b6d;
  padding: 8px 10px;
  font-weight: 700;
}

.split {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
}

@media (prefers-color-scheme: dark) {
  :root {
    background: #080c10;
    color: #f2f7f7;
  }

  .topbar,
  .panel,
  .card {
    background: rgba(16, 22, 27, 0.88);
    border-color: rgba(160, 180, 190, 0.16);
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.34);
  }

  .hero p,
  .topbar nav,
  .card small {
    color: #9dafb7;
  }

  .entity-row span {
    background: rgba(43, 214, 196, 0.12);
    color: #8cf0e4;
  }
}

@media (max-width: 720px) {
  .topbar,
  .split {
    grid-template-columns: 1fr;
  }

  .topbar {
    align-items: flex-start;
    flex-direction: column;
    gap: 10px;
    padding: 12px;
  }
}
CSS;

        return [
            'frontend/package.json' => $package,
            'frontend/index.html' => '<div id="root"></div><script type="module" src="/src/App.jsx"></script>' . "\n",
            'frontend/src/App.jsx' => $app,
            'frontend/src/styles.css' => $css,
            'frontend/README.md' => $readme,
        ];
    }

    /** @param array<string, mixed> $schema */
    private function readme(array $schema): string
    {
        $name = (string) $schema['app_name'];
        $profile = $this->technologyProfile($schema);
        $techSummary = $profile['backend_framework'] . ' / ' . $profile['frontend_preset'] . ' / ' . $profile['ui_preset'] . ' / ' . $profile['auth_preset'];

        return <<<MD
# $name

Generated Laravel REST API starter by DevMatrix.

## Technology profile
$techSummary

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
MD;
    }

    private function write(string $base, string $relative, string $content): void
    {
        $path = $base . '/' . str_replace('\\', '/', $relative);
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        file_put_contents($path, $content);
    }

    private function prepareDirectory(string $path): void
    {
        $normalizedPath = str_replace('\\', '/', $path);
        $normalizedRoot = str_replace('\\', '/', DMX_GENERATED);

        if (!str_starts_with($normalizedPath, $normalizedRoot)) {
            throw new RuntimeException('Refuse to prepare directory outside generated storage.');
        }

        if (is_dir($path)) {
            $this->removeDirectory($path);
        }

        mkdir($path, 0775, true);
    }

    private function removeDirectory(string $path): void
    {
        $items = array_diff(scandir($path) ?: [], ['.', '..']);
        foreach ($items as $item) {
            $itemPath = $path . '/' . $item;
            is_dir($itemPath) ? $this->removeDirectory($itemPath) : unlink($itemPath);
        }
        rmdir($path);
    }

    private function zipDirectory(string $source, string $zipPath): void
    {
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Tidak bisa membuat ZIP output.');
        }

        foreach ($this->flatFiles($source) as $file) {
            $relative = str_replace('\\', '/', substr($file, strlen($source) + 1));
            $zip->addFile($file, basename($source) . '/' . $relative);
        }

        $zip->close();
    }

    /** @return array<int, string> */
    private function flatFiles(string $source): array
    {
        $files = [];
        $items = array_diff(scandir($source) ?: [], ['.', '..']);

        foreach ($items as $item) {
            $path = $source . '/' . $item;
            if (is_dir($path)) {
                $files = array_merge($files, $this->flatFiles($path));
            } else {
                $files[] = $path;
            }
        }

        return $files;
    }

    /** @return array<int, array<string, mixed>> */
    private function tree(string $base): array
    {
        $nodes = [];
        $items = array_diff(scandir($base) ?: [], ['.', '..']);
        sort($items);

        foreach ($items as $item) {
            $path = $base . '/' . $item;
            $nodes[] = is_dir($path)
                ? ['name' => $item, 'type' => 'directory', 'children' => $this->tree($path)]
                : ['name' => $item, 'type' => 'file', 'size' => filesize($path) ?: 0];
        }

        return $nodes;
    }

    /** @return array<string, string> */
    private function previews(string $base): array
    {
        $files = ['routes/api.php', 'docs/openapi.yaml', 'docs/technology-profile.md', 'frontend/src/App.jsx', 'frontend/README.md', 'README.md', 'composer.json'];
        $previews = [];
        foreach ($files as $file) {
            $path = $base . '/' . $file;
            if (is_file($path)) {
                $previews[$file] = substr((string) file_get_contents($path), 0, 6000);
            }
        }

        return $previews;
    }

    /** @param array<int, string> $lines */
    private function indentLines(array $lines): string
    {
        return implode("\n", $lines);
    }

    /** @param array<int, string> $values */
    private function phpShortArray(array $values): string
    {
        return '[' . implode(', ', array_map(static fn (string $value): string => "'" . addslashes($value) . "'", $values)) . ']';
    }

    private function modelName(string $table): string
    {
        $special = [
            'classes' => 'SchoolClass',
            'leaves' => 'LeaveRequest',
        ];
        if (isset($special[$table])) {
            return $special[$table];
        }

        return $this->studly($this->singularize($table));
    }

    private function relationMethodName(string $table): string
    {
        return lcfirst($this->modelName($table));
    }

    private function pluralRelationMethodName(string $table): string
    {
        if ($table === 'classes') {
            return 'schoolClasses';
        }

        return lcfirst($this->studly($table));
    }

    private function studly(string $value): string
    {
        return str_replace(' ', '', ucwords(str_replace('_', ' ', $value)));
    }

    private function singularize(string $value): string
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
}
