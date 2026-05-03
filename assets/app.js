const API = 'api/v1';
const actions = ['create', 'read', 'update', 'delete'];

const templates = {
  school: {
    category: 'Pendidikan',
    label: 'Sekolah',
    name: 'School Management API',
    summary: 'Siswa, guru, kelas, nilai, rapor, dan presensi.',
    audience: 'sekolah, madrasah, kursus, dan admin akademik',
    roles: ['admin', 'guru', 'wali_kelas', 'siswa'],
    entities: ['students', 'teachers', 'classes', 'subjects', 'grades', 'reports'],
    features: ['rapor digital', 'presensi', 'permission per role'],
    prompt: 'Buat backend API untuk aplikasi sekolah. Role: admin, guru, wali kelas, siswa. Admin mengelola semua data. Guru bisa input nilai untuk mata pelajarannya. Wali kelas bisa mengelola siswa di kelasnya dan melihat rapor. Entity utama: siswa, guru, kelas, mata pelajaran, nilai, rapor.'
  },
  pos: {
    category: 'Retail',
    label: 'POS',
    name: 'POS API',
    summary: 'Produk, kategori, transaksi, kasir, dan pembayaran.',
    audience: 'toko retail, kasir, dan owner UMKM',
    roles: ['owner', 'kasir'],
    entities: ['products', 'categories', 'transactions', 'transaction_items', 'payments'],
    features: ['stok minimum', 'laporan penjualan harian', 'refund tracking'],
    prompt: 'Buat backend API untuk POS sederhana. Role: owner dan kasir. Owner mengelola produk, kategori, laporan transaksi. Kasir membuat transaksi dan mencatat pembayaran. Entity: produk, kategori, transaksi, item transaksi, pembayaran.'
  },
  inventory: {
    category: 'Operasional',
    label: 'Inventory',
    name: 'Inventory API',
    summary: 'Supplier, gudang, stok, purchase order, dan movement.',
    audience: 'gudang, distributor, dan tim operasional',
    roles: ['admin', 'warehouse_manager', 'staff'],
    entities: ['products', 'suppliers', 'warehouses', 'stocks', 'stock_movements', 'purchase_orders'],
    features: ['multi gudang', 'reorder point', 'stok masuk keluar'],
    prompt: 'Buat backend API inventory gudang. Role: admin dan staff. Admin mengelola produk, supplier, stok, dan pergerakan stok. Staff mencatat stok masuk dan stok keluar. Entity: products, suppliers, stocks, stock movements.'
  },
  booking: {
    category: 'Reservasi',
    label: 'Booking',
    name: 'Venue Booking API',
    summary: 'Venue, jadwal, booking, deposit, dan pembayaran.',
    audience: 'venue olahraga, studio, klinik appointment, dan rental ruang',
    roles: ['admin', 'operator', 'customer'],
    entities: ['venues', 'schedules', 'bookings', 'customers', 'payments', 'availability_blocks'],
    features: ['calendar availability', 'reschedule flow', 'deposit payment'],
    prompt: 'Buat backend API booking lapangan. Role: admin, operator, customer. Admin mengelola venue dan jadwal. Customer membuat booking dan pembayaran deposit. Entity: venues, schedules, bookings, customers, payments, availability blocks.'
  },
  ecommerce: {
    category: 'Commerce',
    label: 'E-commerce',
    name: 'Ecommerce API',
    summary: 'Produk, cart, order, shipment, pembayaran, dan review.',
    audience: 'toko online, seller, dan buyer',
    roles: ['admin', 'seller', 'buyer', 'support'],
    entities: ['products', 'variants', 'carts', 'orders', 'order_items', 'shipments', 'payments', 'reviews'],
    features: ['cart recovery', 'shipment tracking', 'voucher rules'],
    prompt: 'Buat backend API e-commerce sederhana. Role: admin, seller, buyer, support. Seller mengelola produk dan variant. Buyer membuat cart dan order. Entity: products, variants, carts, orders, order_items, shipments, payments, reviews.'
  },
  crm: {
    category: 'Sales',
    label: 'CRM',
    name: 'CRM API',
    summary: 'Leads, pipeline, deals, contacts, dan follow-up.',
    audience: 'sales team, agency, dan bisnis B2B',
    roles: ['admin', 'sales_manager', 'sales_rep'],
    entities: ['leads', 'accounts', 'contacts', 'deals', 'activities', 'pipelines', 'notes'],
    features: ['pipeline kanban', 'follow-up reminders', 'deal scoring'],
    prompt: 'Buat backend API CRM. Role: admin, sales manager, sales rep. Sales mengelola leads, accounts, contacts, deals, activities, pipeline, dan notes. Entity utama: leads, accounts, contacts, deals, activities, pipelines, notes.'
  },
  attendance: {
    category: 'HR',
    label: 'Presensi',
    name: 'Attendance API',
    summary: 'Karyawan, presensi, cuti, department, dan approval.',
    audience: 'HR, manager, dan karyawan',
    roles: ['admin', 'manager', 'karyawan'],
    entities: ['employees', 'attendances', 'leaves', 'departments', 'approval_requests'],
    features: ['approval cuti', 'rekap presensi', 'late tracking'],
    prompt: 'Buat backend API presensi karyawan. Role: admin, manager, karyawan. Admin mengelola karyawan dan department. Manager menyetujui cuti. Entity: employees, attendances, leaves, departments, approval requests.'
  },
  blog: {
    category: 'Content',
    label: 'Blog',
    name: 'Blog API',
    summary: 'Post, kategori, tag, komentar, review, dan publishing.',
    audience: 'media online, content team, dan komunitas',
    roles: ['admin', 'author', 'editor'],
    entities: ['posts', 'categories', 'tags', 'comments', 'editorial_reviews'],
    features: ['editorial review', 'publish schedule', 'moderasi komentar'],
    prompt: 'Buat backend API blog multi author. Role: admin, author, editor. Author membuat post, editor review konten, admin moderasi komentar. Entity: posts, categories, tags, comments, editorial reviews.'
  },
  project_management: {
    category: 'Productivity',
    label: 'Project Mgmt',
    name: 'Project Management API',
    summary: 'Project, milestone, task, sprint, komentar, dan time entry.',
    audience: 'software house, agency, startup, dan tim internal',
    roles: ['admin', 'project_manager', 'member', 'client'],
    entities: ['projects', 'milestones', 'tasks', 'sprints', 'comments', 'time_entries'],
    features: ['kanban board', 'time tracking', 'client portal'],
    prompt: 'Buat backend API project management. Role: admin, project manager, member, client. Project manager mengelola milestone, sprint, task, komentar, dan time entries. Entity: projects, milestones, tasks, sprints, comments, time entries.'
  },
  clinic: {
    category: 'Health',
    label: 'Klinik',
    name: 'Clinic API',
    summary: 'Pasien, dokter, appointment, rekam medis, resep, dan invoice.',
    audience: 'klinik, praktik dokter, dan tim administrasi kesehatan',
    roles: ['admin', 'dokter', 'perawat', 'pasien'],
    entities: ['patients', 'doctors', 'appointments', 'medical_records', 'prescriptions', 'invoices'],
    features: ['jadwal appointment', 'rekam medis', 'resep digital'],
    prompt: 'Buat backend API klinik. Role: admin, dokter, pasien. Admin mengelola pasien dan dokter. Dokter mencatat appointment dan rekam medis. Pasien melihat jadwal dan riwayat. Entity: patients, doctors, appointments, medical records.'
  },
  finance: {
    category: 'Finance',
    label: 'Finance',
    name: 'Finance Ops API',
    summary: 'Invoice, expense, vendor, account, cashflow, dan approval.',
    audience: 'finance team, accountant, dan owner bisnis',
    roles: ['admin', 'finance_manager', 'accountant', 'viewer'],
    entities: ['invoices', 'payments', 'expenses', 'vendors', 'accounts', 'cashflow_entries'],
    features: ['invoice aging', 'expense approval', 'cashflow forecast'],
    prompt: 'Buat backend API finance operations. Role: admin, finance manager, accountant, viewer. Entity utama: invoices, payments, expenses, vendors, accounts, cashflow entries. Fitur: invoice aging, expense approval, cashflow forecast.'
  },
  restaurant: {
    category: 'F&B',
    label: 'Restaurant',
    name: 'Restaurant Order API',
    summary: 'Menu, meja, order, kitchen ticket, payment, dan reservation.',
    audience: 'restoran, cafe, cloud kitchen, dan kasir F&B',
    roles: ['owner', 'cashier', 'waiter', 'kitchen'],
    entities: ['menus', 'tables', 'orders', 'order_items', 'kitchen_tickets', 'payments', 'reservations'],
    features: ['table order', 'kitchen ticket status', 'daily revenue'],
    prompt: 'Buat backend API restaurant order. Role: owner, cashier, waiter, kitchen. Entity utama: menus, tables, orders, order_items, kitchen_tickets, payments, reservations. Fitur: table order, kitchen ticket status, daily revenue.'
  },
  hotel: {
    category: 'Hospitality',
    label: 'Hotel',
    name: 'Hotel Management API',
    summary: 'Room, guest, reservation, housekeeping, invoice, dan check-in.',
    audience: 'hotel kecil, guest house, dan property hospitality',
    roles: ['admin', 'front_desk', 'housekeeping', 'guest'],
    entities: ['rooms', 'guests', 'reservations', 'check_ins', 'housekeeping_tasks', 'invoices', 'payments'],
    features: ['room availability', 'check-in flow', 'housekeeping board'],
    prompt: 'Buat backend API hotel management. Role: admin, front desk, housekeeping, guest. Entity utama: rooms, guests, reservations, check_ins, housekeeping_tasks, invoices, payments. Fitur: room availability, check-in flow, housekeeping board.'
  },
  lms: {
    category: 'Pendidikan',
    label: 'LMS',
    name: 'Learning Management API',
    summary: 'Course, lesson, enrollment, quiz, assignment, dan certificate.',
    audience: 'kursus online, bootcamp, sekolah, dan mentor',
    roles: ['admin', 'instructor', 'student'],
    entities: ['courses', 'lessons', 'enrollments', 'quizzes', 'assignments', 'certificates'],
    features: ['progress tracking', 'quiz grading', 'certificate generation'],
    prompt: 'Buat backend API learning management system. Role: admin, instructor, student. Entity utama: courses, lessons, enrollments, quizzes, assignments, certificates. Fitur: progress tracking, quiz grading, certificate generation.'
  },
  helpdesk: {
    category: 'Support',
    label: 'Helpdesk',
    name: 'Helpdesk Ticket API',
    summary: 'Ticket, SLA, customer, agent, comment, dan knowledge base.',
    audience: 'support team, SaaS, dan IT helpdesk',
    roles: ['admin', 'support_manager', 'agent', 'customer'],
    entities: ['tickets', 'customers', 'agents', 'sla_policies', 'ticket_comments', 'knowledge_articles'],
    features: ['SLA tracking', 'assignment queue', 'knowledge base'],
    prompt: 'Buat backend API helpdesk ticketing. Role: admin, support manager, agent, customer. Entity utama: tickets, customers, agents, sla_policies, ticket_comments, knowledge_articles. Fitur: SLA tracking, assignment queue, knowledge base.'
  },
  real_estate: {
    category: 'Property',
    label: 'Real Estate',
    name: 'Real Estate Listing API',
    summary: 'Property, listing, agent, lead, viewing, dan offer.',
    audience: 'agen properti, developer perumahan, dan listing portal',
    roles: ['admin', 'agent', 'buyer', 'seller'],
    entities: ['properties', 'listings', 'agents', 'leads', 'viewings', 'offers'],
    features: ['listing approval', 'viewing schedule', 'lead capture'],
    prompt: 'Buat backend API real estate listing. Role: admin, agent, buyer, seller. Entity utama: properties, listings, agents, leads, viewings, offers. Fitur: listing approval, viewing schedule, lead capture.'
  },
  gym: {
    category: 'Membership',
    label: 'Gym',
    name: 'Gym Membership API',
    summary: 'Member, package, attendance, trainer, schedule, dan payment.',
    audience: 'gym, studio fitness, trainer, dan member',
    roles: ['admin', 'trainer', 'member'],
    entities: ['members', 'packages', 'attendances', 'trainers', 'class_schedules', 'payments'],
    features: ['membership expiry', 'class booking', 'attendance tracking'],
    prompt: 'Buat backend API gym membership. Role: admin, trainer, member. Entity utama: members, packages, attendances, trainers, class_schedules, payments. Fitur: membership expiry, class booking, attendance tracking.'
  },
  logistics: {
    category: 'Logistics',
    label: 'Logistics',
    name: 'Logistics Tracking API',
    summary: 'Shipment, package, driver, vehicle, route, dan tracking event.',
    audience: 'kurir, ekspedisi lokal, dan warehouse delivery',
    roles: ['admin', 'dispatcher', 'driver', 'customer'],
    entities: ['shipments', 'packages', 'drivers', 'vehicles', 'routes', 'tracking_events'],
    features: ['tracking status', 'driver assignment', 'delivery proof'],
    prompt: 'Buat backend API logistics tracking. Role: admin, dispatcher, driver, customer. Entity utama: shipments, packages, drivers, vehicles, routes, tracking_events. Fitur: tracking status, driver assignment, delivery proof.'
  },
  rental: {
    category: 'Rental',
    label: 'Rental',
    name: 'Rental Asset API',
    summary: 'Asset, booking, contract, customer, inspection, dan invoice.',
    audience: 'rental kendaraan, alat berat, kamera, dan perlengkapan event',
    roles: ['admin', 'operator', 'customer'],
    entities: ['assets', 'customers', 'rental_bookings', 'contracts', 'inspections', 'invoices', 'payments'],
    features: ['availability calendar', 'deposit tracking', 'return inspection'],
    prompt: 'Buat backend API rental asset. Role: admin, operator, customer. Entity utama: assets, customers, rental_bookings, contracts, inspections, invoices, payments. Fitur: availability calendar, deposit tracking, return inspection.'
  },
  event: {
    category: 'Event',
    label: 'Event',
    name: 'Event Ticketing API',
    summary: 'Event, ticket, attendee, order, check-in, dan promo code.',
    audience: 'event organizer, seminar, konser kecil, dan komunitas',
    roles: ['admin', 'organizer', 'staff', 'attendee'],
    entities: ['events', 'tickets', 'attendees', 'orders', 'check_ins', 'promo_codes'],
    features: ['QR check-in', 'ticket quota', 'promo rules'],
    prompt: 'Buat backend API event ticketing. Role: admin, organizer, staff, attendee. Entity utama: events, tickets, attendees, orders, check_ins, promo_codes. Fitur: QR check-in, ticket quota, promo rules.'
  },
  nonprofit: {
    category: 'Community',
    label: 'Donasi',
    name: 'Donation Platform API',
    summary: 'Campaign, donor, donation, payout, update, dan receipt.',
    audience: 'yayasan, komunitas, campaign sosial, dan fundraiser',
    roles: ['admin', 'campaign_manager', 'donor'],
    entities: ['campaigns', 'donors', 'donations', 'payouts', 'campaign_updates', 'receipts'],
    features: ['donation receipt', 'campaign progress', 'payout approval'],
    prompt: 'Buat backend API donation platform. Role: admin, campaign manager, donor. Entity utama: campaigns, donors, donations, payouts, campaign_updates, receipts. Fitur: donation receipt, campaign progress, payout approval.'
  },
  library: {
    category: 'Pendidikan',
    label: 'Library',
    name: 'Library System API',
    summary: 'Book, member, loan, return, fine, dan reservation.',
    audience: 'perpustakaan sekolah, kampus, dan komunitas baca',
    roles: ['admin', 'librarian', 'member'],
    entities: ['books', 'members', 'loans', 'returns', 'fines', 'reservations'],
    features: ['loan due date', 'fine calculation', 'book reservation'],
    prompt: 'Buat backend API library system. Role: admin, librarian, member. Entity utama: books, members, loans, returns, fines, reservations. Fitur: loan due date, fine calculation, book reservation.'
  },
  manufacturing: {
    category: 'Manufacturing',
    label: 'Manufacturing',
    name: 'Manufacturing Ops API',
    summary: 'Work order, BOM, material, production batch, QC, dan downtime.',
    audience: 'pabrik kecil, workshop produksi, dan tim quality control',
    roles: ['admin', 'production_manager', 'operator', 'qc'],
    entities: ['work_orders', 'bill_of_materials', 'materials', 'production_batches', 'quality_checks', 'downtimes'],
    features: ['work order tracking', 'material usage', 'quality check'],
    prompt: 'Buat backend API manufacturing operations. Role: admin, production manager, operator, QC. Entity utama: work_orders, bill_of_materials, materials, production_batches, quality_checks, downtimes. Fitur: work order tracking, material usage, quality check.'
  },
  repair_service: {
    category: 'Service',
    label: 'Repair',
    name: 'Repair Service API',
    summary: 'Customer, device, service ticket, technician, part, dan invoice.',
    audience: 'service center, bengkel elektronik, dan repair shop',
    roles: ['admin', 'technician', 'customer'],
    entities: ['customers', 'devices', 'service_tickets', 'technicians', 'parts', 'invoices'],
    features: ['repair status', 'spare part usage', 'customer notification'],
    prompt: 'Buat backend API repair service. Role: admin, technician, customer. Entity utama: customers, devices, service_tickets, technicians, parts, invoices. Fitur: repair status, spare part usage, customer notification.'
  },
  pharmacy: {
    category: 'Health',
    label: 'Pharmacy',
    name: 'Pharmacy Inventory API',
    summary: 'Medicine, batch, prescription, sale, supplier, dan expiry alert.',
    audience: 'apotek, klinik farmasi, dan staff inventory obat',
    roles: ['admin', 'pharmacist', 'cashier'],
    entities: ['medicines', 'medicine_batches', 'prescriptions', 'sales', 'suppliers', 'expiry_alerts'],
    features: ['expiry tracking', 'batch stock', 'prescription sale'],
    prompt: 'Buat backend API pharmacy inventory. Role: admin, pharmacist, cashier. Entity utama: medicines, medicine_batches, prescriptions, sales, suppliers, expiry_alerts. Fitur: expiry tracking, batch stock, prescription sale.'
  }
};

const technologyDefaults = {
  backend_framework: 'laravel13',
  frontend_preset: 'none',
  ui_preset: 'tailwind_daisyui',
  auth_preset: 'sanctum_token',
  docs_preset: 'openapi_yaml',
  api_style: 'rest_openapi',
  data_layer: 'mysql',
  deployment_preset: 'local_zip',
  ai_preset: 'local_rules',
  include_admin_starter: true,
  include_api_tests: true,
  include_ui_builder: true,
  include_observability: true,
  include_queue: false,
  include_multi_tenant: false
};

const technologyLabels = {
  backend_framework: {
    laravel12: 'Laravel 12 LTS-safe',
    laravel13: 'Laravel 13 AI-ready',
    node_nestjs: 'Node.js NestJS',
    express: 'Node.js Express',
    fastapi: 'Python FastAPI',
    django_ninja: 'Django Ninja',
    go_fiber: 'Go Fiber',
    spring_boot: 'Spring Boot',
    aspnet_core: 'ASP.NET Core'
  },
  frontend_preset: {
    none: 'API only',
    blade: 'Blade starter',
    livewire: 'Livewire',
    inertia_react: 'Inertia React',
    inertia_vue: 'Inertia Vue',
    vue: 'Vue SPA',
    react: 'React SPA',
    nextjs: 'Next.js 16',
    nuxt: 'Nuxt',
    sveltekit: 'SvelteKit',
    astro: 'Astro',
    angular: 'Angular',
    solidstart: 'SolidStart',
    remix: 'Remix'
  },
  ui_preset: {
    tailwind_daisyui: 'Tailwind + daisyUI',
    tailwind_shadcn: 'Tailwind + shadcn-style',
    tailwind_flux: 'Tailwind + Flux-style',
    radix: 'Radix primitives',
    headless_ui: 'Headless UI',
    material_ui: 'Material UI',
    chakra: 'Chakra UI',
    ant_design: 'Ant Design',
    bootstrap: 'Bootstrap',
    api_only: 'API only'
  },
  auth_preset: {
    sanctum_token: 'Sanctum token',
    sanctum_spa: 'Sanctum SPA cookie',
    passport_oauth: 'OAuth2 Passport',
    jwt: 'JWT',
    socialite: 'Social login',
    workos_authkit: 'WorkOS AuthKit',
    passkeys_ready: 'Passkeys-ready'
  },
  docs_preset: {
    openapi_yaml: 'OpenAPI YAML',
    openapi_31: 'OpenAPI 3.1',
    openapi_32: 'OpenAPI 3.2',
    openapi_yaml_postman: 'OpenAPI + Postman notes',
    asyncapi: 'AsyncAPI notes',
    graphql_schema: 'GraphQL schema notes'
  },
  api_style: {
    rest_openapi: 'REST + OpenAPI',
    json_api: 'JSON:API',
    graphql: 'GraphQL',
    trpc: 'tRPC',
    grpc: 'gRPC',
    webhooks: 'REST + Webhooks'
  },
  data_layer: {
    mysql: 'MySQL',
    postgresql: 'PostgreSQL',
    sqlite: 'SQLite',
    mongodb: 'MongoDB',
    redis_cache: 'Redis cache',
    meilisearch: 'Meilisearch',
    pgvector: 'PostgreSQL + pgvector'
  },
  deployment_preset: {
    local_zip: 'Local ZIP',
    docker: 'Docker',
    laravel_cloud: 'Laravel Cloud',
    vercel: 'Vercel',
    cloudflare_pages: 'Cloudflare Pages',
    railway: 'Railway',
    flyio: 'Fly.io',
    vps: 'VPS'
  },
  ai_preset: {
    local_rules: 'Local rules AI',
    rag_ready: 'RAG-ready',
    vector_search: 'Vector search',
    tool_agents: 'Tool agents',
    none: 'No AI layer'
  }
};

const uiComponents = buildUiComponents();

const state = {
  token: localStorage.getItem('devmatrix_token') || '',
  theme: localStorage.getItem('devmatrix_theme') || 'light',
  user: null,
  usage: null,
  stats: null,
  billing: null,
  projects: [],
  selectedId: '',
  detail: null,
  mode: 'create',
  activeTab: 'entities',
  selectedTemplate: 'school',
  createDraft: null,
  adminMembers: null,
  adminTab: 'overview',
  uiCategory: 'all',
  uiSelection: [],
  launchTarget: 'preview',
  authMode: 'register',
  schemaId: '',
  schemaDraft: null,
  designer: {
    open: false,
    positions: {},
    dragging: null,
    relationStart: ''
  },
  busy: false,
  notice: null
};

const root = document.getElementById('app');

document.addEventListener('DOMContentLoaded', init);

document.addEventListener('click', async (event) => {
  const target = event.target.closest('[data-action], [data-project-id], [data-template], [data-tab], [data-admin-tab], [data-ui-category], [data-ui-component]');
  if (!target) return;

  const action = target.dataset.action;

  if (target.dataset.projectId) {
    await selectProject(target.dataset.projectId);
    return;
  }

  if (target.dataset.template) {
    state.selectedTemplate = target.dataset.template;
    state.createDraft = null;
    render();
    return;
  }

  if (target.dataset.tab) {
    state.activeTab = target.dataset.tab;
    render();
    return;
  }

  if (target.dataset.adminTab) {
    state.adminTab = target.dataset.adminTab;
    render();
    return;
  }

  if (target.dataset.uiCategory) {
    state.uiCategory = target.dataset.uiCategory;
    render();
    return;
  }

  if (target.dataset.uiComponent) {
    addUiComponent(target.dataset.uiComponent);
    return;
  }

  if (action === 'new-project') {
    state.mode = 'create';
    state.detail = null;
    state.selectedId = '';
    state.notice = null;
    render();
    return;
  }

  if (action === 'show-login') {
    state.authMode = 'login';
    state.notice = null;
    render();
    return;
  }

  if (action === 'show-register') {
    state.authMode = 'register';
    state.notice = null;
    render();
    return;
  }

  if (action === 'show-admin-login') {
    state.authMode = 'admin';
    state.notice = null;
    render();
    return;
  }

  if (action === 'toggle-theme') {
    toggleTheme();
    return;
  }

  if (action === 'logout') {
    await logout();
    return;
  }

  if (action === 'customize-template') {
    await customizeCurrentTemplate();
    return;
  }

  if (action === 'admin-dashboard') {
    await openAdminDashboard();
    return;
  }

  if (action === 'member-workspace') {
    await openMemberWorkspace();
    return;
  }

  if (action === 'ui-builder') {
    state.mode = 'ui-builder';
    state.detail = null;
    state.selectedId = '';
    state.notice = { type: 'ok', text: 'UI Builder siap. Pilih komponen awal untuk menyusun blueprint tampilan.' };
    render();
    return;
  }

  if (action === 'billing-dashboard') {
    await openBillingDashboard();
    return;
  }

  if (action === 'checkout-plan') {
    await checkoutPlan(target.dataset.planId || 'pro');
    return;
  }

  if (action === 'pay-payment') {
    await payPayment(target.dataset.paymentId || '');
    return;
  }

  if (action === 'admin-set-payment-status') {
    await adminSetPaymentStatus(target.dataset.paymentId || '', target.dataset.status || 'manual_review');
    return;
  }

  if (action === 'deploy-generation') {
    await deployGeneration(target.dataset.generationId || '', target.dataset.target || 'preview');
    return;
  }

  if (action === 'customize-ui-current') {
    openProjectUiBuilder();
    return;
  }

  if (action === 'save-ui-blueprint') {
    await saveUiBlueprint();
    return;
  }

  if (action === 'open-designer') {
    state.designer.open = true;
    render();
    return;
  }

  if (action === 'close-designer') {
    state.designer.open = false;
    render();
    return;
  }

  if (action === 'save-member') {
    await saveMember(target.dataset.memberId || '');
    return;
  }

  if (action === 'save-plan') {
    await savePlan(target.dataset.planId || '');
    return;
  }

  if (action === 'remove-ui-component') {
    removeUiComponent(Number(target.dataset.index || -1));
    return;
  }

  if (action === 'move-ui-component') {
    moveUiComponent(Number(target.dataset.index || -1), target.dataset.direction || 'up');
    return;
  }

  if (action === 'parse-current') {
    await parseCurrentProject();
    return;
  }

  if (action === 'generate') {
    await generateCurrentProject();
    return;
  }

  if (action === 'save-schema') {
    await saveSchema('Manual edit dari schema editor.');
    return;
  }

  if (action === 'validate-schema') {
    await validateSchema();
    return;
  }

  if (action === 'export-schema') {
    exportSchema();
    return;
  }

  if (action === 'add-role') {
    await addRole();
    return;
  }

  if (action === 'remove-role') {
    await removeRole(target.dataset.role || '');
    return;
  }

  if (action === 'add-field') {
    await addField(target.dataset.entity || '');
    return;
  }

  if (action === 'add-entity') {
    await addEntity();
    return;
  }

  if (action === 'remove-entity') {
    await removeEntity(target.dataset.entity || '');
    return;
  }

  if (action === 'remove-field') {
    await removeField(target.dataset.entity || '', target.dataset.field || '');
    return;
  }

  if (action === 'add-relation') {
    await addRelation();
    return;
  }

  if (action === 'remove-relation') {
    await removeRelation(Number(target.dataset.index || -1));
    return;
  }

  if (action === 'delete-project') {
    await deleteCurrentProject();
  }
});

document.addEventListener('change', (event) => {
  const target = event.target;
  if (!(target instanceof HTMLInputElement)) return;
  if (!target.dataset.permission) return;

  updatePermission(target.dataset.role, target.dataset.entity, target.dataset.permission, target.checked);
});

document.addEventListener('pointerdown', (event) => {
  const relationHandle = event.target.closest('[data-rel-handle]');
  if (relationHandle) {
    state.designer.relationStart = relationHandle.dataset.relHandle || '';
    state.notice = { type: 'ok', text: `Tarik kursor ke tabel tujuan untuk membuat relasi dari ${state.designer.relationStart}.` };
    document.querySelector('.designer-canvas')?.classList.add('linking');
    return;
  }

  const node = event.target.closest('[data-db-node]');
  if (!node || event.target.closest('button, input, select, textarea')) return;

  const canvas = document.querySelector('.designer-canvas');
  if (!canvas) return;

  const nodeRect = node.getBoundingClientRect();
  state.designer.dragging = {
    entity: node.dataset.dbNode || '',
    offsetX: event.clientX - nodeRect.left,
    offsetY: event.clientY - nodeRect.top
  };
  node.classList.add('dragging');
});

document.addEventListener('pointermove', (event) => {
  if (!state.designer.dragging) return;

  const canvas = document.querySelector('.designer-canvas');
  const node = document.querySelector(`[data-db-node="${cssEscape(state.designer.dragging.entity)}"]`);
  if (!canvas || !node) return;

  const rect = canvas.getBoundingClientRect();
  const x = clamp(event.clientX - rect.left + canvas.scrollLeft - state.designer.dragging.offsetX, 12, Math.max(12, canvas.scrollWidth - 250));
  const y = clamp(event.clientY - rect.top + canvas.scrollTop - state.designer.dragging.offsetY, 12, Math.max(12, canvas.scrollHeight - 150));
  state.designer.positions[state.designer.dragging.entity] = { x, y };
  node.style.left = `${x}px`;
  node.style.top = `${y}px`;
  updateDesignerLines();
});

document.addEventListener('pointerup', async (event) => {
  if (state.designer.dragging) {
    document.querySelector(`[data-db-node="${cssEscape(state.designer.dragging.entity)}"]`)?.classList.remove('dragging');
    state.designer.dragging = null;
  }

  if (!state.designer.relationStart) return;

  const targetNode = event.target.closest('[data-db-node]');
  const from = state.designer.relationStart;
  const to = targetNode?.dataset.dbNode || '';
  state.designer.relationStart = '';
  document.querySelector('.designer-canvas')?.classList.remove('linking');

  if (from && to && from !== to) {
    await addDesignerRelation(from, to);
  } else {
    state.notice = { type: 'error', text: 'Relasi dibatalkan. Lepaskan kursor di tabel tujuan yang berbeda.' };
    render();
  }
});

document.addEventListener('submit', async (event) => {
  if (event.target.id === 'createForm') {
    event.preventDefault();
    await createProject(event);
  }

  if (event.target.id === 'promptForm') {
    event.preventDefault();
    await parseCurrentProject();
  }

  if (event.target.id === 'feedbackForm') {
    event.preventDefault();
    await sendFeedback(event.target);
  }

  if (event.target.id === 'loginForm') {
    event.preventDefault();
    await loginUser(event.target);
  }

  if (event.target.id === 'adminLoginForm') {
    event.preventDefault();
    await loginAdmin(event.target);
  }

  if (event.target.id === 'registerForm') {
    event.preventDefault();
    await registerUser(event.target);
  }
});

async function init() {
  applyTheme(state.theme);
  try {
    const hasSession = await ensureSession();
    if (!hasSession) {
      render();
      return;
    }
    await loadProjects();
    if (state.projects.length > 0) {
      await selectProject(state.projects[0].id, false);
    } else {
      render();
    }
  } catch (error) {
    state.notice = toNotice(error, true);
    render();
  }
}

function applyTheme(theme) {
  document.documentElement.dataset.theme = theme === 'dark' ? 'dark' : 'light';
}

function toggleTheme() {
  const nextTheme = state.theme === 'dark' ? 'light' : 'dark';
  playThemeTransition(nextTheme);
  state.theme = nextTheme;
  localStorage.setItem('devmatrix_theme', nextTheme);
  applyTheme(nextTheme);
  render();
}

function playThemeTransition(nextTheme) {
  const orb = document.createElement('div');
  orb.className = `theme-orb ${nextTheme === 'dark' ? 'to-moon' : 'to-sun'}`;
  orb.setAttribute('aria-hidden', 'true');
  document.body.appendChild(orb);
  window.setTimeout(() => orb.remove(), 1580);
}

async function ensureSession() {
  if (state.token) {
    try {
      const me = await api('auth/me');
      state.user = me.user;
      state.usage = me.usage;
      return true;
    } catch (_) {
      localStorage.removeItem('devmatrix_token');
      state.token = '';
    }
  }

  return false;
}

function setSession(payload) {
  state.token = payload.token;
  state.user = payload.user;
  localStorage.setItem('devmatrix_token', payload.token);
}

async function loginUser(form) {
  setBusy(true);
  try {
    const payload = await api('auth/login', {
      method: 'POST',
      body: {
        email: form.email.value.trim(),
        password: form.password.value
      },
      auth: false
    });
    setSession(payload);
    await loadProjects();
    state.mode = 'create';
    state.notice = { type: 'ok', text: 'Login berhasil. Kamu bisa mulai generate backend.' };
  } catch (error) {
    state.notice = toNotice(error, true);
  } finally {
    setBusy(false);
  }
}

async function loginAdmin(form) {
  setBusy(true);
  try {
    const payload = await api('auth/admin-login', {
      method: 'POST',
      body: {
        email: form.email.value.trim(),
        password: form.password.value,
        admin_code: form.admin_code.value.trim()
      },
      auth: false
    });
    setSession(payload);
    await loadProjects();
    await openAdminDashboard();
  } catch (error) {
    state.notice = toNotice(error, true);
  } finally {
    setBusy(false);
  }
}

async function registerUser(form) {
  setBusy(true);
  try {
    const payload = await api('auth/register', {
      method: 'POST',
      body: {
        name: form.name.value.trim(),
        email: form.email.value.trim(),
        password: form.password.value
      },
      auth: false
    });
    setSession(payload);
    await loadProjects();
    state.mode = 'create';
    state.notice = { type: 'ok', text: 'Registrasi berhasil. Mulai dari template, lalu review schema sebelum generate.' };
  } catch (error) {
    state.notice = toNotice(error, true);
  } finally {
    setBusy(false);
  }
}

async function logout() {
  try {
    if (state.token) {
      await api('auth/logout', { method: 'POST' });
    }
  } catch (_) {
    // Local logout still clears the browser session.
  }

  localStorage.removeItem('devmatrix_token');
  state.token = '';
  state.user = null;
  state.usage = null;
  state.projects = [];
  state.detail = null;
  state.selectedId = '';
  state.mode = 'create';
  state.authMode = 'login';
  state.notice = { type: 'ok', text: 'Kamu sudah logout.' };
  render();
}

async function loadProjects() {
  const [me, projects, stats, billing] = await Promise.all([api('auth/me'), api('projects'), api('stats/me'), api('billing/me')]);
  state.user = me.user;
  state.usage = me.usage;
  state.projects = projects.items || [];
  state.stats = stats;
  state.billing = billing;
}

async function selectProject(projectId, shouldRender = true) {
  setBusy(true);
  try {
    state.selectedId = projectId;
    state.mode = 'detail';
    state.detail = await api(`projects/${projectId}`);
    resetSchemaDraft();
    state.notice = null;
  } catch (error) {
    state.notice = toNotice(error, true);
  } finally {
    setBusy(false, shouldRender);
  }
}

async function createProject(event) {
  const form = event.target;
  const submitter = event.submitter;
  const shouldParse = submitter?.dataset.intent !== 'draft';
  const payload = {
    name: form.name.value.trim(),
    database_type: form.database_type.value,
    prompt: form.prompt.value.trim(),
    framework: 'laravel',
    technology_options: readTechnologyOptions(form),
    ui_blueprint: state.uiSelection
  };

  setBusy(true);
  try {
    const project = await api('projects', { method: 'POST', body: payload });
    state.selectedId = project.id;

    if (shouldParse) {
      await api(`projects/${project.id}/parse`, {
        method: 'POST',
        body: { prompt: payload.prompt, language: 'id' }
      });
      state.notice = { type: 'ok', text: 'Requirement berhasil diparse. Schema siap direview.' };
    } else {
      state.notice = { type: 'ok', text: 'Draft project berhasil disimpan.' };
    }

    await loadProjects();
    state.detail = await api(`projects/${project.id}`);
    state.mode = 'detail';
    resetSchemaDraft();
  } catch (error) {
    state.notice = toNotice(error, true);
  } finally {
    setBusy(false);
  }
}

async function customizeCurrentTemplate() {
  const form = document.getElementById('createForm');
  if (!form) return;

  const technologyOptions = readTechnologyOptions(form);
  const body = {
    template: state.selectedTemplate,
    app_name: form.name.value.trim() || templates[state.selectedTemplate].name,
    audience: form.ai_audience.value.trim() || 'developer dan product builder',
    roles: splitComma(form.ai_roles.value),
    entities: splitComma(form.ai_entities.value),
    features: splitComma(form.ai_features.value),
    technology_options: technologyOptions
  };

  state.createDraft = {
    template: state.selectedTemplate,
    name: body.app_name,
    prompt: form.prompt.value.trim(),
    ai_audience: body.audience,
    ai_roles: form.ai_roles.value,
    ai_entities: form.ai_entities.value,
    ai_features: form.ai_features.value,
    technology_options: technologyOptions
  };
  state.busy = true;
  render();

  try {
    const result = await api('ai/customize-template', {
      method: 'POST',
      body,
      auth: false
    });
    state.createDraft = {
      template: state.selectedTemplate,
      name: body.app_name,
      prompt: result.prompt,
      ai_audience: body.audience,
      ai_roles: result.roles.join(', '),
      ai_entities: result.entities.join(', '),
      ai_features: (result.features || body.features).join(', '),
      technology_options: result.technology_options || technologyOptions
    };
    state.notice = { type: 'ok', text: `AI customizer lokal menyiapkan prompt baru dengan engine ${result.ai_engine}.` };
  } catch (error) {
    state.notice = toNotice(error, true);
  } finally {
    state.busy = false;
    render();
  }
}

async function openAdminDashboard() {
  state.mode = 'admin';
  state.adminTab = 'overview';
  state.detail = null;
  state.selectedId = '';
  setBusy(true);
  try {
    state.adminMembers = await api('admin/members');
    state.notice = { type: 'ok', text: 'Admin Console siap untuk member, membership, trial, dan pembayaran.' };
  } catch (error) {
    state.notice = toNotice(error, true);
  } finally {
    setBusy(false);
  }
}

async function openMemberWorkspace() {
  state.mode = 'create';
  state.adminMembers = null;
  state.notice = null;
  if (state.projects.length > 0) {
    await selectProject(state.selectedId || state.projects[0].id);
    return;
  }
  render();
}

async function saveMember(memberId) {
  if (!memberId) return;
  const plan = document.querySelector(`[data-member-plan="${cssEscape(memberId)}"]`)?.value || 'free';
  const status = document.querySelector(`[data-member-status="${cssEscape(memberId)}"]`)?.value || 'active';
  const membership = document.querySelector(`[data-member-membership="${cssEscape(memberId)}"]`)?.value || 'trial';
  const billing = document.querySelector(`[data-member-billing="${cssEscape(memberId)}"]`)?.value || 'trialing';
  const trialDays = document.querySelector(`[data-member-trial="${cssEscape(memberId)}"]`)?.value || '';

  setBusy(true);
  try {
    await api(`admin/members/${memberId}`, {
      method: 'PATCH',
      body: { plan, status, membership_status: membership, billing_status: billing, trial_days: trialDays === '' ? undefined : Number(trialDays) }
    });
    state.adminMembers = await api('admin/members');
    state.notice = { type: 'ok', text: 'Data member berhasil diperbarui.' };
  } catch (error) {
    state.notice = toNotice(error, true);
  } finally {
    setBusy(false);
  }
}

async function savePlan(planId) {
  if (!planId) return;
  const monthlyPrice = document.querySelector(`[data-plan-price="${cssEscape(planId)}"]`)?.value ?? '';
  const projectLimit = document.querySelector(`[data-plan-projects="${cssEscape(planId)}"]`)?.value ?? 0;
  const parseLimit = document.querySelector(`[data-plan-parses="${cssEscape(planId)}"]`)?.value ?? 0;
  const generationLimit = document.querySelector(`[data-plan-generations="${cssEscape(planId)}"]`)?.value ?? 0;
  const status = document.querySelector(`[data-plan-status="${cssEscape(planId)}"]`)?.value || 'research';

  setBusy(true);
  try {
    await api(`admin/plans/${planId}`, {
      method: 'PATCH',
      body: {
        monthly_price: monthlyPrice === '' ? null : Number(monthlyPrice),
        project_limit: Number(projectLimit),
        parse_limit: Number(parseLimit),
        generation_limit: Number(generationLimit),
        status
      }
    });
    state.adminMembers = await api('admin/members');
    state.notice = { type: 'ok', text: 'Plan membership berhasil diperbarui.' };
  } catch (error) {
    state.notice = toNotice(error, true);
  } finally {
    setBusy(false);
  }
}

async function openBillingDashboard() {
  state.mode = 'billing';
  state.detail = null;
  state.selectedId = '';
  setBusy(true);
  try {
    state.billing = await api('billing/me');
    state.notice = { type: 'ok', text: 'Billing dan membership siap dikelola.' };
  } catch (error) {
    state.notice = toNotice(error, true);
  } finally {
    setBusy(false);
  }
}

async function checkoutPlan(planId) {
  setBusy(true);
  try {
    await api('billing/checkout', {
      method: 'POST',
      body: { plan_id: planId, method: 'devmatrix_pay_local' }
    });
    await loadProjects();
    state.mode = 'billing';
    state.notice = { type: 'ok', text: 'Invoice DevMatrix Pay dibuat. Kamu bisa mensimulasikan pembayaran lokal.' };
  } catch (error) {
    state.notice = toNotice(error, true);
  } finally {
    setBusy(false);
  }
}

async function payPayment(paymentId) {
  if (!paymentId) return;
  setBusy(true);
  try {
    await api(`payments/${paymentId}/pay`, {
      method: 'POST',
      body: { reference: `LOCAL-${Date.now()}` }
    });
    await loadProjects();
    state.mode = 'billing';
    state.notice = { type: 'ok', text: 'Pembayaran lokal berhasil. Membership aktif.' };
  } catch (error) {
    state.notice = toNotice(error, true);
  } finally {
    setBusy(false);
  }
}

async function adminSetPaymentStatus(paymentId, status) {
  if (!paymentId) return;
  setBusy(true);
  try {
    await api(`admin/payments/${paymentId}`, {
      method: 'PATCH',
      body: { status, reference: `ADMIN-${Date.now()}` }
    });
    state.adminMembers = await api('admin/members');
    state.adminTab = 'payments';
    state.notice = { type: 'ok', text: `Status pembayaran diperbarui menjadi ${status}.` };
  } catch (error) {
    state.notice = toNotice(error, true);
  } finally {
    setBusy(false);
  }
}

async function deployGeneration(generationId, target) {
  if (!generationId) return;
  setBusy(true);
  try {
    const payload = await api(`generations/${generationId}/deploy`, {
      method: 'POST',
      body: { target }
    });
    if (state.detail?.id) {
      state.detail = await api(`projects/${state.detail.id}`);
    }
    state.notice = { type: 'ok', text: `${payload.deployment.provider} siap. Preview dan instruksi deploy tersedia di Launch Center.` };
  } catch (error) {
    state.notice = toNotice(error, true);
  } finally {
    setBusy(false);
  }
}

function openProjectUiBuilder() {
  if (state.detail?.ui_blueprint?.length) {
    state.uiSelection = clone(state.detail.ui_blueprint);
  }
  state.mode = 'ui-builder';
  state.notice = { type: 'ok', text: 'Customize UI project ini, lalu simpan blueprint sebelum deploy/export.' };
  render();
}

async function saveUiBlueprint() {
  if (!state.detail?.id && !state.selectedId) {
    state.notice = { type: 'ok', text: 'Blueprint UI tersimpan di sesi ini dan akan ikut project baru berikutnya.' };
    render();
    return;
  }
  const projectId = state.detail?.id || state.selectedId;
  setBusy(true);
  try {
    state.detail = await api(`projects/${projectId}`, {
      method: 'PATCH',
      body: { ui_blueprint: state.uiSelection }
    });
    state.mode = 'detail';
    state.notice = { type: 'ok', text: 'UI blueprint project berhasil disimpan.' };
  } catch (error) {
    state.notice = toNotice(error, true);
  } finally {
    setBusy(false);
  }
}

function addUiComponent(componentId) {
  const component = uiComponents.find((item) => item.id === componentId);
  if (!component) return;
  state.uiSelection.push(component);
  state.notice = { type: 'ok', text: `${component.name} ditambahkan ke blueprint UI.` };
  render();
}

function removeUiComponent(index) {
  if (index < 0 || index >= state.uiSelection.length) return;
  const [removed] = state.uiSelection.splice(index, 1);
  state.notice = { type: 'ok', text: `${removed.name} dihapus dari blueprint UI.` };
  render();
}

function moveUiComponent(index, direction) {
  const offset = direction === 'down' ? 1 : -1;
  const targetIndex = index + offset;
  if (index < 0 || targetIndex < 0 || index >= state.uiSelection.length || targetIndex >= state.uiSelection.length) return;
  const [item] = state.uiSelection.splice(index, 1);
  state.uiSelection.splice(targetIndex, 0, item);
  render();
}

async function parseCurrentProject() {
  if (!state.detail) return;
  const textarea = document.getElementById('projectPrompt');
  const prompt = textarea ? textarea.value.trim() : state.detail.prompt;

  setBusy(true);
  try {
    await api(`projects/${state.detail.id}/parse`, {
      method: 'POST',
      body: { prompt, language: 'id' }
    });
    await loadProjects();
    state.detail = await api(`projects/${state.detail.id}`);
    resetSchemaDraft();
    state.activeTab = 'entities';
    state.notice = { type: 'ok', text: 'Schema baru berhasil dibuat dari prompt.' };
  } catch (error) {
    state.notice = toNotice(error, true);
  } finally {
    setBusy(false);
  }
}

async function saveSchema(changeNote) {
  const schema = currentSchema();
  if (!schema || !state.schemaId) return;

  let payloadSchema = schema;
  if (state.activeTab === 'raw') {
    const raw = document.getElementById('rawSchema')?.value || '';
    try {
      payloadSchema = JSON.parse(raw);
    } catch (_) {
      state.notice = { type: 'error', text: 'JSON belum valid. Periksa koma, kurung, dan tanda kutip.' };
      render();
      return;
    }
  }

  setBusy(true);
  try {
    const saved = await api(`schemas/${state.schemaId}`, {
      method: 'PUT',
      body: { schema: payloadSchema, change_note: changeNote }
    });
    await loadProjects();
    state.detail = await api(`projects/${saved.project_id}`);
    resetSchemaDraft();
    state.notice = { type: 'ok', text: `Schema v${saved.version_number} berhasil disimpan.` };
  } catch (error) {
    state.notice = toNotice(error, true);
  } finally {
    setBusy(false);
  }
}

async function validateSchema() {
  const schema = currentSchema();
  if (!schema) return;

  setBusy(true);
  try {
    const result = await api('schemas/validate', {
      method: 'POST',
      body: { schema }
    });
    state.notice = {
      type: result.valid ? 'ok' : 'error',
      text: result.valid
        ? `Schema valid. Quality score ${result.quality_score}/100, permission coverage ${result.summary.permission_coverage}%.`
        : `Schema belum valid: ${result.errors.join(' ')}`
    };
  } catch (error) {
    state.notice = toNotice(error, true);
  } finally {
    setBusy(false);
  }
}

function exportSchema() {
  const schema = currentSchema();
  if (!schema) return;

  const blob = new Blob([JSON.stringify(schema, null, 2)], { type: 'application/json' });
  const url = URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.href = url;
  link.download = `${normalizeSnake(schema.app_name || 'devmatrix')}-schema-v1.json`;
  document.body.appendChild(link);
  link.click();
  link.remove();
  URL.revokeObjectURL(url);
  state.notice = { type: 'ok', text: 'Schema JSON sudah diexport.' };
  render();
}

async function addRole() {
  const schema = currentSchema();
  if (!schema) return;

  const name = normalizeSnake(document.getElementById('newRoleName')?.value || '');
  const description = (document.getElementById('newRoleDescription')?.value || '').trim() || `Role ${name}.`;

  if (!name) {
    state.notice = { type: 'error', text: 'Nama role wajib diisi.' };
    render();
    return;
  }
  if (schema.roles.some((role) => role.name === name)) {
    state.notice = { type: 'error', text: `Role ${name} sudah ada.` };
    render();
    return;
  }

  schema.roles.push({ name, description });
  schema.entities.forEach((entity) => {
    schema.permissions.push({ role: name, entity: entity.name, actions: ['read'] });
  });
  await saveSchema(`Menambah role ${name}.`);
}

async function removeRole(roleName) {
  const schema = currentSchema();
  if (!schema || !roleName) return;
  if (schema.roles.length <= 1) {
    state.notice = { type: 'error', text: 'Minimal harus ada satu role.' };
    render();
    return;
  }

  schema.roles = schema.roles.filter((role) => role.name !== roleName);
  schema.permissions = schema.permissions.filter((permission) => permission.role !== roleName);
  await saveSchema(`Menghapus role ${roleName}.`);
}

async function generateCurrentProject() {
  if (!state.detail || !state.schemaId) return;
  const issues = schemaIssues(currentSchema());
  if (issues.errors.length) {
    state.notice = { type: 'error', text: `Generate ditahan: ${issues.errors[0]}` };
    render();
    return;
  }

  setBusy(true);
  try {
    await api(`projects/${state.detail.id}/generate`, {
      method: 'POST',
      body: { schema_id: state.schemaId }
    });
    await loadProjects();
    state.detail = await api(`projects/${state.detail.id}`);
    state.notice = { type: 'ok', text: 'Backend Laravel selesai digenerate. ZIP siap diunduh.' };
  } catch (error) {
    state.notice = toNotice(error, true);
  } finally {
    setBusy(false);
  }
}

async function addField(entityName) {
  const schema = currentSchema();
  if (!schema) return;

  const nameInput = document.querySelector(`[data-field-name="${entityName}"]`);
  const typeInput = document.querySelector(`[data-field-type="${entityName}"]`);
  const requiredInput = document.querySelector(`[data-field-required="${entityName}"]`);
  const fieldName = normalizeSnake(nameInput?.value || '');
  const fieldType = typeInput?.value || 'string';

  if (!fieldName) {
    state.notice = { type: 'error', text: 'Nama field wajib diisi.' };
    render();
    return;
  }

  const entity = schema.entities.find((item) => item.name === entityName);
  if (!entity) return;
  if (entity.fields.some((field) => field.name === fieldName)) {
    state.notice = { type: 'error', text: `Field ${fieldName} sudah ada pada ${entityName}.` };
    render();
    return;
  }

  entity.fields.push({
    name: fieldName,
    type: fieldType,
    required: Boolean(requiredInput?.checked),
    unique: false,
    nullable: !requiredInput?.checked,
    max_length: fieldType === 'string' ? 150 : null,
    default: null,
    validation_rules: fieldType === 'string' ? ['nullable', 'string', 'max:150'] : ['nullable', fieldType === 'decimal' ? 'numeric' : fieldType]
  });

  await saveSchema(`Menambah field ${fieldName} pada ${entityName}.`);
}

async function addEntity() {
  const schema = currentSchema();
  if (!schema) return;

  const name = pluralize(normalizeSnake(document.getElementById('newEntityName')?.value || ''));
  const label = (document.getElementById('newEntityLabel')?.value || '').trim() || humanize(name);

  if (!name) {
    state.notice = { type: 'error', text: 'Nama entity wajib diisi.' };
    render();
    return;
  }
  if (schema.entities.some((entity) => entity.name === name)) {
    state.notice = { type: 'error', text: `Entity ${name} sudah ada.` };
    render();
    return;
  }

  schema.entities.push({
    name,
    label,
    timestamps: true,
    soft_deletes: false,
    fields: [
      {
        name: 'name',
        type: 'string',
        required: true,
        unique: false,
        nullable: false,
        max_length: 150,
        default: null,
        validation_rules: ['required', 'string', 'max:150']
      },
      {
        name: 'description',
        type: 'text',
        required: false,
        unique: false,
        nullable: true,
        max_length: null,
        default: null,
        validation_rules: ['nullable', 'string']
      }
    ]
  });

  schema.roles.forEach((role) => {
    schema.permissions.push({ role: role.name, entity: name, actions: ['read'] });
  });
  await saveSchema(`Menambah entity ${name}.`);
}

async function removeEntity(entityName) {
  const schema = currentSchema();
  if (!schema || !entityName) return;
  if (schema.entities.length <= 1) {
    state.notice = { type: 'error', text: 'Minimal harus ada satu entity.' };
    render();
    return;
  }

  schema.entities = schema.entities.filter((entity) => entity.name !== entityName);
  schema.relationships = schema.relationships.filter((rel) => rel.from !== entityName && rel.to !== entityName);
  schema.permissions = schema.permissions.filter((permission) => permission.entity !== entityName);
  await saveSchema(`Menghapus entity ${entityName}.`);
}

async function removeField(entityName, fieldName) {
  const schema = currentSchema();
  if (!schema) return;
  const entity = schema.entities.find((item) => item.name === entityName);
  if (!entity) return;
  entity.fields = entity.fields.filter((field) => field.name !== fieldName);
  await saveSchema(`Menghapus field ${fieldName} dari ${entityName}.`);
}

async function addRelation() {
  const schema = currentSchema();
  if (!schema) return;

  const from = document.getElementById('relationFrom')?.value || '';
  const to = document.getElementById('relationTo')?.value || '';
  const type = document.getElementById('relationType')?.value || 'one-to-many';
  const onDelete = document.getElementById('relationOnDelete')?.value || 'cascade';
  const foreignKeyInput = normalizeSnake(document.getElementById('relationForeignKey')?.value || '');
  const foreignKey = foreignKeyInput || `${singularize(from)}_id`;

  if (!from || !to || from === to) {
    state.notice = { type: 'error', text: 'Relasi butuh entity asal dan tujuan yang berbeda.' };
    render();
    return;
  }

  const duplicate = schema.relationships.some((rel) => rel.from === from && rel.to === to && rel.foreign_key === foreignKey);
  if (duplicate) {
    state.notice = { type: 'error', text: 'Relasi yang sama sudah ada.' };
    render();
    return;
  }

  schema.relationships.push({
    name: `${from}_${to}`,
    from,
    to,
    type,
    foreign_key: foreignKey,
    on_delete: onDelete
  });

  if (type !== 'many-to-many') {
    const targetEntity = schema.entities.find((entity) => entity.name === to);
    if (targetEntity && !targetEntity.fields.some((field) => field.name === foreignKey)) {
      targetEntity.fields.push({
        name: foreignKey,
        type: 'foreignId',
        required: false,
        unique: type === 'one-to-one',
        nullable: true,
        max_length: null,
        default: null,
        validation_rules: ['nullable', 'integer']
      });
    }
  }

  await saveSchema(`Menambah relasi ${from} ke ${to}.`);
}

async function addDesignerRelation(from, to) {
  const schema = currentSchema();
  if (!schema) return;

  const type = document.getElementById('designerRelationType')?.value || 'one-to-many';
  const customForeignKey = normalizeSnake(document.getElementById('designerForeignKey')?.value || '');
  const foreignKey = customForeignKey || `${singularize(from)}_id`;
  const duplicate = schema.relationships.some((rel) => rel.from === from && rel.to === to && rel.foreign_key === foreignKey);
  if (duplicate) {
    state.notice = { type: 'error', text: `Relasi ${from} ke ${to} sudah ada.` };
    render();
    return;
  }

  schema.relationships.push({
    name: `${from}_${to}`,
    from,
    to,
    type,
    foreign_key: foreignKey,
    on_delete: 'cascade'
  });

  const targetEntity = schema.entities.find((entity) => entity.name === to);
  if (type !== 'many-to-many' && targetEntity && !targetEntity.fields.some((field) => field.name === foreignKey)) {
    targetEntity.fields.push({
      name: foreignKey,
      type: 'foreignId',
      required: false,
      unique: type === 'one-to-one',
      nullable: true,
      max_length: null,
      default: null,
      validation_rules: ['nullable', 'integer']
    });
  }

  await saveSchema(`Menambah relasi visual ${from} ke ${to}.`);
}

async function removeRelation(index) {
  const schema = currentSchema();
  if (!schema || index < 0 || index >= schema.relationships.length) return;
  const relation = schema.relationships[index];
  schema.relationships.splice(index, 1);
  await saveSchema(`Menghapus relasi ${relation.from} ke ${relation.to}.`);
}

function updatePermission(role, entity, action, checked) {
  const schema = currentSchema();
  if (!schema) return;

  let permission = schema.permissions.find((item) => item.role === role && item.entity === entity);
  if (!permission) {
    permission = { role, entity, actions: [] };
    schema.permissions.push(permission);
  }

  const set = new Set(permission.actions);
  checked ? set.add(action) : set.delete(action);
  permission.actions = actions.filter((item) => set.has(item));
}

async function deleteCurrentProject() {
  if (!state.detail) return;
  const ok = window.confirm(`Hapus project "${state.detail.name}"?`);
  if (!ok) return;

  setBusy(true);
  try {
    await api(`projects/${state.detail.id}`, { method: 'DELETE' });
    state.detail = null;
    state.selectedId = '';
    state.mode = 'create';
    await loadProjects();
    state.notice = { type: 'ok', text: 'Project berhasil dihapus.' };
  } catch (error) {
    state.notice = toNotice(error, true);
  } finally {
    setBusy(false);
  }
}

async function sendFeedback(form) {
  setBusy(true);
  try {
    await api('feedback', {
      method: 'POST',
      body: {
        type: 'beta_feedback',
        rating: Number(form.rating.value || 0),
        message: form.message.value.trim(),
        project_id: state.detail?.id || null,
        generation_id: latestGeneration()?.id || null
      }
    });
    form.reset();
    state.notice = { type: 'ok', text: 'Feedback tersimpan.' };
  } catch (error) {
    state.notice = toNotice(error, true);
  } finally {
    setBusy(false);
  }
}

async function api(path, options = {}) {
  const headers = { 'Content-Type': 'application/json' };
  if (options.auth !== false && state.token) {
    headers.Authorization = `Bearer ${state.token}`;
  }

  const response = await fetch(`${API}/${path}`, {
    method: options.method || 'GET',
    headers,
    body: options.body ? JSON.stringify(options.body) : undefined
  });

  const text = await response.text();
  const payload = text ? JSON.parse(text) : {};

  if (!response.ok || payload.success === false) {
    const error = new Error(payload.error?.message || 'Request gagal.');
    error.code = payload.error?.code || 'REQUEST_FAILED';
    error.details = payload.error?.details || {};
    throw error;
  }

  return payload.data;
}

function renderAuthShell() {
  const isLogin = state.authMode === 'login';
  const isAdminLogin = state.authMode === 'admin';
  return `
    <div class="auth-shell">
      <nav class="marketing-nav">
        <div class="brand auth-brand">
          <div class="brand-mark">DM</div>
          <div>
            <h1>DevMatrix</h1>
            <p>Private beta</p>
          </div>
        </div>
        <div class="marketing-nav-links">
          <a href="#fitur">Fitur</a>
          <a href="#cara-pakai">Cara pakai</a>
          <a href="#alur">Alur</a>
          <a href="#dokumentasi">Dokumentasi</a>
          <a href="#teknologi">Teknologi</a>
          <a href="#membership">Membership</a>
          <a href="#faq">FAQ</a>
          ${themeToggleButton()}
        </div>
      </nav>

      <main class="marketing-page">
        <section class="hero-stage">
          <div class="auth-copy">
            <div class="hero-eyebrow">Full-stack Laravel generator - private beta</div>
            <h2>Buat aplikasi Laravel API + frontend dari prompt, lalu preview dan deploy.</h2>
            <p>DevMatrix membantu developer membuat auth, RBAC, CRUD API, migration, seeder, frontend starter, dokumentasi API, billing lokal, dan launch preview dari schema yang bisa kamu koreksi sebelum generator berjalan.</p>
            <div class="auth-proof">
              <span>10 golden cases</span>
              <span>Schema-first</span>
              <span>ZIP full-stack</span>
              <span>OpenAPI draft</span>
              <span>AI customizer lokal</span>
              <span>Database designer</span>
            </div>
          </div>

          <div class="auth-card hero-auth-card">
            <div class="auth-card-head">
              <div>
                <strong>${isAdminLogin ? 'Admin secure login' : (isLogin ? 'Masuk ke workspace' : 'Mulai private beta')}</strong>
                <p>${isAdminLogin ? 'Akses khusus untuk manajemen user, harga, trial, dan langganan.' : (isLogin ? 'Lanjutkan project yang sudah dibuat.' : 'Buat akun dan generate backend pertama.')}</p>
              </div>
              <span class="mini-pill">${isAdminLogin ? 'MFA' : 'Free beta'}</span>
            </div>
            <div class="tabbar auth-tabs">
              <button class="tab ${!isLogin && !isAdminLogin ? 'active' : ''}" type="button" data-action="show-register">Register</button>
              <button class="tab ${isLogin ? 'active' : ''}" type="button" data-action="show-login">Login</button>
              <button class="tab ${isAdminLogin ? 'active' : ''}" type="button" data-action="show-admin-login">Admin</button>
            </div>
            ${renderNotice()}
            ${isAdminLogin ? renderAdminLoginForm() : (isLogin ? renderLoginForm() : renderRegisterForm())}
            <p class="small auth-note">${isAdminLogin ? 'Kode admin default XAMPP ada di .env.example: 246810. Ubah sebelum dipakai publik.' : 'Harga membership belum ditentukan. Selama beta: 3 project, 5 parse, 5 generate per bulan.'}</p>
          </div>
        </section>

        <section class="preview-band">
          <div class="product-shot" aria-label="Preview DevMatrix">
            <div class="shot-toolbar">
              <span></span><span></span><span></span>
              <strong>Schema Review</strong>
            </div>
            <div class="shot-grid">
              <div>
                <small>Roles</small>
                <strong>owner, kasir</strong>
              </div>
              <div>
                <small>Entities</small>
                <strong>products, transactions, payments</strong>
              </div>
              <div>
                <small>Quality</small>
                <strong>100/100</strong>
              </div>
              <div>
                <small>Output</small>
                <strong>Laravel + Frontend + OpenAPI</strong>
              </div>
            </div>
          </div>
        </section>

        <section id="fitur" class="marketing-section">
          <div class="section-kicker">Fitur private beta</div>
          <div class="feature-grid">
            ${marketingFeature('Project builder', 'Buat project Laravel API dari prompt atau template golden case.')}
            ${marketingFeature('AI-safe schema', 'Parser hanya menghasilkan ProjectSchema v1, bukan kode bebas.')}
            ${marketingFeature('Schema editor', 'Edit roles, entities, fields, relationships, permission matrix, dan raw JSON.')}
            ${marketingFeature('Database designer', 'Buat tabel dengan UI drag and drop lalu tarik relasi antar tabel memakai kursor.')}
            ${marketingFeature('AI template customizer', 'Sistem AI lokal v3 untuk menyesuaikan template, role, entity, fitur, stack, API, security, frontend, dan release plan.')}
            ${marketingFeature('UI builder', 'Rakit blueprint tampilan dari 100+ komponen awal, dari header sampai footer.')}
            ${marketingFeature('Admin Console', 'Kelola member, membership, trial, pembayaran, status akun, dan usage produk.')}
            ${marketingFeature('Full-stack generator', 'Generate starter Laravel API plus frontend React/Vite, OpenAPI, README, dan test skeleton.')}
            ${marketingFeature('Quality check', 'Cek schema, warnings, permission coverage, dan quality score sebelum generate.')}
            ${marketingFeature('Launch Center', 'Preview website jadi, deploy lokal XAMPP, buat package, atau siapkan handoff Docker/Vercel/Cloudflare/VPS.')}
          </div>
        </section>

        <section id="cara-pakai" class="marketing-section howto-section">
          <div class="section-kicker">Cara pakai produk</div>
          <div class="howto-grid">
            ${howToItem('1', 'Register atau login', 'Masuk ke workspace beta, lalu pilih template awal sesuai domain produk.')}
            ${howToItem('2', 'Customize dengan AI lokal', 'Isi target pengguna, role, entity, fitur, stack, API style, data layer, dan deployment.')}
            ${howToItem('3', 'Review schema dan database', 'Edit field, permission, lalu buka database designer popup untuk drag/drop tabel dan tarik relasi.')}
            ${howToItem('4', 'Susun UI blueprint', 'Gunakan UI Builder untuk memilih komponen halaman sebelum handoff ke frontend.')}
            ${howToItem('5', 'Generate full-stack', 'Generate ZIP Laravel + frontend, cek OpenAPI, README, technology profile, dan preview file.')}
            ${howToItem('6', 'Preview dan deploy', 'Buka Launch Center untuk preview, deploy lokal XAMPP, local package, Docker, Vercel, Cloudflare, atau VPS handoff.')}
          </div>
        </section>

        <section id="alur" class="marketing-section">
          <div class="section-kicker">Cara kerja</div>
          <div class="workflow-row">
            ${workflowStep('1', 'Pilih template', 'Mulai dari sekolah, POS, inventory, klinik, atau custom prompt.')}
            ${workflowStep('2', 'Customize AI', 'Masukkan audience, role, entity, fitur, dan stack yang diinginkan.')}
            ${workflowStep('3', 'Design database', 'Review schema, drag tabel, dan tarik relasi antar entity.')}
            ${workflowStep('4', 'Generate full-stack', 'DevMatrix membuat starter Laravel, frontend, docs, dan test skeleton.')}
            ${workflowStep('5', 'Preview dan deploy', 'Tester bisa melihat hasil jadi, customize, lalu deploy lokal atau export.')}
          </div>
        </section>

        <section id="role-flow" class="marketing-section">
          <div class="section-kicker">Pemisahan area kerja</div>
          <div class="role-flow-grid">
            ${roleFlowCard('Member/User', ['Pilih aplikasi', 'Customize AI dan teknologi', 'Review schema dan database', 'Generate backend + frontend', 'Preview, deploy, download, dan feedback'])}
            ${roleFlowCard('Admin', ['Login admin dengan kode keamanan', 'Kelola member dan status akun', 'Atur plan, limit, trial, dan harga', 'Pantau invoice dan pembayaran', 'Konfirmasi payment lokal atau refund simulasi'])}
          </div>
        </section>

        <section id="dokumentasi" class="marketing-section">
          <div class="section-kicker">Dokumentasi ringkas</div>
          <div class="doc-grid">
            ${docTile('API platform', 'Endpoint utama berada di /api/v1 untuk auth, project, schema validation, generation, billing, deployment, feedback, AI customizer, dan admin members.')}
            ${docTile('ProjectSchema v1', 'Semua prompt diubah menjadi kontrak schema: roles, entities, relationships, permissions, assumptions, dan quality score.')}
            ${docTile('Generator output', 'ZIP berisi Laravel starter, frontend React/Vite, migration, controller, request validation, resource, seeder, route API, OpenAPI, README, dan test skeleton.')}
          </div>
        </section>

        <section id="teknologi" class="marketing-section">
          <div class="section-kicker">Teknologi yang digunakan</div>
          <div class="tech-stack-grid">
            ${techStackItem('UI app', 'Tailwind CSS v4, daisyUI v5, CSS custom properties, dan vanilla JS SPA ringan.')}
            ${techStackItem('Runtime MVP', 'PHP 8+, API lokal, JSON storage, session token, rate limit, audit log, dan readiness check.')}
            ${techStackItem('Output target', 'Laravel 13-ready profile, React/Vite frontend, Sanctum token auth, RBAC middleware, OpenAPI 3, PHPUnit skeleton.')}
            ${techStackItem('Peruntukan', 'Developer freelance, tim internal, student, bootcamp, dan product builder yang butuh starter backend cepat.')}
          </div>
        </section>

        <section class="marketing-section">
          <div class="section-kicker">Katalog aplikasi</div>
          <div class="template-showcase">
            ${Object.values(templates).slice(0, 16).map((item) => templateBadge(item.label, item.summary || item.name)).join('')}
          </div>
        </section>

        <section id="membership" class="marketing-section">
          <div class="section-kicker">Membership</div>
          <div class="pricing-grid">
            ${pricingCard('Free Beta', 'Rp 0 saat beta', '3 project, 5 parse, 5 generate per bulan.', 'Aktif sekarang')}
            ${pricingCard('Pro', 'Belum ditentukan', 'Kuota lebih besar, history lebih panjang, dan generator lebih lengkap.', 'Dalam riset')}
            ${pricingCard('Team', 'Belum ditentukan', 'Workspace tim, audit log, role anggota, dan kolaborasi schema.', 'Roadmap')}
          </div>
        </section>

        <section class="marketing-section">
          <div class="section-kicker">Batasan jujur MVP</div>
          <ul class="limit-list">
            <li>Output adalah starter backend, tetap perlu review developer sebelum production.</li>
            <li>Parser private beta masih deterministic-template based; AI lokal belum memakai model LLM besar.</li>
            <li>DevMatrix Pay Local adalah simulasi payment gateway untuk testing, belum memproses uang sungguhan.</li>
            <li>Deploy Vercel, Cloudflare, Docker, dan VPS saat ini berupa package/handoff profile; integrasi API provider bisa menjadi fase berikutnya.</li>
          </ul>
        </section>

        <section id="faq" class="marketing-section faq-section">
          <div class="section-kicker">FAQ singkat</div>
          <details open>
            <summary>Apakah harga membership sudah final?</summary>
            <p>Belum. Membership Pro dan Team masih dalam progres pengembangan dan riset harga.</p>
          </details>
          <details>
            <summary>Apakah hasil generate siap production?</summary>
            <p>Belum sepenuhnya. Hasilnya starter backend Laravel yang sudah punya struktur kuat untuk dikembangkan.</p>
          </details>
          <details>
            <summary>Apa yang harus tester coba?</summary>
            <p>Register, buat project dari template, review schema, generate ZIP, download, lalu beri feedback.</p>
          </details>
        </section>
      </main>
      ${renderLoadingOverlay()}
    </div>
  `;
}

function marketingFeature(title, body) {
  return `
    <article class="feature-item">
      <strong>${title}</strong>
      <p>${body}</p>
    </article>
  `;
}

function docTile(title, body) {
  return `
    <article class="doc-tile">
      <strong>${title}</strong>
      <p>${body}</p>
    </article>
  `;
}

function techStackItem(title, body) {
  return `
    <article class="tech-stack-item">
      <span>${title}</span>
      <p>${body}</p>
    </article>
  `;
}

function howToItem(number, title, body) {
  return `
    <article class="howto-item">
      <span>${number}</span>
      <strong>${title}</strong>
      <p>${body}</p>
    </article>
  `;
}

function workflowStep(number, title, body) {
  return `
    <article class="workflow-step">
      <span>${number}</span>
      <strong>${title}</strong>
      <p>${body}</p>
    </article>
  `;
}

function roleFlowCard(title, items) {
  return `
    <article class="role-flow-card">
      <strong>${title}</strong>
      <ol>
        ${items.map((item) => `<li>${escapeHtml(item)}</li>`).join('')}
      </ol>
    </article>
  `;
}

function templateBadge(title, body) {
  return `
    <div class="template-badge">
      <strong>${title}</strong>
      <span>${body}</span>
    </div>
  `;
}

function pricingCard(title, price, body, label) {
  return `
    <article class="pricing-card">
      <span class="mini-pill">${label}</span>
      <strong>${title}</strong>
      <h3>${price}</h3>
      <p>${body}</p>
    </article>
  `;
}

function renderLoginForm() {
  return `
    <form id="loginForm" class="auth-form">
      <label class="field">
        Email
        <input name="email" type="email" autocomplete="email" required>
      </label>
      <label class="field">
        Password
        <input name="password" type="password" autocomplete="current-password" required>
      </label>
      <button class="btn" type="submit" ${state.busy ? 'disabled' : ''}>Login</button>
    </form>
  `;
}

function renderAdminLoginForm() {
  return `
    <form id="adminLoginForm" class="auth-form">
      <label class="field">
        Email admin
        <input name="email" type="email" autocomplete="email" required>
      </label>
      <label class="field">
        Password
        <input name="password" type="password" autocomplete="current-password" required>
      </label>
      <label class="field">
        Kode keamanan admin
        <input name="admin_code" inputmode="numeric" autocomplete="one-time-code" minlength="6" required>
      </label>
      <button class="btn" type="submit" ${state.busy ? 'disabled' : ''}>Masuk Admin Console</button>
    </form>
  `;
}

function renderRegisterForm() {
  return `
    <form id="registerForm" class="auth-form">
      <label class="field">
        Nama
        <input name="name" autocomplete="name" required minlength="2">
      </label>
      <label class="field">
        Email
        <input name="email" type="email" autocomplete="email" required>
      </label>
      <label class="field">
        Password
        <input name="password" type="password" autocomplete="new-password" minlength="8" required>
      </label>
      <button class="btn" type="submit" ${state.busy ? 'disabled' : ''}>Mulai Private Beta</button>
    </form>
  `;
}

function render() {
  if (!state.token || !state.user) {
    root.innerHTML = renderAuthShell();
    return;
  }

  const usage = state.usage || { limits: { projects: 3, parses: 5, generations: 5 }, used: { projects: 0, parses: 0, generations: 0 } };
  const isAdminMode = state.mode === 'admin';
  const isBuilderMode = state.mode === 'ui-builder';

  root.innerHTML = `
    <div class="app-shell ${isAdminMode ? 'admin-app-shell' : ''}">
      <header class="topbar">
        <div class="brand">
          <div class="brand-mark">DM</div>
          <div>
            <h1>${isAdminMode ? 'DevMatrix Admin' : 'DevMatrix'}</h1>
            <p>${isAdminMode ? 'Manajemen member, payment, trial, dan membership.' : 'Buat Laravel API + frontend dari prompt dalam hitungan menit.'}</p>
          </div>
        </div>
        <div class="top-actions">
          ${isAdminMode ? '' : `<div class="usage-strip">
            ${usagePill('Project', usage.used.projects, usage.limits.projects)}
            ${usagePill('Parse', usage.used.parses, usage.limits.parses)}
            ${usagePill('Generate', usage.used.generations, usage.limits.generations)}
          </div>`}
          ${themeToggleButton()}
          ${state.user?.is_admin && state.user?.admin_verified && !isAdminMode ? '<button class="ghost-btn" type="button" data-action="admin-dashboard">Admin Console</button>' : ''}
          ${isAdminMode ? '<button class="ghost-btn" type="button" data-action="member-workspace">Member Workspace</button>' : ''}
          <span class="mini-pill"><strong>${escapeHtml(state.user?.name || 'Demo')}</strong> ${escapeHtml(state.user?.plan || 'free')}</span>
          <button class="ghost-btn" type="button" data-action="logout">Logout</button>
        </div>
      </header>
      ${isAdminMode ? `
      <div class="admin-layout">
        <main class="main-panel admin-main-panel">
          ${renderNotice()}
          ${renderAdminDashboard()}
        </main>
      </div>
      ` : `
      <div class="layout ${isBuilderMode ? 'builder-workspace' : ''}">
        ${renderSidebar()}
        <main class="main-panel ${isBuilderMode ? 'builder-main-panel' : ''}">
          ${renderNotice()}
          ${state.mode === 'billing' ? renderBillingDashboard() : (state.mode === 'ui-builder' ? renderUiBuilder() : (state.mode === 'detail' && state.detail ? renderDetail() : renderCreateProject()))}
        </main>
        ${isBuilderMode ? '' : renderRightPanel()}
      </div>
      `}
      ${renderDesignerModal()}
      ${renderLoadingOverlay()}
    </div>
  `;
}

function renderSidebar() {
  return `
    <aside class="sidebar">
      <div class="side-card">
        <div class="side-header">
          <h2>Projects</h2>
          <button class="icon-btn" type="button" data-action="new-project" title="Buat project baru">+</button>
        </div>
        <button class="admin-nav-btn" type="button" data-action="ui-builder">UI Builder</button>
        <button class="admin-nav-btn" type="button" data-action="billing-dashboard">Billing & Membership</button>
        <div class="project-list">
          ${state.projects.length ? state.projects.map(renderProjectItem).join('') : '<div class="empty-state">Belum ada project. Mulai dari template sekolah, POS, atau inventory.</div>'}
        </div>
      </div>
    </aside>
  `;
}

function renderProjectItem(project) {
  const active = project.id === state.selectedId ? ' active' : '';
  return `
    <button class="project-item${active}" type="button" data-project-id="${project.id}">
      <span class="project-title">
        <strong>${escapeHtml(project.name)}</strong>
        <span class="status-pill status-${project.status}">${project.status}</span>
      </span>
      <span class="small">${project.framework} / ${project.database_type}</span>
      <span class="small">${project.latest_generation ? `Generation: ${project.latest_generation.status}` : 'Belum generate'}</span>
    </button>
  `;
}

function renderMemberFlow(current) {
  const steps = [
    ['create', '1', 'Pilih aplikasi', 'Template + stack'],
    ['parse', '2', 'Parse requirement', 'Prompt jadi schema'],
    ['schema', '3', 'Review schema', 'Entity + relasi'],
    ['generate', '4', 'Generate app', 'Backend + frontend'],
    ['launch', '5', 'Preview/deploy', 'Launch Center'],
  ];
  const order = steps.map(([key]) => key);
  const currentIndex = Math.max(0, order.indexOf(current));

  return `
    <section class="flow-guide" aria-label="Alur member">
      ${steps.map(([key, number, title, body], index) => `
        <div class="flow-step ${index < currentIndex ? 'done' : ''} ${key === current ? 'active' : ''}">
          <span>${number}</span>
          <strong>${title}</strong>
          <small>${body}</small>
        </div>
      `).join('')}
    </section>
  `;
}

function renderCreateProject() {
  const template = templates[state.selectedTemplate];
  const draft = projectDraft(template);
  return `
    ${renderMemberFlow('create')}
    <section class="surface">
      <div class="hero-line">
        <div>
          <h2>Aplikasi full-stack baru</h2>
          <p>DevMatrix membuat auth, RBAC, CRUD API, migration, seeder, database design, frontend starter, dan draft OpenAPI dari ProjectSchema yang bisa kamu review.</p>
        </div>
        <span class="status-pill status-ready">XAMPP launch ready</span>
      </div>

      <form id="createForm">
        <div class="app-template-panel">
          <div class="section-header">
            <div>
              <h2>Pilih aplikasi awal</h2>
              <p class="muted small">Mulai dari katalog industri, lalu AI lokal akan menyesuaikan role, entity, fitur, dan stack.</p>
            </div>
            <span class="mini-pill">${Object.keys(templates).length} aplikasi</span>
          </div>
        <div class="template-row app-template-grid">
          ${Object.entries(templates).map(([key, item]) => `
            <button class="template-btn app-template-card ${key === state.selectedTemplate ? 'active' : ''}" type="button" data-template="${key}">
              <span>${escapeHtml(item.category || 'Aplikasi')}</span>
              <strong>${escapeHtml(item.label)}</strong>
              <small>${escapeHtml(item.summary || item.name)}</small>
            </button>
          `).join('')}
        </div>
        </div>

        <div class="ai-studio">
          <div class="section-header">
            <div>
              <h2>AI Template Studio</h2>
              <p class="muted small">Customizer lokal buatan DevMatrix untuk merakit prompt dari template, role, entity, fitur, dan pilihan teknologi.</p>
            </div>
            <span class="mini-pill">devmatrix-local-ai-v3</span>
          </div>
          <div class="ai-grid">
            <label class="field">
              Target pengguna
              <input name="ai_audience" value="${escapeHtml(draft.ai_audience)}" placeholder="developer freelance, UMKM, sekolah">
            </label>
            <label class="field">
              Role
              <input name="ai_roles" value="${escapeHtml(draft.ai_roles)}" placeholder="admin, manager, user">
            </label>
            <label class="field">
              Entity
              <input name="ai_entities" value="${escapeHtml(draft.ai_entities)}" placeholder="products, orders, payments">
            </label>
            <label class="field">
              Fitur khusus
              <input name="ai_features" value="${escapeHtml(draft.ai_features)}" placeholder="laporan, import CSV, approval">
            </label>
          </div>
          ${renderTechnologyOptions(draft.technology_options)}
          <div class="actions-row">
            <button class="ghost-btn" type="button" data-action="customize-template" ${state.busy ? 'disabled' : ''}>Customize dengan AI lokal</button>
          </div>
        </div>

        <div class="form-grid">
          <label class="field">
            Nama project
            <input name="name" value="${escapeHtml(draft.name)}" maxlength="150" required>
          </label>
          <label class="field">
            Database
            <select name="database_type">
              <option value="mysql">MySQL</option>
              <option value="postgresql">PostgreSQL</option>
            </select>
          </label>
          <label class="field-full">
            Prompt requirement
            <textarea name="prompt" required>${escapeHtml(draft.prompt)}</textarea>
          </label>
        </div>
        <div class="actions-row">
          <button class="ghost-btn" type="submit" data-intent="draft" ${state.busy ? 'disabled' : ''}>Simpan Draft</button>
          <button class="btn" type="submit" data-intent="parse" ${state.busy ? 'disabled' : ''}>Parse Requirement</button>
        </div>
      </form>
    </section>
  `;
}

function projectDraft(template) {
  if (state.createDraft?.template === state.selectedTemplate) {
    return {
      ...state.createDraft,
      technology_options: normalizeTechnologyOptions(state.createDraft.technology_options)
    };
  }

  return {
    template: state.selectedTemplate,
    name: template.name,
    prompt: template.prompt,
    ai_audience: template.audience || 'developer, founder, dan tim operasional',
    ai_roles: (template.roles || []).join(', '),
    ai_entities: (template.entities || []).join(', '),
    ai_features: (template.features || []).join(', '),
    technology_options: normalizeTechnologyOptions()
  };
}

function renderTechnologyOptions(options = technologyDefaults) {
  const normalized = normalizeTechnologyOptions(options);

  return `
    <div class="tech-options">
      <div class="tech-options-head">
        <strong>Opsi teknologi output</strong>
        <span class="small">Dipakai sebagai arahan generator dan dokumentasi ZIP.</span>
      </div>
      <div class="tech-options-grid">
        <label class="field">
          Backend
          <select name="backend_framework">
            ${Object.entries(technologyLabels.backend_framework).map(([value, label]) => option(value, label, normalized.backend_framework)).join('')}
          </select>
        </label>
        <label class="field">
          Frontend preset
          <select name="frontend_preset">
            ${Object.entries(technologyLabels.frontend_preset).map(([value, label]) => option(value, label, normalized.frontend_preset)).join('')}
          </select>
        </label>
        <label class="field">
          UI preset
          <select name="ui_preset">
            ${Object.entries(technologyLabels.ui_preset).map(([value, label]) => option(value, label, normalized.ui_preset)).join('')}
          </select>
        </label>
        <label class="field">
          Auth mode
          <select name="auth_preset">
            ${Object.entries(technologyLabels.auth_preset).map(([value, label]) => option(value, label, normalized.auth_preset)).join('')}
          </select>
        </label>
        <label class="field">
          Docs
          <select name="docs_preset">
            ${Object.entries(technologyLabels.docs_preset).map(([value, label]) => option(value, label, normalized.docs_preset)).join('')}
          </select>
        </label>
        <label class="field">
          API style
          <select name="api_style">
            ${Object.entries(technologyLabels.api_style).map(([value, label]) => option(value, label, normalized.api_style)).join('')}
          </select>
        </label>
        <label class="field">
          Data layer
          <select name="data_layer">
            ${Object.entries(technologyLabels.data_layer).map(([value, label]) => option(value, label, normalized.data_layer)).join('')}
          </select>
        </label>
        <label class="field">
          Deployment
          <select name="deployment_preset">
            ${Object.entries(technologyLabels.deployment_preset).map(([value, label]) => option(value, label, normalized.deployment_preset)).join('')}
          </select>
        </label>
        <label class="field">
          AI preset
          <select name="ai_preset">
            ${Object.entries(technologyLabels.ai_preset).map(([value, label]) => option(value, label, normalized.ai_preset)).join('')}
          </select>
        </label>
        <div class="toggle-stack">
          <label class="mini-pill"><input name="include_admin_starter" type="checkbox" ${normalized.include_admin_starter ? 'checked' : ''}> Admin starter</label>
          <label class="mini-pill"><input name="include_api_tests" type="checkbox" ${normalized.include_api_tests ? 'checked' : ''}> API tests</label>
          <label class="mini-pill"><input name="include_ui_builder" type="checkbox" ${normalized.include_ui_builder ? 'checked' : ''}> UI builder</label>
          <label class="mini-pill"><input name="include_observability" type="checkbox" ${normalized.include_observability ? 'checked' : ''}> Observability</label>
          <label class="mini-pill"><input name="include_queue" type="checkbox" ${normalized.include_queue ? 'checked' : ''}> Queue</label>
          <label class="mini-pill"><input name="include_multi_tenant" type="checkbox" ${normalized.include_multi_tenant ? 'checked' : ''}> Multi-tenant</label>
        </div>
      </div>
    </div>
  `;
}

function option(value, label, selected) {
  return `<option value="${escapeHtml(value)}" ${value === selected ? 'selected' : ''}>${escapeHtml(label)}</option>`;
}

function renderDetail() {
  const project = state.detail;
  const schema = currentSchema();
  const issues = schema ? schemaIssues(schema) : { errors: [] };
  const disableGenerate = !schema || issues.errors.length > 0 || state.busy;
  const flowState = project.latest_generation?.status === 'done'
    ? 'launch'
    : (project.latest_generation ? 'generate' : (schema ? 'schema' : 'parse'));

  return `
    ${renderMemberFlow(flowState)}
    <section class="surface">
      <div class="detail-header">
        <div class="detail-title">
          <h2>${escapeHtml(project.name)}</h2>
          <div class="pill-row">
            <span class="status-pill status-${project.status}">${project.status}</span>
            <span class="mini-pill">${project.framework}</span>
            <span class="mini-pill">${project.database_type}</span>
            ${renderProjectTechPills(project.technology_options)}
            ${project.latest_schema ? `<span class="mini-pill">Schema v${project.latest_schema.version_number}</span>` : ''}
          </div>
        </div>
        <div class="inline-controls">
          <button class="danger-btn" type="button" data-action="delete-project">Hapus</button>
          <button class="btn" type="button" data-action="generate" ${disableGenerate ? 'disabled' : ''}>Generate App</button>
        </div>
      </div>

      <form id="promptForm" class="prompt-edit">
        <label class="field-full">
          Prompt terakhir
          <textarea id="projectPrompt">${escapeHtml(project.prompt || '')}</textarea>
        </label>
        <div class="actions-row">
          <button class="ghost-btn" type="submit" ${state.busy ? 'disabled' : ''}>Parse ulang</button>
        </div>
      </form>
    </section>

    ${schema ? renderSchemaReview(schema) : `
      <section class="surface">
        <div class="empty-state">Project masih draft. Isi prompt minimal 30 karakter lalu parse requirement.</div>
      </section>
    `}
    ${renderLaunchCenter(project)}
  `;
}

function renderLaunchCenter(project) {
  const generation = latestGeneration();
  const deployments = project.deployments || [];
  if (!generation || generation.status !== 'done') {
    return `
      <section class="surface launch-center">
        <div class="section-header">
          <div>
            <h2>Launch Center</h2>
            <p class="muted small">Generate backend + frontend dulu, lalu preview, deploy lokal XAMPP, atau siapkan handoff external.</p>
          </div>
          <span class="mini-pill">Menunggu generate</span>
        </div>
      </section>
    `;
  }

  return `
    <section class="surface launch-center">
      <div class="section-header">
        <div>
          <h2>Launch Center</h2>
          <p class="muted small">Preview website jadi, customize UI sebelum export, lalu one-click deploy sesuai target.</p>
        </div>
        <span class="status-pill status-ready">${generation.file_count || 0} files</span>
      </div>
      <div class="launch-actions">
        <button class="ghost-btn" type="button" data-action="customize-ui-current">Customize UI</button>
        ${deployButton(generation.id, 'preview', 'Deploy Preview')}
        ${deployButton(generation.id, 'xampp_local', 'Deploy XAMPP Local')}
        ${deployButton(generation.id, 'local_package', 'Local Package')}
        ${deployButton(generation.id, 'docker', 'Docker')}
        ${deployButton(generation.id, 'vercel', 'Vercel')}
        ${deployButton(generation.id, 'cloudflare_pages', 'Cloudflare')}
        ${deployButton(generation.id, 'vps', 'VPS')}
      </div>
      ${deployments.length ? `
        <div class="deployment-list">
          ${deployments.map(renderDeploymentItem).join('')}
        </div>
      ` : '<div class="empty-state">Belum ada deployment. Klik Deploy Preview untuk melihat website jadi.</div>'}
    </section>
  `;
}

function deployButton(generationId, target, label) {
  return `<button class="ghost-btn" type="button" data-action="deploy-generation" data-generation-id="${escapeHtml(generationId)}" data-target="${target}" ${state.busy ? 'disabled' : ''}>${label}</button>`;
}

function renderDeploymentItem(deployment) {
  const previewUrl = deployment.preview_url ? `${deployment.preview_url}` : '';
  return `
    <article class="deployment-item">
      <div>
        <strong>${escapeHtml(deployment.provider || deployment.target)}</strong>
        <span>${escapeHtml(deployment.status)} / ${escapeHtml(deployment.created_at || '')}</span>
      </div>
      <div class="inline-controls">
        ${previewUrl ? `<a class="btn" href="${previewUrl}" target="_blank" rel="noreferrer">Lihat Website</a>` : ''}
        <span class="mini-pill">${escapeHtml(deployment.target)}</span>
      </div>
      ${deployment.instructions?.length ? `<ul>${deployment.instructions.map((item) => `<li>${escapeHtml(item)}</li>`).join('')}</ul>` : ''}
    </article>
  `;
}

function renderProjectTechPills(options) {
  const tech = normalizeTechnologyOptions(options);
  return `
    <span class="mini-pill">${technologyLabels.frontend_preset[tech.frontend_preset]}</span>
    <span class="mini-pill">${technologyLabels.ui_preset[tech.ui_preset]}</span>
  `;
}

function renderSchemaReview(schema) {
  const issues = schemaIssues(schema);
  return `
    <section class="surface">
      <div class="section-header">
        <div>
          <h2>Schema Review</h2>
          <p class="muted small">ProjectSchema v${schema.schema_version} / ${schema.framework} / ${schema.database}</p>
        </div>
        <div class="inline-controls">
          <button class="ghost-btn" type="button" data-action="validate-schema">Cek Schema</button>
          <button class="ghost-btn" type="button" data-action="export-schema">Export JSON</button>
          <button class="ghost-btn" type="button" data-action="save-schema">Simpan Schema</button>
        </div>
      </div>

      <div class="metric-grid">
        ${metric('Roles', schema.roles.length)}
        ${metric('Entities', schema.entities.length)}
        ${metric('Relasi', schema.relationships.length)}
        ${metric('Score', issues.quality)}
      </div>

      <div class="tabbar" role="tablist">
        ${tab('roles', 'Roles')}
        ${tab('entities', 'Entities')}
        ${tab('designer', 'Database Designer')}
        ${tab('relations', 'Relasi')}
        ${tab('permissions', 'Permission')}
        ${tab('raw', 'Raw JSON')}
      </div>
      <div class="schema-body">
        ${renderActiveTab(schema)}
      </div>
    </section>
  `;
}

function renderActiveTab(schema) {
  if (state.activeTab === 'roles') {
    return `
      <ul class="role-list">
        ${schema.roles.map((role) => `
          <li>
            <div class="row-between">
              <div>
                <strong>${escapeHtml(role.name)}</strong>
                <div class="small">${escapeHtml(role.description || '')}</div>
              </div>
              <button class="link-btn" type="button" data-action="remove-role" data-role="${role.name}">hapus</button>
            </div>
          </li>
        `).join('')}
      </ul>
      <div class="editor-strip">
        <input id="newRoleName" placeholder="role_baru">
        <input id="newRoleDescription" placeholder="Deskripsi role">
        <button class="ghost-btn" type="button" data-action="add-role">Tambah role</button>
      </div>
    `;
  }

  if (state.activeTab === 'designer') {
    return renderDatabaseDesigner(schema);
  }

  if (state.activeTab === 'relations') {
    return `
      <ul class="relation-list">
        ${schema.relationships.length ? schema.relationships.map((rel, index) => `
          <li>
            <div class="row-between">
              <div>
                <strong>${escapeHtml(rel.from)} -> ${escapeHtml(rel.to)}</strong>
                <div class="small">${rel.type} / ${escapeHtml(rel.foreign_key || '-')} / ${escapeHtml(rel.on_delete || '-')}</div>
              </div>
              <button class="link-btn" type="button" data-action="remove-relation" data-index="${index}">hapus</button>
            </div>
          </li>
        `).join('') : '<li>Belum ada relasi.</li>'}
      </ul>
      <div class="relation-editor">
        <select id="relationFrom">${schema.entities.map((entity) => `<option value="${entity.name}">${entity.name}</option>`).join('')}</select>
        <select id="relationTo">${schema.entities.map((entity) => `<option value="${entity.name}">${entity.name}</option>`).join('')}</select>
        <select id="relationType">
          <option value="one-to-many">one-to-many</option>
          <option value="one-to-one">one-to-one</option>
          <option value="many-to-many">many-to-many</option>
        </select>
        <input id="relationForeignKey" placeholder="foreign_key opsional">
        <select id="relationOnDelete">
          <option value="cascade">cascade</option>
          <option value="restrict">restrict</option>
          <option value="set null">set null</option>
          <option value="no action">no action</option>
        </select>
        <button class="ghost-btn" type="button" data-action="add-relation">Tambah relasi</button>
      </div>
    `;
  }

  if (state.activeTab === 'permissions') {
    return renderPermissionMatrix(schema);
  }

  if (state.activeTab === 'raw') {
    return `
      <textarea id="rawSchema" class="raw-editor" spellcheck="false">${escapeHtml(JSON.stringify(schema, null, 2))}</textarea>
      <div class="actions-row">
        <button class="btn" type="button" data-action="save-schema">Simpan JSON</button>
      </div>
    `;
  }

  return `
    <div class="editor-strip entity-adder">
      <input id="newEntityName" placeholder="entity_baru">
      <input id="newEntityLabel" placeholder="Label entity">
      <button class="ghost-btn" type="button" data-action="add-entity">Tambah entity</button>
    </div>
    <div class="entity-grid">
      ${schema.entities.map(renderEntity).join('')}
    </div>
  `;
}

function renderDatabaseDesigner(schema) {
  const issues = schemaIssues(schema);
  return `
    <div class="designer-launch">
      <div>
        <strong>Database designer popup</strong>
        <p class="small">Buka jendela lebar untuk drag/drop tabel dan tarik relasi antar entity dengan kursor.</p>
      </div>
      <div class="pill-row">
        <span class="mini-pill">${schema.entities.length} tabel</span>
        <span class="mini-pill">${schema.relationships.length} relasi</span>
        <span class="mini-pill">${issues.quality} score</span>
      </div>
      <button class="btn" type="button" data-action="open-designer">Buka Designer</button>
    </div>
  `;
}

function renderDesignerModal() {
  if (!state.designer.open) return '';
  const schema = currentSchema();
  if (!schema) return '';
  const layout = designerLayout(schema);
  const width = Math.max(1280, ...Object.values(layout).map((pos) => pos.x + 300));
  const height = Math.max(720, ...Object.values(layout).map((pos) => pos.y + 220));

  return `
    <div class="modal-backdrop" role="dialog" aria-modal="true" aria-label="Database designer">
      <section class="designer-modal">
        <div class="designer-modal-head">
          <div>
            <strong>Database Designer</strong>
            <p class="small">Jendela lebar untuk desain database. Drag tabel, lalu tarik tombol + ke tabel tujuan untuk membuat relasi.</p>
          </div>
          <div class="inline-controls">
            <button class="ghost-btn" type="button" data-action="save-schema">Simpan design</button>
            <button class="ghost-btn" type="button" data-action="close-designer">Tutup</button>
          </div>
        </div>
        <div class="designer-toolbar">
          <div class="designer-add">
            <input id="newEntityName" placeholder="entity_baru">
            <input id="newEntityLabel" placeholder="Label">
            <button class="ghost-btn" type="button" data-action="add-entity">Tambah entity</button>
          </div>
          <div class="designer-relation-options">
            <select id="designerRelationType">
              <option value="one-to-many">one-to-many</option>
              <option value="one-to-one">one-to-one</option>
              <option value="many-to-many">many-to-many</option>
            </select>
            <input id="designerForeignKey" placeholder="foreign_key opsional">
          </div>
          <div class="pill-row">
            <span class="mini-pill">${schema.entities.length} tabel</span>
            <span class="mini-pill">${schema.relationships.length} relasi</span>
          </div>
        </div>
        <div class="designer-canvas" style="--canvas-width:${width}px; --canvas-height:${height}px;">
          <svg class="designer-lines" width="${width}" height="${height}" viewBox="0 0 ${width} ${height}" aria-hidden="true">
            <defs>
              <marker id="arrow-head" markerWidth="10" markerHeight="10" refX="8" refY="3" orient="auto" markerUnits="strokeWidth">
                <path d="M0,0 L0,6 L9,3 z"></path>
              </marker>
            </defs>
            ${schema.relationships.map((rel, index) => designerLine(rel, layout, index)).join('')}
          </svg>
          ${schema.entities.map((entity) => renderDesignerNode(entity, layout[entity.name])).join('')}
        </div>
      </section>
    </div>
  `;
}

function renderUiBuilder() {
  const categories = ['all', ...Array.from(new Set(uiComponents.map((item) => item.category)))];
  const visible = state.uiCategory === 'all' ? uiComponents : uiComponents.filter((item) => item.category === state.uiCategory);

  return `
    <section class="surface ui-builder">
      <div class="section-header">
        <div>
          <h2>UI Builder</h2>
          <p class="muted small">Susun blueprint website dari ${uiComponents.length}+ komponen awal. Ini memberi kebebasan desain sebelum generator frontend penuh dibuat.</p>
        </div>
        <span class="status-pill status-ready">${state.uiSelection.length} selected</span>
      </div>
      <div class="actions-row">
        <button class="btn" type="button" data-action="save-ui-blueprint">Simpan UI Blueprint</button>
      </div>
      <div class="ui-builder-layout">
        <aside class="ui-builder-side">
          <strong>Kategori</strong>
          <div class="ui-category-list">
            ${categories.map((category) => `<button class="${state.uiCategory === category ? 'active' : ''}" type="button" data-ui-category="${category}">${categoryLabel(category)}</button>`).join('')}
          </div>
        </aside>
        <div class="ui-component-library">
          ${visible.map((component) => `
            <button class="ui-component-card" type="button" data-ui-component="${component.id}">
              <span>${escapeHtml(component.category)}</span>
              <strong>${escapeHtml(component.name)}</strong>
              <p>${escapeHtml(component.description)}</p>
            </button>
          `).join('')}
        </div>
        <aside class="ui-blueprint">
          <div class="row-between">
            <strong>Blueprint halaman</strong>
            <span class="mini-pill">${state.uiSelection.length}</span>
          </div>
          ${state.uiSelection.length ? `
            <ol class="ui-selection-list">
              ${state.uiSelection.map((component, index) => `
                <li>
                  <div>
                    <strong>${escapeHtml(component.name)}</strong>
                    <span>${escapeHtml(component.category)}</span>
                  </div>
                  <div class="inline-controls">
                    <button class="link-btn" type="button" data-action="move-ui-component" data-index="${index}" data-direction="up">naik</button>
                    <button class="link-btn" type="button" data-action="move-ui-component" data-index="${index}" data-direction="down">turun</button>
                    <button class="link-btn" type="button" data-action="remove-ui-component" data-index="${index}">hapus</button>
                  </div>
                </li>
              `).join('')}
            </ol>
            <div class="ui-preview-strip">
              ${state.uiSelection.slice(0, 8).map((component) => `<span>${escapeHtml(component.name)}</span>`).join('')}
            </div>
          ` : '<div class="empty-state">Pilih komponen dari library untuk mulai menyusun halaman.</div>'}
        </aside>
      </div>
    </section>
  `;
}

function designerLayout(schema) {
  const positions = state.designer.positions;

  schema.entities.forEach((entity, index) => {
    if (positions[entity.name]) return;
    positions[entity.name] = {
      x: 24 + (index % 3) * 300,
      y: 24 + Math.floor(index / 3) * 190
    };
  });

  Object.keys(positions).forEach((name) => {
    if (!schema.entities.some((entity) => entity.name === name)) {
      delete positions[name];
    }
  });

  return positions;
}

function designerLine(rel, layout, index) {
  const from = layout[rel.from];
  const to = layout[rel.to];
  if (!from || !to) return '';

  const fromX = from.x + 246;
  const fromY = from.y + 70;
  const toX = to.x;
  const toY = to.y + 70;
  const curve = Math.max(40, Math.abs(toX - fromX) / 2);
  const path = `M ${fromX} ${fromY} C ${fromX + curve} ${fromY}, ${toX - curve} ${toY}, ${toX} ${toY}`;

  const labelX = Math.round((fromX + toX) / 2);
  const labelY = Math.round((fromY + toY) / 2) - 8;

  return `
    <path data-line="${index}" d="${path}" marker-end="url(#arrow-head)"></path>
    <text x="${labelX}" y="${labelY}" class="relation-label">${escapeHtml(rel.type || 'relasi')}</text>
  `;
}

function renderDesignerNode(entity, position) {
  const fields = entity.fields.slice(0, 5);
  return `
    <article class="db-node" data-db-node="${escapeHtml(entity.name)}" style="left:${position.x}px; top:${position.y}px;">
      <div class="db-node-head">
        <div>
          <strong>${escapeHtml(entity.name)}</strong>
          <span>${entity.fields.length} field</span>
        </div>
        <button class="relation-handle" type="button" data-rel-handle="${escapeHtml(entity.name)}" title="Tarik untuk membuat relasi">+</button>
      </div>
      <ul>
        ${fields.map((field) => `<li><span>${escapeHtml(field.name)}</span><em>${escapeHtml(field.type)}</em></li>`).join('')}
        ${entity.fields.length > fields.length ? `<li><span>+${entity.fields.length - fields.length} field lain</span><em></em></li>` : ''}
      </ul>
      <div class="db-node-field-adder">
        <input data-field-name="${escapeHtml(entity.name)}" placeholder="field_baru">
        <select data-field-type="${escapeHtml(entity.name)}">
          ${['string', 'text', 'integer', 'decimal', 'boolean', 'date', 'datetime', 'foreignId', 'json'].map((type) => `<option value="${type}">${type}</option>`).join('')}
        </select>
        <button class="link-btn" type="button" data-action="add-field" data-entity="${escapeHtml(entity.name)}">Tambah</button>
      </div>
    </article>
  `;
}

function renderEntity(entity) {
  return `
    <article class="entity-card">
      <div class="row-between">
        <h3>${escapeHtml(entity.name)}</h3>
        <div class="inline-controls">
          <span class="mini-pill">${entity.fields.length} field</span>
          <button class="link-btn" type="button" data-action="remove-entity" data-entity="${entity.name}">hapus entity</button>
        </div>
      </div>
      <table class="field-table">
        <thead>
          <tr><th>Field</th><th>Type</th><th>Req</th><th></th></tr>
        </thead>
        <tbody>
          ${entity.fields.map((field) => `
            <tr>
              <td><strong>${escapeHtml(field.name)}</strong></td>
              <td>${escapeHtml(field.type)}</td>
              <td>${field.required ? 'Ya' : '-'}</td>
              <td><button class="link-btn" type="button" data-action="remove-field" data-entity="${entity.name}" data-field="${field.name}">hapus</button></td>
            </tr>
          `).join('')}
        </tbody>
      </table>
      <div class="field-adder">
        <input data-field-name="${entity.name}" placeholder="field_baru">
        <select data-field-type="${entity.name}">
          ${['string', 'text', 'integer', 'decimal', 'boolean', 'date', 'datetime', 'enum', 'foreignId', 'json'].map((type) => `<option value="${type}">${type}</option>`).join('')}
        </select>
        <label class="mini-pill"><input data-field-required="${entity.name}" type="checkbox"> wajib</label>
      </div>
      <div class="actions-row">
        <button class="ghost-btn" type="button" data-action="add-field" data-entity="${entity.name}">Tambah field</button>
      </div>
    </article>
  `;
}

function renderPermissionMatrix(schema) {
  return `
    <div class="table-wrap">
      <table class="matrix-table">
        <thead>
          <tr>
            <th>Role \\ Entity</th>
            ${schema.entities.map((entity) => `<th>${escapeHtml(entity.name)}</th>`).join('')}
          </tr>
        </thead>
        <tbody>
          ${schema.roles.map((role) => `
            <tr>
              <th>${escapeHtml(role.name)}</th>
              ${schema.entities.map((entity) => renderPermissionCell(schema, role.name, entity.name)).join('')}
            </tr>
          `).join('')}
        </tbody>
      </table>
    </div>
    <div class="actions-row">
      <button class="btn" type="button" data-action="save-schema">Simpan permission</button>
    </div>
  `;
}

function renderPermissionCell(schema, role, entity) {
  const permission = schema.permissions.find((item) => item.role === role && item.entity === entity);
  const allowed = new Set(permission?.actions || []);
  return `
    <td>
      <div class="checkset" title="${role} / ${entity}">
        ${actions.map((action) => `
          <label title="${action}">
            <input type="checkbox" data-role="${role}" data-entity="${entity}" data-permission="${action}" ${allowed.has(action) ? 'checked' : ''}>
          </label>
        `).join('')}
      </div>
    </td>
  `;
}

function renderAdminDashboard() {
  const payload = state.adminMembers || { totals: {}, items: [] };
  const totals = payload.totals || {};

  return `
    <section class="surface admin-console">
      <div class="section-header">
        <div>
          <h2>Admin Console</h2>
          <p class="muted small">Area khusus admin untuk manajemen member, membership, trial, pembayaran, dan operasi beta.</p>
        </div>
        <span class="status-pill status-ready">Management</span>
      </div>
      <div class="tabbar admin-tabs" role="tablist">
        ${adminTab('overview', 'Overview')}
        ${adminTab('members', 'Member')}
        ${adminTab('membership', 'Membership')}
        ${adminTab('trials', 'Trial')}
        ${adminTab('payments', 'Pembayaran')}
      </div>
      ${renderAdminActiveTab(payload, totals)}
    </section>
  `;
}

function renderBillingDashboard() {
  const billing = state.billing || { plans: [], invoices: [], payments: [], user: state.user || {} };
  const openInvoices = (billing.invoices || []).filter((invoice) => invoice.status === 'open');
  const pendingPayments = (billing.payments || []).filter((payment) => payment.status === 'pending');

  return `
    <section class="surface billing-page">
      <div class="section-header">
        <div>
          <h2>Billing & Membership</h2>
          <p class="muted small">Kelola plan, invoice, dan pembayaran lokal DevMatrix Pay sebelum deploy/export.</p>
        </div>
        <span class="status-pill status-${escapeHtml(billing.user?.billing_status || 'trialing')}">${escapeHtml(billing.user?.billing_status || 'trialing')}</span>
      </div>
      <div class="metric-grid">
        ${metric('Plan', billing.user?.plan || 'free')}
        ${metric('Invoice open', openInvoices.length)}
        ${metric('Pending pay', pendingPayments.length)}
        ${metric('Gateway', 'Local')}
      </div>
      <div class="pricing-grid billing-plans">
        ${(billing.plans || []).map((plan) => `
          <article class="pricing-card">
            <span class="mini-pill">${escapeHtml(plan.status || 'active')}</span>
            <strong>${escapeHtml(plan.name)}</strong>
            <h3>${Number(plan.resolved_monthly_price || 0) === 0 ? 'Rp 0' : `Rp ${Number(plan.resolved_monthly_price || 0).toLocaleString('id-ID')}`}</h3>
            <p>${plan.project_limit} project, ${plan.parse_limit} parse, ${plan.generation_limit} generate per bulan.</p>
            ${plan.id !== 'free' ? `<button class="ghost-btn" type="button" data-action="checkout-plan" data-plan-id="${escapeHtml(plan.id)}">Checkout DevMatrix Pay</button>` : '<span class="mini-pill">Plan default</span>'}
          </article>
        `).join('')}
      </div>
      <div class="billing-grid">
        <section>
          <h3>Invoice</h3>
          ${billing.invoices?.length ? billing.invoices.map(renderInvoiceItem).join('') : '<div class="empty-state">Belum ada invoice.</div>'}
        </section>
        <section>
          <h3>Pembayaran</h3>
          ${billing.payments?.length ? billing.payments.map(renderPaymentItem).join('') : '<div class="empty-state">Belum ada pembayaran.</div>'}
        </section>
      </div>
    </section>
  `;
}

function renderInvoiceItem(invoice) {
  return `
    <article class="billing-row">
      <div>
        <strong>${escapeHtml(invoice.invoice_no || invoice.id)}</strong>
        <span>${escapeHtml(invoice.status || '-')} / due ${escapeHtml(invoice.due_at || '-')}</span>
      </div>
      <span class="mini-pill">Rp ${Number(invoice.amount || 0).toLocaleString('id-ID')}</span>
    </article>
  `;
}

function renderPaymentItem(payment) {
  return `
    <article class="billing-row">
      <div>
        <strong>${escapeHtml(payment.provider || 'DevMatrix Pay')}</strong>
        <span>${escapeHtml(payment.status || '-')} / ${escapeHtml(payment.checkout_code || '-')}</span>
      </div>
      <div class="inline-controls">
        <span class="mini-pill">Rp ${Number(payment.amount || 0).toLocaleString('id-ID')}</span>
        ${payment.status === 'pending' ? `<button class="btn" type="button" data-action="pay-payment" data-payment-id="${escapeHtml(payment.id)}">Bayar Lokal</button>` : ''}
      </div>
    </article>
  `;
}

function adminTab(name, label) {
  return `<button class="tab ${state.adminTab === name ? 'active' : ''}" type="button" data-admin-tab="${name}">${label}</button>`;
}

function renderAdminActiveTab(payload, totals) {
  if (state.adminTab === 'members') {
    return `
      <div class="metric-grid admin-metrics">
        ${metric('Members', totals.members || 0)}
        ${metric('Active', totals.active_members || 0)}
        ${metric('Paused', totals.paused_members || 0)}
        ${metric('Projects', totals.projects || 0)}
      </div>
      <div class="admin-table">
        ${payload.items?.length ? payload.items.map(renderAdminMember).join('') : '<div class="empty-state">Belum ada member selain akun demo.</div>'}
      </div>
    `;
  }

  if (state.adminTab === 'membership') {
    return `
      <div class="admin-plan-grid">
        ${(payload.plans || []).map((plan) => `
          <article class="admin-plan-card">
            <span class="mini-pill">${escapeHtml(plan.status || 'draft')}</span>
            <strong>${escapeHtml(plan.name)}</strong>
            <h3>${plan.monthly_price === null ? 'Harga riset' : `Rp ${Number(plan.monthly_price).toLocaleString('id-ID')}`}</h3>
            <p>${plan.project_limit} project, ${plan.parse_limit} parse, ${plan.generation_limit} generate per bulan.</p>
            <div class="plan-editor">
              <input data-plan-price="${escapeHtml(plan.id)}" type="number" min="0" placeholder="Harga bulanan" value="${plan.monthly_price ?? ''}">
              <input data-plan-projects="${escapeHtml(plan.id)}" type="number" min="0" value="${plan.project_limit || 0}" title="Project limit">
              <input data-plan-parses="${escapeHtml(plan.id)}" type="number" min="0" value="${plan.parse_limit || 0}" title="Parse limit">
              <input data-plan-generations="${escapeHtml(plan.id)}" type="number" min="0" value="${plan.generation_limit || 0}" title="Generate limit">
              <select data-plan-status="${escapeHtml(plan.id)}">
                ${['active', 'research', 'roadmap', 'paused'].map((status) => option(status, status, plan.status || 'research')).join('')}
              </select>
              <button class="ghost-btn" type="button" data-action="save-plan" data-plan-id="${escapeHtml(plan.id)}">Simpan plan</button>
            </div>
          </article>
        `).join('')}
      </div>
      <div class="admin-note">Harga Pro dan Team tetap ditahan sampai data trial dan feedback tester cukup kuat.</div>
    `;
  }

  if (state.adminTab === 'trials') {
    return `
      <div class="metric-grid admin-metrics">
        ${metric('Trial aktif', totals.trialing || 0)}
        ${metric('Paid', totals.paid || 0)}
        ${metric('Pending pay', totals.pending_payment || 0)}
        ${metric('Default hari', payload.trial_policy?.default_days || 14)}
      </div>
      <div class="admin-table">
        ${(payload.items || []).map((item) => {
          const user = item.user || {};
          return `
            <article class="admin-member compact">
              <div>
                <strong>${escapeHtml(user.name || 'Member')}</strong>
                <span>Trial selesai: ${escapeHtml(user.trial_ends_at || '-')}</span>
              </div>
              <div class="pill-row">
                <span class="mini-pill">${escapeHtml(user.membership_status || 'trial')}</span>
                <span class="mini-pill">${escapeHtml(user.billing_status || 'trialing')}</span>
              </div>
            </article>
          `;
        }).join('')}
      </div>
    `;
  }

  if (state.adminTab === 'payments') {
    return `
      <div class="metric-grid admin-metrics">
        ${metric('Revenue', `Rp ${Number(totals.revenue_paid || 0).toLocaleString('id-ID')}`)}
        ${metric('Open invoice', `Rp ${Number(totals.open_invoice_amount || 0).toLocaleString('id-ID')}`)}
        ${metric('Payments', payload.payments?.length || 0)}
        ${metric('Pending', totals.pending_payment || 0)}
      </div>
      ${(payload.invoices || []).length ? `
        <h3>Invoice</h3>
        <div class="admin-table">
          ${payload.invoices.map((invoice) => `
            <article class="admin-member compact">
              <div><strong>${escapeHtml(invoice.invoice_no || invoice.id)}</strong><span>${escapeHtml(invoice.member_email || '-')} / ${escapeHtml(invoice.status || '-')} / ${escapeHtml(invoice.plan_id || '-')}</span></div>
              <span class="mini-pill">Rp ${Number(invoice.amount || 0).toLocaleString('id-ID')}</span>
            </article>
          `).join('')}
        </div>
      ` : '<div class="empty-state">Belum ada invoice.</div>'}
      ${(payload.payments || []).length ? `
        <h3 style="margin-top:14px;">Pembayaran</h3>
        <div class="admin-table">
          ${payload.payments.map((payment) => `
            <article class="admin-member compact">
              <div><strong>${escapeHtml(payment.checkout_code || payment.id)}</strong><span>${escapeHtml(payment.member_email || '-')} / ${escapeHtml(payment.status || '-')} / ${escapeHtml(payment.provider || '-')}</span></div>
              <div class="payment-admin-actions">
                <span class="mini-pill">Rp ${Number(payment.amount || 0).toLocaleString('id-ID')}</span>
                ${adminPaymentActions(payment)}
              </div>
            </article>
          `).join('')}
        </div>
      ` : ''}
    `;
  }

  return `
    <div class="metric-grid admin-metrics">
      ${metric('Members', totals.members || 0)}
      ${metric('Trialing', totals.trialing || 0)}
      ${metric('Revenue', `Rp ${Number(totals.revenue_paid || 0).toLocaleString('id-ID')}`)}
      ${metric('Open invoice', `Rp ${Number(totals.open_invoice_amount || 0).toLocaleString('id-ID')}`)}
    </div>
    <div class="admin-overview-grid">
      ${adminOpsCard('Member management', 'Kelola akun, status aktif/pause, plan, dan pemakaian tester.')}
      ${adminOpsCard('Membership control', 'Pantau plan Free, Pro, Team, kuota, dan kandidat pricing.')}
      ${adminOpsCard('Trial operations', 'Perpanjang trial, cek expiry, dan lihat potensi konversi.')}
      ${adminOpsCard('Payment readiness', 'Siapkan status billing, pending payment, invoice, dan integrasi gateway berikutnya.')}
    </div>
  `;
}

function adminPaymentActions(payment) {
  const id = escapeHtml(payment.id || '');
  const status = payment.status || 'pending';
  const buttons = [];
  if (['pending', 'manual_review', 'failed'].includes(status)) {
    buttons.push(`<button class="ghost-btn compact-btn" type="button" data-action="admin-set-payment-status" data-payment-id="${id}" data-status="paid">Konfirmasi paid</button>`);
  }
  if (status === 'pending') {
    buttons.push(`<button class="ghost-btn compact-btn" type="button" data-action="admin-set-payment-status" data-payment-id="${id}" data-status="manual_review">Review</button>`);
  }
  if (['pending', 'manual_review'].includes(status)) {
    buttons.push(`<button class="ghost-btn compact-btn" type="button" data-action="admin-set-payment-status" data-payment-id="${id}" data-status="failed">Gagal</button>`);
  }
  if (status === 'paid') {
    buttons.push(`<button class="ghost-btn compact-btn" type="button" data-action="admin-set-payment-status" data-payment-id="${id}" data-status="refunded">Refund</button>`);
  }

  return buttons.join('');
}

function adminOpsCard(title, body) {
  return `
    <article class="admin-ops-card">
      <strong>${title}</strong>
      <p>${body}</p>
    </article>
  `;
}

function renderAdminMember(item) {
  const user = item.user || {};
  const stats = item.stats || {};
  const billing = item.billing || {};
  return `
    <article class="admin-member">
      <div class="admin-member-main">
        <div>
          <strong>${escapeHtml(user.name || 'Member')}</strong>
          <span>${escapeHtml(user.email || '-')}</span>
        </div>
        <div class="pill-row">
          <span class="mini-pill">${escapeHtml(user.plan || 'free')}</span>
          <span class="status-pill status-${escapeHtml(user.status || 'active')}">${escapeHtml(user.status || 'active')}</span>
          <span class="mini-pill">${escapeHtml(user.membership_status || 'trial')}</span>
          <span class="mini-pill">${escapeHtml(user.billing_status || 'trialing')}</span>
          ${user.is_admin ? '<span class="mini-pill">admin</span>' : ''}
        </div>
      </div>
      <div class="mini-metrics">
        <span><strong>${stats.projects || 0}</strong> project</span>
        <span><strong>${stats.schemas || 0}</strong> schema</span>
        <span><strong>${stats.generations || 0}</strong> generate</span>
        <span><strong>${stats.downloads || 0}</strong> download</span>
      </div>
      <div class="member-controls">
        <label class="field">
          Plan
          <select data-member-plan="${escapeHtml(user.id)}">
            ${['free', 'pro', 'team'].map((plan) => option(plan, plan, user.plan || 'free')).join('')}
          </select>
        </label>
        <label class="field">
          Status
          <select data-member-status="${escapeHtml(user.id)}">
            ${['active', 'paused'].map((status) => option(status, status, user.status || 'active')).join('')}
          </select>
        </label>
        <label class="field">
          Membership
          <select data-member-membership="${escapeHtml(user.id)}">
            ${['trial', 'active', 'past_due', 'cancelled'].map((status) => option(status, status, user.membership_status || 'trial')).join('')}
          </select>
        </label>
        <label class="field">
          Billing
          <select data-member-billing="${escapeHtml(user.id)}">
            ${['trialing', 'paid', 'pending', 'failed', 'manual_review'].map((status) => option(status, status, user.billing_status || 'trialing')).join('')}
          </select>
        </label>
        <label class="field">
          Extend trial
          <input data-member-trial="${escapeHtml(user.id)}" type="number" min="0" max="90" placeholder="hari">
        </label>
        <button class="ghost-btn" type="button" data-action="save-member" data-member-id="${escapeHtml(user.id)}" ${state.busy ? 'disabled' : ''}>Simpan</button>
      </div>
      <p class="small">Trial selesai: ${escapeHtml(billing.trial_ends_at || user.trial_ends_at || '-')}</p>
    </article>
  `;
}

function renderRightPanel() {
  const schema = currentSchema();
  return `
    <aside class="right-panel">
      ${renderBetaStats()}
      ${renderSummary(schema)}
      ${renderGeneration()}
      ${renderFeedback()}
    </aside>
  `;
}

function renderBetaStats() {
  const stats = state.stats;
  if (!stats) {
    return `
      <section class="right-section beta-status-card">
        <div class="beta-status-head">
          <h3>Beta status</h3>
          <span class="status-pill status-draft">0%</span>
        </div>
        <p class="small beta-status-copy">Belum ada aktivitas.</p>
        <div class="beta-meter" aria-hidden="true"><span style="width: 0%;"></span></div>
      </section>
    `;
  }

  return `
    <section class="right-section beta-status-card">
      <div class="beta-status-head">
        <h3>Beta status</h3>
        <span class="status-pill status-ready">${stats.beta_readiness.score}%</span>
      </div>
      <p class="small beta-status-copy">${escapeHtml(stats.beta_readiness.message)}</p>
      <div class="beta-meter" aria-hidden="true"><span style="width: ${Math.max(0, Math.min(100, Number(stats.beta_readiness.score) || 0))}%;"></span></div>
      <div class="mini-metrics">
        <span><strong>${stats.counts.projects}</strong> project</span>
        <span><strong>${stats.counts.schemas}</strong> schema</span>
        <span><strong>${stats.counts.generation_done}</strong> done</span>
        <span><strong>${stats.generation_success_rate ?? '-'}</strong>% success</span>
      </div>
      ${stats.recent_events.length ? `
        <h3 style="margin-top:14px;">Recent events</h3>
        <ul class="event-list">
          ${stats.recent_events.map((event) => `<li><strong>${escapeHtml(event.event_name)}</strong><span>${escapeHtml(event.created_at || '')}</span></li>`).join('')}
        </ul>
      ` : ''}
    </section>
  `;
}

function renderSummary(schema) {
  const issues = schema ? schemaIssues(schema) : { errors: [], warnings: [], quality: 0 };
  return `
    <section class="right-section">
      <h3>Summary</h3>
      ${schema ? `
        <div class="pill-row">
          <span class="mini-pill"><strong>${schema.roles.length}</strong> roles</span>
          <span class="mini-pill"><strong>${schema.entities.length}</strong> entities</span>
          <span class="mini-pill"><strong>${schema.relationships.length}</strong> relasi</span>
          <span class="mini-pill"><strong>${issues.quality}</strong> score</span>
        </div>
        <h3 style="margin-top:14px;">Issues</h3>
        ${issues.errors.length ? `<ul class="warning-list danger-list">${issues.errors.map((error) => `<li>${escapeHtml(error)}</li>`).join('')}</ul>` : ''}
        ${issues.warnings.length ? `<ul class="warning-list">${issues.warnings.map((warning) => `<li>${escapeHtml(warning)}</li>`).join('')}</ul>` : ''}
        ${!issues.errors.length && !issues.warnings.length ? '<p class="small">Schema siap digenerate.</p>' : ''}
      ` : '<p class="small">Belum ada schema untuk project ini.</p>'}
    </section>
  `;
}

function renderGeneration() {
  const generation = latestGeneration();
  if (!generation) {
    return `
      <section class="right-section">
        <h3>Generation</h3>
        <p class="small">Belum ada riwayat generate.</p>
      </section>
    `;
  }

  const downloadUrl = `${API}/generations/${generation.id}/download?token=${encodeURIComponent(state.token)}`;

  return `
    <section class="right-section">
      <h3>Generation</h3>
      <div class="generation-card">
        <div class="row-between">
          <span class="status-pill status-${generation.status}">${generation.status}</span>
          <span class="small">${generation.duration_ms || 0} ms</span>
        </div>
        <div class="progress"><span style="width:${Number(generation.progress || 0)}%"></span></div>
        <div class="small">${escapeHtml(generation.current_step || '-')}</div>
        ${generation.status === 'done' ? `
          <a class="btn" href="${downloadUrl}">Download ZIP</a>
          <span class="small">${generation.file_count || 0} files generated</span>
        ` : ''}
        ${generation.error_message ? `<div class="notice error">${escapeHtml(generation.error_message)}</div>` : ''}
      </div>
      ${generation.tree ? `
        <h3 style="margin-top:14px;">File tree</h3>
        ${renderFileTree(generation.tree)}
      ` : ''}
      ${generation.previews ? renderPreviews(generation.previews) : ''}
    </section>
  `;
}

function renderPreviews(previews) {
  const firstKey = Object.keys(previews)[0];
  if (!firstKey) return '';

  return `
    <h3 style="margin-top:14px;">Preview</h3>
    ${Object.entries(previews).map(([file, content]) => `
      <details ${file === firstKey ? 'open' : ''}>
        <summary class="small"><strong>${escapeHtml(file)}</strong></summary>
        <pre class="preview-box">${escapeHtml(content)}</pre>
      </details>
    `).join('')}
  `;
}

function renderFeedback() {
  return `
    <section class="right-section feedback">
      <h3>Feedback</h3>
      <form id="feedbackForm">
        <label class="field">
          Rating
          <select name="rating">
            <option value="5">5 - sangat membantu</option>
            <option value="4">4 - membantu</option>
            <option value="3">3 - cukup</option>
            <option value="2">2 - kurang</option>
            <option value="1">1 - gagal</option>
          </select>
        </label>
        <label class="field" style="margin-top:10px;">
          Catatan
          <textarea name="message" placeholder="Bagian mana yang perlu diperbaiki?"></textarea>
        </label>
        <div class="actions-row">
          <button class="ghost-btn" type="submit">Kirim</button>
        </div>
      </form>
    </section>
  `;
}

function renderFileTree(nodes) {
  return `<ul class="file-tree">${nodes.map((node) => `
    <li>
      ${node.type === 'directory' ? `<strong>${escapeHtml(node.name)}/</strong>${renderFileTree(node.children || [])}` : escapeHtml(node.name)}
    </li>
  `).join('')}</ul>`;
}

function renderNotice() {
  if (!state.notice) return '';
  return `<div class="notice ${state.notice.type === 'error' ? 'error' : ''}">${escapeHtml(state.notice.text)}</div>`;
}

function renderLoadingOverlay() {
  if (!state.busy) return '';
  return `
    <div class="loading-overlay" role="status" aria-live="polite">
      <div class="loading-card">
        <div class="loading-spinner" aria-hidden="true"></div>
        <div>
          <strong>Memproses request</strong>
          <span>DevMatrix sedang menyiapkan data dan menjaga layout tetap stabil.</span>
        </div>
        <div class="loading-lines" aria-hidden="true">
          <span></span>
          <span></span>
          <span></span>
        </div>
      </div>
    </div>
  `;
}

function usagePill(label, used, limit) {
  return `<span class="usage-pill">${label} <strong>${used}/${limit}</strong></span>`;
}

function themeToggleButton() {
  const isDark = state.theme === 'dark';
  return `
    <button class="theme-toggle" type="button" data-action="toggle-theme" title="${isDark ? 'Ganti ke light mode' : 'Ganti ke dark mode'}" aria-label="${isDark ? 'Ganti ke light mode' : 'Ganti ke dark mode'}">
      <span class="theme-toggle-icon">${isDark ? '☾' : '☀'}</span>
      <span>${isDark ? 'Dark' : 'Light'}</span>
    </button>
  `;
}

function metric(label, value) {
  return `<div class="metric"><strong>${value}</strong><span class="small">${label}</span></div>`;
}

function tab(name, label) {
  return `<button class="tab ${state.activeTab === name ? 'active' : ''}" type="button" data-tab="${name}">${label}</button>`;
}

function latestGeneration() {
  return state.detail?.generations?.[0] || null;
}

function currentSchema() {
  const latest = state.detail?.schemas?.[0] || null;
  if (!latest) return null;

  if (state.schemaId !== latest.id) {
    state.schemaId = latest.id;
    state.schemaDraft = clone(latest.schema_json);
  }

  return state.schemaDraft;
}

function resetSchemaDraft() {
  const latest = state.detail?.schemas?.[0] || null;
  state.schemaId = latest?.id || '';
  state.schemaDraft = latest ? clone(latest.schema_json) : null;
}

function schemaIssues(schema) {
  const errors = [];
  const warnings = [];
  const entities = new Set(schema.entities.map((entity) => entity.name));
  const roles = new Set(schema.roles.map((role) => role.name));
  const permissionKeys = new Set();

  if (!schema.roles.length) errors.push('Minimal harus ada satu role.');
  if (!schema.entities.length) errors.push('Minimal harus ada satu entity.');

  schema.entities.forEach((entity) => {
    if (!entity.fields.length) warnings.push(`Entity ${entity.name} belum punya field custom.`);
    const fieldNames = new Set();
    entity.fields.forEach((field) => {
      if (!/^[a-z][a-z0-9_]*$/.test(field.name)) errors.push(`Field ${entity.name}.${field.name} belum snake_case valid.`);
      if (fieldNames.has(field.name)) errors.push(`Field duplikat pada ${entity.name}: ${field.name}.`);
      fieldNames.add(field.name);
    });
  });

  schema.relationships.forEach((rel) => {
    if (!entities.has(rel.from) || !entities.has(rel.to)) errors.push(`Relasi ${rel.name || rel.from} belum valid.`);
    if (rel.type !== 'many-to-many' && !rel.foreign_key) errors.push(`Relasi ${rel.from} -> ${rel.to} belum punya foreign_key.`);
  });

  schema.permissions.forEach((permission) => {
    const key = `${permission.role}/${permission.entity}`;
    if (permissionKeys.has(key)) warnings.push(`Permission duplikat ${key}.`);
    permissionKeys.add(key);
    if (!roles.has(permission.role) || !entities.has(permission.entity)) errors.push(`Permission ${key} belum valid.`);
    if (!permission.actions.length) warnings.push(`Permission ${permission.role}/${permission.entity} kosong.`);
  });

  schema.roles.forEach((role) => {
    schema.entities.forEach((entity) => {
      if (!permissionKeys.has(`${role.name}/${entity.name}`)) warnings.push(`Permission ${role.name}/${entity.name} belum diatur.`);
    });
  });

  const permissionCoverage = schema.roles.length && schema.entities.length
    ? Math.round((permissionKeys.size / (schema.roles.length * schema.entities.length)) * 100)
    : 0;
  const quality = Math.max(0, Math.min(100, 80 + Math.min(20, Math.round(permissionCoverage / 5)) - errors.length * 15 - warnings.length * 4));

  return { errors, warnings, quality };
}

function setBusy(value, shouldRender = true) {
  state.busy = value;
  if (shouldRender) render();
}

function toNotice(error, fallbackError = false) {
  return {
    type: fallbackError ? 'error' : 'ok',
    text: `${error.code ? `${error.code}: ` : ''}${error.message || 'Terjadi kesalahan.'}`
  };
}

function readTechnologyOptions(form) {
  return normalizeTechnologyOptions({
    backend_framework: form.backend_framework?.value,
    frontend_preset: form.frontend_preset?.value,
    ui_preset: form.ui_preset?.value,
    auth_preset: form.auth_preset?.value,
    docs_preset: form.docs_preset?.value,
    api_style: form.api_style?.value,
    data_layer: form.data_layer?.value,
    deployment_preset: form.deployment_preset?.value,
    ai_preset: form.ai_preset?.value,
    include_admin_starter: Boolean(form.include_admin_starter?.checked),
    include_api_tests: Boolean(form.include_api_tests?.checked),
    include_ui_builder: Boolean(form.include_ui_builder?.checked),
    include_observability: Boolean(form.include_observability?.checked),
    include_queue: Boolean(form.include_queue?.checked),
    include_multi_tenant: Boolean(form.include_multi_tenant?.checked)
  });
}

function normalizeTechnologyOptions(options = {}) {
  const merged = { ...technologyDefaults, ...(options || {}) };
  return {
    backend_framework: technologyLabels.backend_framework[merged.backend_framework] ? merged.backend_framework : technologyDefaults.backend_framework,
    frontend_preset: technologyLabels.frontend_preset[merged.frontend_preset] ? merged.frontend_preset : technologyDefaults.frontend_preset,
    ui_preset: technologyLabels.ui_preset[merged.ui_preset] ? merged.ui_preset : technologyDefaults.ui_preset,
    auth_preset: technologyLabels.auth_preset[merged.auth_preset] ? merged.auth_preset : technologyDefaults.auth_preset,
    docs_preset: technologyLabels.docs_preset[merged.docs_preset] ? merged.docs_preset : technologyDefaults.docs_preset,
    api_style: technologyLabels.api_style[merged.api_style] ? merged.api_style : technologyDefaults.api_style,
    data_layer: technologyLabels.data_layer[merged.data_layer] ? merged.data_layer : technologyDefaults.data_layer,
    deployment_preset: technologyLabels.deployment_preset[merged.deployment_preset] ? merged.deployment_preset : technologyDefaults.deployment_preset,
    ai_preset: technologyLabels.ai_preset[merged.ai_preset] ? merged.ai_preset : technologyDefaults.ai_preset,
    include_admin_starter: merged.include_admin_starter !== false,
    include_api_tests: merged.include_api_tests !== false,
    include_ui_builder: merged.include_ui_builder !== false,
    include_observability: merged.include_observability !== false,
    include_queue: merged.include_queue === true,
    include_multi_tenant: merged.include_multi_tenant === true
  };
}

function splitComma(value) {
  return String(value || '')
    .split(',')
    .map((item) => item.trim())
    .filter(Boolean);
}

function updateDesignerLines() {
  const schema = currentSchema();
  const svg = document.querySelector('.designer-lines');
  if (!schema || !svg) return;

  const layout = designerLayout(schema);
  schema.relationships.forEach((rel, index) => {
    const line = svg.querySelector(`[data-line="${index}"]`);
    const from = layout[rel.from];
    const to = layout[rel.to];
    if (!line || !from || !to) return;

    const fromX = from.x + 246;
    const fromY = from.y + 70;
    const toX = to.x;
    const toY = to.y + 70;
    const curve = Math.max(40, Math.abs(toX - fromX) / 2);
    line.setAttribute('d', `M ${fromX} ${fromY} C ${fromX + curve} ${fromY}, ${toX - curve} ${toY}, ${toX} ${toY}`);
  });
}

function clamp(value, min, max) {
  return Math.min(Math.max(value, min), max);
}

function cssEscape(value) {
  if (window.CSS?.escape) {
    return CSS.escape(String(value));
  }
  return String(value).replace(/["\\]/g, '\\$&');
}

function buildUiComponents() {
  const groups = {
    header: ['SaaS navbar', 'App topbar', 'Marketplace header', 'Auth header', 'Docs header', 'Minimal header', 'Mega menu', 'Search header', 'Workspace header', 'Mobile header'],
    hero: ['Split hero', 'Centered hero', 'Product hero', 'Dashboard hero', 'Video hero', 'Gradient-free hero', 'Launch hero', 'Marketplace hero', 'AI product hero', 'Agency hero'],
    feature: ['Feature grid', 'Icon feature row', 'Comparison feature', 'Bento feature', 'Timeline feature', 'Security feature', 'API feature', 'Automation feature', 'Collaboration feature', 'Mobile feature'],
    pricing: ['Pricing cards', 'Pricing table', 'Usage pricing', 'Trial banner', 'Plan comparison', 'Enterprise CTA', 'Coupon strip', 'Billing summary'],
    dashboard: ['KPI cards', 'Activity feed', 'Analytics chart', 'Usage meter', 'Admin summary', 'Project list', 'Generation monitor', 'Readiness panel', 'Audit timeline', 'Member table', 'Billing widget', 'Trial tracker'],
    form: ['Login form', 'Register form', 'Profile form', 'Settings form', 'Wizard step', 'Inline edit form', 'Filter form', 'Feedback form', 'Payment form', 'Invite form'],
    table: ['Data table', 'Selectable table', 'Audit table', 'Invoice table', 'Member table', 'Project table', 'Permission matrix', 'Compact list'],
    card: ['Project card', 'Template card', 'Metric card', 'Status card', 'File preview card', 'Alert card', 'Empty state card', 'Integration card', 'Role card', 'Component card'],
    ecommerce: ['Product grid', 'Product detail', 'Cart drawer', 'Checkout summary', 'Order timeline', 'Inventory row', 'Payment status', 'Customer profile'],
    content: ['Docs section', 'FAQ accordion', 'Changelog list', 'Blog preview', 'Case study', 'Testimonial row', 'Roadmap section', 'Release notes'],
    cta: ['Primary CTA', 'Trial CTA', 'Feedback CTA', 'Upgrade CTA', 'Download CTA', 'Contact CTA'],
    footer: ['Simple footer', 'SaaS footer', 'Docs footer', 'Marketplace footer', 'Legal footer', 'Social footer', 'Newsletter footer', 'Product footer', 'Compact footer', 'Mega footer']
  };

  return Object.entries(groups).flatMap(([category, names]) => names.map((name, index) => ({
    id: `${category}-${index + 1}`,
    category,
    name,
    description: `${name} siap dipakai sebagai blok awal untuk layout ${categoryLabel(category).toLowerCase()}.`
  })));
}

function categoryLabel(category) {
  if (category === 'all') return 'Semua';
  return category.split('_').map((part) => part.charAt(0).toUpperCase() + part.slice(1)).join(' ');
}

function normalizeSnake(value) {
  return value.toLowerCase().trim().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '');
}

function singularize(value) {
  if (value.endsWith('ies')) return `${value.slice(0, -3)}y`;
  if (value.endsWith('s')) return value.slice(0, -1);
  return value;
}

function pluralize(value) {
  if (!value) return '';
  if (value.endsWith('s')) return value;
  if (value.endsWith('y')) return `${value.slice(0, -1)}ies`;
  return `${value}s`;
}

function humanize(value) {
  return value.split('_').map((part) => part.charAt(0).toUpperCase() + part.slice(1)).join(' ');
}

function clone(value) {
  return JSON.parse(JSON.stringify(value));
}

function escapeHtml(value) {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}
