<?php
declare(strict_types=1);

namespace DevMatrix\Services;

final class Store
{
    private string $path;

    /** @var array<string, mixed> */
    private array $data = [];

    public function __construct(?string $path = null)
    {
        $this->path = $path ?: DMX_STORAGE . '/database.json';

        if (!is_file($this->path)) {
            $this->data = $this->initialData();
            $this->save();
        }

        $decoded = $this->readData();
        $this->data = is_array($decoded) ? $decoded : $this->initialData();
        $this->ensureCollections();
    }

    public function reset(): void
    {
        $this->data = $this->initialData();
        $this->save();
    }

    /** @return array<string, mixed> */
    public function data(): array
    {
        return $this->data;
    }

    /** @return array<int, array<string, mixed>> */
    public function all(string $collection): array
    {
        return array_values($this->data[$collection] ?? []);
    }

    /** @return array<string, mixed>|null */
    public function find(string $collection, string $id): ?array
    {
        foreach ($this->all($collection) as $row) {
            if (($row['id'] ?? null) === $id) {
                return $row;
            }
        }

        return null;
    }

    /** @return array<string, mixed>|null */
    public function findBy(string $collection, string $field, mixed $value): ?array
    {
        foreach ($this->all($collection) as $row) {
            if (($row[$field] ?? null) === $value) {
                return $row;
            }
        }

        return null;
    }

    /** @param array<string, mixed> $row */
    public function insert(string $collection, array $row): array
    {
        $row['id'] ??= \dmx_uuid();
        $this->data[$collection][] = $row;
        $this->save();

        return $row;
    }

    /** @param array<string, mixed> $changes */
    public function update(string $collection, string $id, array $changes): ?array
    {
        foreach ($this->data[$collection] as $index => $row) {
            if (($row['id'] ?? null) !== $id) {
                continue;
            }

            $this->data[$collection][$index] = array_merge($row, $changes);
            $this->save();

            return $this->data[$collection][$index];
        }

        return null;
    }

    public function save(): void
    {
        $handle = fopen($this->path, 'c+');
        if (!$handle) {
            return;
        }

        flock($handle, LOCK_EX);
        ftruncate($handle, 0);
        rewind($handle);
        fwrite($handle, \dmx_safe_json_encode($this->data));
        fflush($handle);
        flock($handle, LOCK_UN);
        fclose($handle);
    }

    /** @return array<string, mixed>|null */
    public function userByToken(?string $token): ?array
    {
        if (!$token) {
            return null;
        }

        foreach ($this->all('sessions') as $session) {
            if (!empty($session['expires_at']) && strtotime((string) $session['expires_at']) < time()) {
                continue;
            }
            if (($session['token'] ?? null) === $token) {
                $user = $this->find('users', (string) $session['user_id']);
                if ($user) {
                    $user['admin_verified'] = (bool) ($session['admin_verified'] ?? false);
                }

                return $user;
            }
        }

        return null;
    }

    /** @param array<string, mixed> $metadata */
    public function createSession(string $userId, array $metadata = []): string
    {
        $token = bin2hex(random_bytes(32));
        $this->insert('sessions', array_merge([
            'id' => \dmx_uuid(),
            'user_id' => $userId,
            'token' => $token,
            'admin_verified' => false,
            'created_at' => \dmx_now(),
            'expires_at' => gmdate('c', time() + (60 * 60 * 24 * 30)),
        ], $metadata));

        return $token;
    }

    public function deleteSession(string $token): void
    {
        $this->data['sessions'] = array_values(array_filter($this->all('sessions'), static function (array $session) use ($token): bool {
            return ($session['token'] ?? null) !== $token;
        }));
        $this->save();
    }

    /** @return array<string, mixed> */
    public function currentUsage(string $userId): array
    {
        $start = gmdate('Y-m-01');
        $end = gmdate('Y-m-t');

        foreach ($this->all('usage_periods') as $usage) {
            if (($usage['user_id'] ?? null) === $userId && ($usage['period_start'] ?? null) === $start) {
                return $usage;
            }
        }

        return $this->insert('usage_periods', [
            'id' => \dmx_uuid(),
            'user_id' => $userId,
            'period_start' => $start,
            'period_end' => $end,
            'project_count' => $this->activeProjectCount($userId),
            'ai_parse_count' => 0,
            'generation_count' => 0,
            'download_count' => 0,
        ]);
    }

    public function incrementUsage(string $userId, string $field): array
    {
        $usage = $this->currentUsage($userId);
        $usage[$field] = (int) ($usage[$field] ?? 0) + 1;
        $usage['project_count'] = $this->activeProjectCount($userId);

        return $this->update('usage_periods', (string) $usage['id'], $usage) ?: $usage;
    }

    public function activeProjectCount(string $userId): int
    {
        $count = 0;
        foreach ($this->all('projects') as $project) {
            if (($project['user_id'] ?? null) === $userId && empty($project['deleted_at'])) {
                $count++;
            }
        }

        return $count;
    }

    /** @return array<int, array<string, mixed>> */
    public function projectsForUser(string $userId): array
    {
        $projects = array_filter($this->all('projects'), static function (array $project) use ($userId): bool {
            return ($project['user_id'] ?? null) === $userId && empty($project['deleted_at']);
        });

        usort($projects, static fn (array $a, array $b): int => strcmp((string) $b['created_at'], (string) $a['created_at']));

        return array_values($projects);
    }

    /** @return array<int, array<string, mixed>> */
    public function schemasForProject(string $projectId): array
    {
        $schemas = array_filter($this->all('project_schemas'), static function (array $schema) use ($projectId): bool {
            return ($schema['project_id'] ?? null) === $projectId;
        });

        usort($schemas, static fn (array $a, array $b): int => ((int) $b['version_number']) <=> ((int) $a['version_number']));

        return array_values($schemas);
    }

    /** @return array<string, mixed>|null */
    public function latestSchemaForProject(string $projectId): ?array
    {
        $schemas = $this->schemasForProject($projectId);

        return $schemas[0] ?? null;
    }

    /** @return array<int, array<string, mixed>> */
    public function generationsForProject(string $projectId): array
    {
        $generations = array_filter($this->all('generations'), static function (array $generation) use ($projectId): bool {
            return ($generation['project_id'] ?? null) === $projectId;
        });

        usort($generations, static fn (array $a, array $b): int => strcmp((string) $b['created_at'], (string) $a['created_at']));

        return array_values($generations);
    }

    /** @param array<string, mixed> $metadata */
    public function audit(?string $userId, string $eventName, ?string $entityType = null, ?string $entityId = null, array $metadata = []): void
    {
        $this->insert('audit_events', [
            'id' => \dmx_uuid(),
            'user_id' => $userId,
            'event_name' => $eventName,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'metadata' => $metadata,
            'created_at' => \dmx_now(),
        ]);
    }

    public function countRecentAudit(?string $userId, string $eventName, int $windowSeconds): int
    {
        $threshold = time() - $windowSeconds;
        $count = 0;

        foreach ($this->all('audit_events') as $event) {
            if (($event['event_name'] ?? null) !== $eventName) {
                continue;
            }
            if ($userId !== null && ($event['user_id'] ?? null) !== $userId) {
                continue;
            }
            if (strtotime((string) ($event['created_at'] ?? '')) >= $threshold) {
                $count++;
            }
        }

        return $count;
    }

    /** @return array<int, array<string, mixed>> */
    public function recentAuditEvents(?string $userId, int $limit = 8): array
    {
        $events = array_filter($this->all('audit_events'), static function (array $event) use ($userId): bool {
            return $userId === null || ($event['user_id'] ?? null) === $userId;
        });

        usort($events, static fn (array $a, array $b): int => strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? '')));

        return array_slice(array_values($events), 0, $limit);
    }

    /** @return array<string, mixed> */
    private function initialData(): array
    {
        $userId = \dmx_uuid();

        return [
            'users' => [[
                'id' => $userId,
                'name' => 'Demo DevMatrix',
                'email' => 'demo@devmatrix.local',
                'password_hash' => password_hash('password123', PASSWORD_BCRYPT),
                'plan' => 'free',
                'is_admin' => true,
                'status' => 'active',
                'membership_status' => 'trial',
                'billing_status' => 'trialing',
                'trial_started_at' => \dmx_now(),
                'trial_ends_at' => gmdate('c', time() + (60 * 60 * 24 * 14)),
                'next_billing_at' => null,
                'created_at' => \dmx_now(),
                'updated_at' => \dmx_now(),
            ]],
            'sessions' => [],
            'projects' => [],
            'project_schemas' => [],
            'generations' => [],
            'usage_periods' => [],
            'ai_parse_logs' => [],
            'download_logs' => [],
            'audit_events' => [],
            'feedback' => [],
            'payments' => [],
            'invoices' => [],
            'deployments' => [],
            'membership_plans' => [
                [
                    'id' => 'free',
                    'name' => 'Free Beta',
                    'monthly_price' => 0,
                    'project_limit' => 3,
                    'parse_limit' => 5,
                    'generation_limit' => 5,
                    'status' => 'active',
                ],
                [
                    'id' => 'pro',
                    'name' => 'Pro',
                    'monthly_price' => null,
                    'project_limit' => 25,
                    'parse_limit' => 100,
                    'generation_limit' => 60,
                    'status' => 'research',
                ],
                [
                    'id' => 'team',
                    'name' => 'Team',
                    'monthly_price' => null,
                    'project_limit' => 100,
                    'parse_limit' => 500,
                    'generation_limit' => 250,
                    'status' => 'roadmap',
                ],
            ],
        ];
    }

    /** @return array<string, mixed>|null */
    private function readData(): ?array
    {
        $handle = fopen($this->path, 'r');
        if (!$handle) {
            return null;
        }

        flock($handle, LOCK_SH);
        $contents = stream_get_contents($handle);
        flock($handle, LOCK_UN);
        fclose($handle);

        $decoded = json_decode((string) $contents, true);

        return is_array($decoded) ? $decoded : null;
    }

    private function ensureCollections(): void
    {
        $changed = false;
        foreach (array_keys($this->initialData()) as $collection) {
            if (!isset($this->data[$collection])) {
                $this->data[$collection] = [];
                $changed = true;
            }
        }

        foreach ($this->data['users'] as $index => $user) {
            if (!array_key_exists('plan', $user)) {
                $this->data['users'][$index]['plan'] = 'free';
                $changed = true;
            }
            if (!array_key_exists('status', $user)) {
                $this->data['users'][$index]['status'] = 'active';
                $changed = true;
            }
            if (!array_key_exists('is_admin', $user)) {
                $this->data['users'][$index]['is_admin'] = (($user['email'] ?? '') === 'demo@devmatrix.local');
                $changed = true;
            }
            if (!array_key_exists('membership_status', $user)) {
                $this->data['users'][$index]['membership_status'] = 'trial';
                $changed = true;
            }
            if (!array_key_exists('billing_status', $user)) {
                $this->data['users'][$index]['billing_status'] = 'trialing';
                $changed = true;
            }
            if (!array_key_exists('trial_started_at', $user)) {
                $this->data['users'][$index]['trial_started_at'] = $user['created_at'] ?? \dmx_now();
                $changed = true;
            }
            if (!array_key_exists('trial_ends_at', $user)) {
                $this->data['users'][$index]['trial_ends_at'] = gmdate('c', time() + (60 * 60 * 24 * 14));
                $changed = true;
            }
            if (!array_key_exists('next_billing_at', $user)) {
                $this->data['users'][$index]['next_billing_at'] = null;
                $changed = true;
            }
        }

        if ($changed) {
            $this->save();
        }
    }
}
