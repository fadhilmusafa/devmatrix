<?php

return array (
  'schema_version' => '1.0',
  'generated_from' => 'DevMatrix MVP',
  'app_name' => 'School Management API',
  'roles' => 
  array (
    0 => 'admin',
    1 => 'guru',
    2 => 'wali_kelas',
    3 => 'siswa',
  ),
  'technology_profile' => 
  array (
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
  ),
);
