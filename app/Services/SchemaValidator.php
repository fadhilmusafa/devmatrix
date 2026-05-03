<?php
declare(strict_types=1);

namespace DevMatrix\Services;

final class SchemaValidator
{
    private const FIELD_TYPES = ['string', 'text', 'integer', 'decimal', 'boolean', 'date', 'datetime', 'enum', 'foreignId', 'json'];
    private const RELATION_TYPES = ['one-to-one', 'one-to-many', 'many-to-many'];
    private const ACTIONS = ['create', 'read', 'update', 'delete'];

    /** @param array<string, mixed> $schema */
    public function validate(array $schema): array
    {
        $schema = $this->normalize($schema);
        $errors = [];
        $warnings = [];

        if (strlen((string) ($schema['app_name'] ?? '')) < 3) {
            $errors[] = 'app_name minimal 3 karakter.';
        }

        if (($schema['schema_version'] ?? null) !== '1.0') {
            $errors[] = 'schema_version harus 1.0.';
        }

        if (($schema['framework'] ?? null) !== 'laravel') {
            $errors[] = 'MVP hanya mendukung framework laravel.';
        }

        if (!in_array(($schema['database'] ?? null), ['mysql', 'postgresql'], true)) {
            $errors[] = 'database harus mysql atau postgresql.';
        }

        $roleNames = [];
        foreach ($schema['roles'] as $roleIndex => $role) {
            $name = (string) ($role['name'] ?? '');
            $this->validateName($name, "roles.$roleIndex.name", $errors);
            if (isset($roleNames[$name])) {
                $errors[] = "Role duplikat: $name.";
            }
            $roleNames[$name] = true;
        }

        $entityNames = [];
        foreach ($schema['entities'] as $entityIndex => $entity) {
            $entityName = (string) ($entity['name'] ?? '');
            $this->validateName($entityName, "entities.$entityIndex.name", $errors);
            if (isset($entityNames[$entityName])) {
                $errors[] = "Entity duplikat: $entityName.";
            }
            $entityNames[$entityName] = true;

            $fields = $entity['fields'] ?? [];
            if (!is_array($fields) || count($fields) === 0) {
                $warnings[] = "Entity $entityName belum punya field custom.";
                continue;
            }

            $fieldNames = [];
            foreach ($fields as $fieldIndex => $field) {
                if (!is_array($field)) {
                    $errors[] = "Field pada $entityName harus object.";
                    continue;
                }

                $fieldName = (string) ($field['name'] ?? '');
                $this->validateName($fieldName, "entities.$entityIndex.fields.$fieldIndex.name", $errors);
                if (isset($fieldNames[$fieldName])) {
                    $errors[] = "Field duplikat pada $entityName: $fieldName.";
                }
                $fieldNames[$fieldName] = true;

                $type = (string) ($field['type'] ?? '');
                if (!in_array($type, self::FIELD_TYPES, true)) {
                    $errors[] = "Field $entityName.$fieldName memakai tipe tidak didukung: $type.";
                }

                if ($type === 'enum' && empty($field['enum_values'])) {
                    $errors[] = "Field enum $entityName.$fieldName wajib punya enum_values.";
                }
            }
        }

        foreach ($schema['relationships'] as $index => $relationship) {
            $from = (string) ($relationship['from'] ?? '');
            $to = (string) ($relationship['to'] ?? '');
            $type = (string) ($relationship['type'] ?? '');

            if (!isset($entityNames[$from])) {
                $errors[] = "Relasi #$index invalid: entity asal $from tidak ditemukan.";
            }
            if (!isset($entityNames[$to])) {
                $errors[] = "Relasi #$index invalid: entity tujuan $to tidak ditemukan.";
            }
            if (!in_array($type, self::RELATION_TYPES, true)) {
                $errors[] = "Relasi #$index memakai tipe tidak didukung: $type.";
            }
        }

        foreach ($schema['permissions'] as $index => $permission) {
            $role = (string) ($permission['role'] ?? '');
            $entity = (string) ($permission['entity'] ?? '');
            $actions = $permission['actions'] ?? [];

            if (!isset($roleNames[$role])) {
                $errors[] = "Permission #$index invalid: role $role tidak ditemukan.";
            }
            if (!isset($entityNames[$entity])) {
                $errors[] = "Permission #$index invalid: entity $entity tidak ditemukan.";
            }
            if (!is_array($actions) || count($actions) === 0) {
                $warnings[] = "Permission $role -> $entity belum punya action.";
                continue;
            }
            foreach ($actions as $action) {
                if (!in_array($action, self::ACTIONS, true)) {
                    $errors[] = "Permission $role -> $entity memakai action invalid: $action.";
                }
            }
        }

        return [
            'valid' => count($errors) === 0,
            'errors' => $errors,
            'warnings' => $warnings,
            'schema' => $schema,
        ];
    }

    /** @param array<string, mixed> $schema */
    public function normalize(array $schema): array
    {
        $schema['app_name'] = trim((string) ($schema['app_name'] ?? 'DevMatrix API'));
        $schema['schema_version'] = '1.0';
        $schema['language'] = in_array(($schema['language'] ?? 'id'), ['id', 'en'], true) ? $schema['language'] : 'id';
        $schema['framework'] = 'laravel';
        $schema['database'] = in_array(($schema['database'] ?? 'mysql'), ['mysql', 'postgresql'], true)
            ? $schema['database']
            : 'mysql';

        $schema['roles'] = array_values(array_map(function (array $role): array {
            $name = \dmx_normalize_snake((string) ($role['name'] ?? 'user'));

            return [
                'name' => $name,
                'description' => trim((string) ($role['description'] ?? "Role $name.")),
            ];
        }, is_array($schema['roles'] ?? null) ? $schema['roles'] : []));

        if (count($schema['roles']) === 0) {
            $schema['roles'][] = ['name' => 'admin', 'description' => 'Mengelola seluruh data.'];
        }

        $schema['entities'] = array_values(array_map(function (array $entity): array {
            $name = $this->pluralize(\dmx_normalize_snake((string) ($entity['name'] ?? 'items')));
            $fields = is_array($entity['fields'] ?? null) ? $entity['fields'] : [];
            $normalizedFields = [];

            foreach ($fields as $field) {
                if (!is_array($field)) {
                    continue;
                }

                $type = (string) ($field['type'] ?? 'string');
                if (!in_array($type, self::FIELD_TYPES, true)) {
                    $type = 'string';
                }

                $fieldName = \dmx_normalize_snake((string) ($field['name'] ?? 'name'));
                $required = (bool) ($field['required'] ?? false);
                $unique = (bool) ($field['unique'] ?? false);
                $nullable = array_key_exists('nullable', $field) ? (bool) $field['nullable'] : !$required;
                $maxLength = $field['max_length'] ?? ($type === 'string' ? 150 : null);
                $rules = $field['validation_rules'] ?? $this->defaultRules($fieldName, $type, $required, $unique, $maxLength, $field);

                $normalized = [
                    'name' => $fieldName,
                    'type' => $type,
                    'required' => $required,
                    'unique' => $unique,
                    'nullable' => $nullable,
                    'max_length' => $maxLength,
                    'default' => $field['default'] ?? null,
                    'validation_rules' => array_values($rules),
                ];

                if ($type === 'enum') {
                    $normalized['enum_values'] = array_values($field['enum_values'] ?? ['draft', 'active']);
                }

                $normalizedFields[] = $normalized;
            }

            return [
                'name' => $name,
                'label' => (string) ($entity['label'] ?? ucwords(str_replace('_', ' ', $name))),
                'timestamps' => array_key_exists('timestamps', $entity) ? (bool) $entity['timestamps'] : true,
                'soft_deletes' => (bool) ($entity['soft_deletes'] ?? false),
                'fields' => $normalizedFields,
            ];
        }, is_array($schema['entities'] ?? null) ? $schema['entities'] : []));

        $schema['relationships'] = array_values(array_map(function (array $relationship): array {
            $from = $this->pluralize(\dmx_normalize_snake((string) ($relationship['from'] ?? 'parents')));
            $to = $this->pluralize(\dmx_normalize_snake((string) ($relationship['to'] ?? 'children')));

            return [
                'name' => (string) ($relationship['name'] ?? "{$from}_{$to}"),
                'from' => $from,
                'to' => $to,
                'type' => in_array(($relationship['type'] ?? ''), self::RELATION_TYPES, true)
                    ? $relationship['type']
                    : 'one-to-many',
                'foreign_key' => \dmx_normalize_snake((string) ($relationship['foreign_key'] ?? $this->singularize($from) . '_id')),
                'on_delete' => in_array(($relationship['on_delete'] ?? ''), ['cascade', 'restrict', 'set null', 'no action'], true)
                    ? $relationship['on_delete']
                    : 'cascade',
            ];
        }, is_array($schema['relationships'] ?? null) ? $schema['relationships'] : []));

        $schema['permissions'] = array_values(is_array($schema['permissions'] ?? null) ? $schema['permissions'] : []);
        $schema['endpoints'] = $this->buildEndpoints($schema['entities']);
        $schema['assumptions'] = array_values(is_array($schema['assumptions'] ?? null) ? $schema['assumptions'] : []);

        return $schema;
    }

    /** @param array<int, array<string, mixed>> $entities */
    private function buildEndpoints(array $entities): array
    {
        return array_map(static function (array $entity): array {
            return [
                'entity' => $entity['name'],
                'base_path' => '/api/' . $entity['name'],
                'actions' => ['index', 'show', 'store', 'update', 'destroy'],
                'auth_required' => true,
            ];
        }, $entities);
    }

    /** @param array<int, string> $errors */
    private function validateName(string $name, string $path, array &$errors): void
    {
        if (!preg_match('/^[a-z][a-z0-9_]*$/', $name)) {
            $errors[] = "$path harus snake_case dan diawali huruf kecil.";
        }
    }

    /** @param array<string, mixed> $field */
    private function defaultRules(string $name, string $type, bool $required, bool $unique, mixed $maxLength, array $field): array
    {
        $rules = [$required ? 'required' : 'nullable'];

        $rules[] = match ($type) {
            'integer', 'foreignId' => 'integer',
            'decimal' => 'numeric',
            'boolean' => 'boolean',
            'date', 'datetime' => 'date',
            'enum' => 'in:' . implode(',', $field['enum_values'] ?? ['draft', 'active']),
            'json' => 'array',
            default => 'string',
        };

        if ($type === 'string' && $maxLength) {
            $rules[] = 'max:' . (int) $maxLength;
        }

        if ($unique) {
            $rules[] = 'unique:' . $this->guessTableFromField($name) . ',' . $name;
        }

        return $rules;
    }

    private function guessTableFromField(string $fieldName): string
    {
        return str_ends_with($fieldName, '_id') ? substr($fieldName, 0, -3) . 's' : 'table';
    }

    private function pluralize(string $value): string
    {
        if (str_ends_with($value, 's')) {
            return $value;
        }
        if (str_ends_with($value, 'y')) {
            return substr($value, 0, -1) . 'ies';
        }

        return $value . 's';
    }

    private function singularize(string $value): string
    {
        if (str_ends_with($value, 'ies')) {
            return substr($value, 0, -3) . 'y';
        }
        if (str_ends_with($value, 's')) {
            return substr($value, 0, -1);
        }

        return $value;
    }
}

