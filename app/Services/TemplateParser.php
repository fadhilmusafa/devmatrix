<?php
declare(strict_types=1);

namespace DevMatrix\Services;

final class TemplateParser
{
    public function __construct(private readonly SchemaValidator $validator)
    {
    }

    public function parse(string $prompt, string $appName, string $language = 'id', string $database = 'mysql'): array
    {
        $case = $this->detectCase($prompt);
        $definition = $this->definitions()[$case] ?? $this->fromPrompt($prompt);
        $schema = $this->buildSchema($definition, $appName, $language, $database);
        $result = $this->validator->validate($schema);

        if (!$result['valid']) {
            return $result;
        }

        return $result;
    }

    /** @return array<string, array<string, mixed>> */
    public function definitions(): array
    {
        return [
            'school' => [
                'label' => 'Sekolah',
                'keywords' => ['sekolah', 'siswa', 'guru', 'kelas', 'rapor'],
                'roles' => ['admin', 'guru', 'wali_kelas', 'siswa'],
                'entities' => ['students', 'teachers', 'classes', 'subjects', 'grades', 'reports'],
                'assumptions' => ['Admin memiliki akses penuh.', 'Nilai dan rapor memakai relasi ke siswa.'],
            ],
            'pos' => [
                'label' => 'POS',
                'keywords' => ['pos', 'kasir', 'transaksi', 'produk'],
                'roles' => ['owner', 'kasir'],
                'entities' => ['products', 'categories', 'transactions', 'transaction_items', 'payments'],
                'assumptions' => ['Owner memiliki akses penuh.', 'Kasir dapat membuat transaksi dan pembayaran.'],
            ],
            'inventory' => [
                'label' => 'Inventory',
                'keywords' => ['inventory', 'stok', 'gudang', 'supplier'],
                'roles' => ['admin', 'staff'],
                'entities' => ['products', 'suppliers', 'stocks', 'stock_movements'],
                'assumptions' => ['Perubahan stok dicatat sebagai stock_movements.'],
            ],
            'booking' => [
                'label' => 'Booking Lapangan',
                'keywords' => ['booking', 'lapangan', 'jadwal', 'venue'],
                'roles' => ['admin', 'customer'],
                'entities' => ['venues', 'schedules', 'bookings', 'payments'],
                'assumptions' => ['Customer dapat membuat booking dan melihat status pembayaran.'],
            ],
            'ecommerce' => [
                'label' => 'E-commerce',
                'keywords' => ['ecommerce', 'e-commerce', 'toko online', 'order', 'keranjang'],
                'roles' => ['admin', 'seller', 'buyer'],
                'entities' => ['products', 'orders', 'order_items', 'carts', 'payments'],
                'assumptions' => ['Buyer membuat order dari cart.', 'Seller mengelola produk miliknya.'],
            ],
            'crm' => [
                'label' => 'CRM',
                'keywords' => ['crm', 'customer', 'deal', 'sales', 'follow up'],
                'roles' => ['admin', 'sales'],
                'entities' => ['customers', 'leads', 'deals', 'follow_ups'],
                'assumptions' => ['Sales mengelola lead, deal, dan follow up.'],
            ],
            'attendance' => [
                'label' => 'Presensi',
                'keywords' => ['presensi', 'absensi', 'karyawan', 'cuti'],
                'roles' => ['admin', 'karyawan', 'manager'],
                'entities' => ['employees', 'attendances', 'leaves', 'departments'],
                'assumptions' => ['Manager dapat menyetujui cuti karyawan.'],
            ],
            'blog' => [
                'label' => 'Blog',
                'keywords' => ['blog', 'post', 'artikel', 'author', 'editor'],
                'roles' => ['admin', 'author', 'editor'],
                'entities' => ['posts', 'categories', 'tags', 'comments'],
                'assumptions' => ['Author membuat post, editor melakukan review konten.'],
            ],
            'project_management' => [
                'label' => 'Project Management',
                'keywords' => ['project management', 'task', 'sprint', 'developer'],
                'roles' => ['admin', 'pm', 'developer'],
                'entities' => ['projects', 'tasks', 'sprints', 'comments'],
                'assumptions' => ['PM mengelola sprint dan assignment task.'],
            ],
            'clinic' => [
                'label' => 'Klinik',
                'keywords' => ['klinik', 'dokter', 'pasien', 'janji', 'rekam medis'],
                'roles' => ['admin', 'dokter', 'pasien'],
                'entities' => ['patients', 'doctors', 'appointments', 'medical_records'],
                'assumptions' => ['Dokter mengelola rekam medis pasien.'],
            ],
        ];
    }

    private function detectCase(string $prompt): string
    {
        $normalized = strtolower($prompt);
        foreach ($this->definitions() as $case => $definition) {
            foreach ($definition['keywords'] as $keyword) {
                $pattern = '/(?<![a-z0-9])' . preg_quote($keyword, '/') . '(?![a-z0-9])/';
                if (preg_match($pattern, $normalized)) {
                    return $case;
                }
            }
        }

        return 'custom';
    }

    /** @return array<string, mixed> */
    private function fromPrompt(string $prompt): array
    {
        $roles = $this->extractCsvAfter($prompt, 'role') ?: ['admin', 'user'];
        $entities = $this->extractCsvAfter($prompt, 'entity') ?: ['items', 'categories'];

        return [
            'label' => 'Custom',
            'roles' => array_map('\dmx_normalize_snake', $roles),
            'entities' => array_map(fn (string $entity): string => $this->pluralize(\dmx_normalize_snake($entity)), $entities),
            'assumptions' => ['Schema dibuat dari prompt umum karena tidak cocok dengan golden case.'],
        ];
    }

    /** @return array<int, string> */
    private function extractCsvAfter(string $prompt, string $label): array
    {
        if (!preg_match('/' . preg_quote($label, '/') . '[^:]*:\s*([^\.]+)/i', $prompt, $match)) {
            return [];
        }

        $parts = preg_split('/,| dan | serta /i', $match[1]) ?: [];

        return array_values(array_filter(array_map(static fn (string $part): string => trim($part), $parts)));
    }

    /** @param array<string, mixed> $definition */
    private function buildSchema(array $definition, string $appName, string $language, string $database): array
    {
        $entities = [];
        foreach ($definition['entities'] as $entityName) {
            $entities[] = [
                'name' => $entityName,
                'label' => ucwords(str_replace('_', ' ', $entityName)),
                'timestamps' => true,
                'soft_deletes' => in_array($entityName, ['products', 'customers', 'patients', 'employees'], true),
                'fields' => $this->fieldsFor($entityName),
            ];
        }

        $relationships = $this->relationshipsFor($definition['entities']);
        $this->ensureRelationshipFields($entities, $relationships);

        $roles = array_map(static fn (string $role): array => [
            'name' => $role,
            'description' => match ($role) {
                'admin', 'owner' => 'Mengelola seluruh data dan konfigurasi.',
                'kasir' => 'Membuat transaksi dan pembayaran.',
                'guru', 'dokter', 'sales', 'pm' => 'Mengelola data operasional sesuai tanggung jawab.',
                default => 'Mengakses data sesuai permission yang diberikan.',
            },
        ], $definition['roles']);

        return [
            'app_name' => $appName,
            'schema_version' => '1.0',
            'language' => $language,
            'framework' => 'laravel',
            'database' => $database,
            'roles' => $roles,
            'entities' => $entities,
            'relationships' => $relationships,
            'permissions' => $this->permissionsFor($definition['roles'], $definition['entities']),
            'assumptions' => $definition['assumptions'] ?? [],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function fieldsFor(string $entity): array
    {
        $map = [
            'students' => [
                $this->field('nis', 'string', true, true, 30),
                $this->field('name', 'string', true, false, 120),
                $this->field('birth_date', 'date'),
            ],
            'teachers' => [
                $this->field('nip', 'string', true, true, 30),
                $this->field('name', 'string', true, false, 120),
                $this->field('email', 'string', false, true, 150),
            ],
            'classes' => [
                $this->field('name', 'string', true, true, 80),
                $this->field('level', 'string', true, false, 30),
            ],
            'subjects' => [
                $this->field('code', 'string', true, true, 30),
                $this->field('name', 'string', true, false, 120),
            ],
            'grades' => [
                $this->field('score', 'decimal', true),
                $this->field('semester', 'enum', true, false, null, ['ganjil', 'genap']),
            ],
            'reports' => [
                $this->field('semester', 'enum', true, false, null, ['ganjil', 'genap']),
                $this->field('notes', 'text'),
            ],
            'products' => [
                $this->field('sku', 'string', true, true, 50),
                $this->field('name', 'string', true, false, 150),
                $this->field('price', 'decimal', true),
                $this->field('stock', 'integer'),
            ],
            'categories' => [
                $this->field('name', 'string', true, true, 120),
            ],
            'transactions' => [
                $this->field('code', 'string', true, true, 50),
                $this->field('transaction_date', 'datetime', true),
                $this->field('total', 'decimal', true),
                $this->field('status', 'enum', true, false, null, ['draft', 'paid', 'void']),
            ],
            'transaction_items' => [
                $this->field('quantity', 'integer', true),
                $this->field('price', 'decimal', true),
                $this->field('subtotal', 'decimal', true),
            ],
            'payments' => [
                $this->field('amount', 'decimal', true),
                $this->field('method', 'enum', true, false, null, ['cash', 'transfer', 'card']),
                $this->field('paid_at', 'datetime'),
            ],
            'suppliers' => [
                $this->field('name', 'string', true, false, 150),
                $this->field('phone', 'string', false, false, 40),
                $this->field('address', 'text'),
            ],
            'stocks' => [
                $this->field('quantity', 'integer', true),
                $this->field('minimum_quantity', 'integer'),
            ],
            'stock_movements' => [
                $this->field('type', 'enum', true, false, null, ['in', 'out', 'adjustment']),
                $this->field('quantity', 'integer', true),
                $this->field('notes', 'text'),
            ],
            'venues' => [
                $this->field('name', 'string', true, false, 120),
                $this->field('location', 'string', true, false, 180),
                $this->field('hourly_rate', 'decimal', true),
            ],
            'schedules' => [
                $this->field('start_time', 'datetime', true),
                $this->field('end_time', 'datetime', true),
                $this->field('status', 'enum', true, false, null, ['available', 'booked']),
            ],
            'bookings' => [
                $this->field('booking_code', 'string', true, true, 50),
                $this->field('status', 'enum', true, false, null, ['pending', 'confirmed', 'cancelled']),
                $this->field('total_price', 'decimal', true),
            ],
            'orders' => [
                $this->field('order_number', 'string', true, true, 50),
                $this->field('status', 'enum', true, false, null, ['draft', 'paid', 'shipped', 'cancelled']),
                $this->field('total', 'decimal', true),
            ],
            'order_items' => [
                $this->field('quantity', 'integer', true),
                $this->field('price', 'decimal', true),
                $this->field('subtotal', 'decimal', true),
            ],
            'carts' => [
                $this->field('quantity', 'integer', true),
            ],
            'customers' => [
                $this->field('name', 'string', true, false, 150),
                $this->field('email', 'string', false, true, 150),
                $this->field('phone', 'string', false, false, 40),
            ],
            'leads' => [
                $this->field('name', 'string', true, false, 150),
                $this->field('source', 'string', false, false, 80),
                $this->field('status', 'enum', true, false, null, ['new', 'contacted', 'qualified']),
            ],
            'deals' => [
                $this->field('title', 'string', true, false, 150),
                $this->field('value', 'decimal', true),
                $this->field('stage', 'enum', true, false, null, ['prospect', 'proposal', 'won', 'lost']),
            ],
            'follow_ups' => [
                $this->field('follow_up_at', 'datetime', true),
                $this->field('notes', 'text'),
            ],
            'employees' => [
                $this->field('employee_number', 'string', true, true, 50),
                $this->field('name', 'string', true, false, 150),
                $this->field('email', 'string', false, true, 150),
            ],
            'attendances' => [
                $this->field('attendance_date', 'date', true),
                $this->field('check_in_at', 'datetime'),
                $this->field('check_out_at', 'datetime'),
                $this->field('status', 'enum', true, false, null, ['present', 'late', 'absent']),
            ],
            'leaves' => [
                $this->field('start_date', 'date', true),
                $this->field('end_date', 'date', true),
                $this->field('status', 'enum', true, false, null, ['pending', 'approved', 'rejected']),
            ],
            'departments' => [
                $this->field('name', 'string', true, true, 120),
            ],
            'posts' => [
                $this->field('title', 'string', true, false, 180),
                $this->field('slug', 'string', true, true, 180),
                $this->field('body', 'text', true),
                $this->field('status', 'enum', true, false, null, ['draft', 'review', 'published']),
            ],
            'tags' => [
                $this->field('name', 'string', true, true, 80),
            ],
            'comments' => [
                $this->field('body', 'text', true),
                $this->field('status', 'enum', true, false, null, ['pending', 'approved', 'spam']),
            ],
            'projects' => [
                $this->field('name', 'string', true, false, 150),
                $this->field('description', 'text'),
                $this->field('status', 'enum', true, false, null, ['planned', 'active', 'done']),
            ],
            'tasks' => [
                $this->field('title', 'string', true, false, 180),
                $this->field('description', 'text'),
                $this->field('status', 'enum', true, false, null, ['todo', 'doing', 'done']),
                $this->field('priority', 'enum', false, false, null, ['low', 'medium', 'high']),
            ],
            'sprints' => [
                $this->field('name', 'string', true, false, 100),
                $this->field('start_date', 'date', true),
                $this->field('end_date', 'date', true),
            ],
            'patients' => [
                $this->field('medical_record_number', 'string', true, true, 50),
                $this->field('name', 'string', true, false, 150),
                $this->field('birth_date', 'date'),
            ],
            'doctors' => [
                $this->field('license_number', 'string', true, true, 80),
                $this->field('name', 'string', true, false, 150),
                $this->field('specialization', 'string', false, false, 120),
            ],
            'appointments' => [
                $this->field('appointment_at', 'datetime', true),
                $this->field('status', 'enum', true, false, null, ['scheduled', 'done', 'cancelled']),
            ],
            'medical_records' => [
                $this->field('diagnosis', 'text', true),
                $this->field('treatment', 'text'),
                $this->field('recorded_at', 'datetime', true),
            ],
        ];

        return $map[$entity] ?? [
            $this->field('name', 'string', true, false, 150),
            $this->field('description', 'text'),
            $this->field('status', 'enum', true, false, null, ['draft', 'active', 'archived']),
        ];
    }

    /** @return array<string, mixed> */
    private function field(
        string $name,
        string $type,
        bool $required = false,
        bool $unique = false,
        ?int $maxLength = null,
        array $enumValues = []
    ): array {
        $field = [
            'name' => $name,
            'type' => $type,
            'required' => $required,
            'unique' => $unique,
            'nullable' => !$required,
            'max_length' => $maxLength ?? ($type === 'string' ? 150 : null),
            'default' => null,
        ];

        if ($type === 'enum') {
            $field['enum_values'] = $enumValues;
        }

        return $field;
    }

    /** @param array<int, string> $entities */
    private function relationshipsFor(array $entities): array
    {
        $pairs = [
            ['classes', 'students', 'one-to-many', 'class_id'],
            ['students', 'grades', 'one-to-many', 'student_id'],
            ['subjects', 'grades', 'one-to-many', 'subject_id'],
            ['students', 'reports', 'one-to-many', 'student_id'],
            ['categories', 'products', 'one-to-many', 'category_id'],
            ['transactions', 'transaction_items', 'one-to-many', 'transaction_id'],
            ['products', 'transaction_items', 'one-to-many', 'product_id'],
            ['transactions', 'payments', 'one-to-many', 'transaction_id'],
            ['products', 'stocks', 'one-to-one', 'product_id'],
            ['products', 'stock_movements', 'one-to-many', 'product_id'],
            ['suppliers', 'products', 'one-to-many', 'supplier_id'],
            ['venues', 'schedules', 'one-to-many', 'venue_id'],
            ['schedules', 'bookings', 'one-to-many', 'schedule_id'],
            ['bookings', 'payments', 'one-to-many', 'booking_id'],
            ['orders', 'order_items', 'one-to-many', 'order_id'],
            ['products', 'order_items', 'one-to-many', 'product_id'],
            ['orders', 'payments', 'one-to-many', 'order_id'],
            ['products', 'carts', 'one-to-many', 'product_id'],
            ['customers', 'deals', 'one-to-many', 'customer_id'],
            ['leads', 'deals', 'one-to-many', 'lead_id'],
            ['deals', 'follow_ups', 'one-to-many', 'deal_id'],
            ['departments', 'employees', 'one-to-many', 'department_id'],
            ['employees', 'attendances', 'one-to-many', 'employee_id'],
            ['employees', 'leaves', 'one-to-many', 'employee_id'],
            ['categories', 'posts', 'one-to-many', 'category_id'],
            ['posts', 'comments', 'one-to-many', 'post_id'],
            ['projects', 'tasks', 'one-to-many', 'project_id'],
            ['sprints', 'tasks', 'one-to-many', 'sprint_id'],
            ['tasks', 'comments', 'one-to-many', 'task_id'],
            ['patients', 'appointments', 'one-to-many', 'patient_id'],
            ['doctors', 'appointments', 'one-to-many', 'doctor_id'],
            ['appointments', 'medical_records', 'one-to-many', 'appointment_id'],
        ];

        $available = array_flip($entities);
        $relationships = [];
        foreach ($pairs as [$from, $to, $type, $foreignKey]) {
            if (!isset($available[$from], $available[$to])) {
                continue;
            }

            $relationships[] = [
                'name' => "{$from}_{$to}",
                'from' => $from,
                'to' => $to,
                'type' => $type,
                'foreign_key' => $foreignKey,
                'on_delete' => 'cascade',
            ];
        }

        return $relationships;
    }

    /** @param array<int, array<string, mixed>> $entities */
    private function ensureRelationshipFields(array &$entities, array $relationships): void
    {
        foreach ($relationships as $relationship) {
            if (($relationship['type'] ?? null) === 'many-to-many') {
                continue;
            }

            foreach ($entities as &$entity) {
                if (($entity['name'] ?? null) !== ($relationship['to'] ?? null)) {
                    continue;
                }

                $foreignKey = (string) $relationship['foreign_key'];
                $exists = array_filter($entity['fields'], static fn (array $field): bool => ($field['name'] ?? null) === $foreignKey);
                if (!$exists) {
                    $entity['fields'][] = [
                        'name' => $foreignKey,
                        'type' => 'foreignId',
                        'required' => false,
                        'unique' => false,
                        'nullable' => true,
                        'max_length' => null,
                        'default' => null,
                    ];
                }
            }
        }
    }

    /** @param array<int, string> $roles @param array<int, string> $entities */
    private function permissionsFor(array $roles, array $entities): array
    {
        $permissions = [];
        foreach ($roles as $role) {
            foreach ($entities as $entity) {
                $actions = match ($role) {
                    'admin', 'owner' => ['create', 'read', 'update', 'delete'],
                    'kasir' => in_array($entity, ['transactions', 'transaction_items', 'payments'], true)
                        ? ['create', 'read', 'update']
                        : ['read'],
                    'author' => in_array($entity, ['posts', 'comments'], true)
                        ? ['create', 'read', 'update']
                        : ['read'],
                    'customer', 'buyer', 'pasien', 'siswa', 'karyawan' => ['create', 'read'],
                    default => ['read', 'update'],
                };

                $permissions[] = [
                    'role' => $role,
                    'entity' => $entity,
                    'actions' => $actions,
                ];
            }
        }

        return $permissions;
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
}
