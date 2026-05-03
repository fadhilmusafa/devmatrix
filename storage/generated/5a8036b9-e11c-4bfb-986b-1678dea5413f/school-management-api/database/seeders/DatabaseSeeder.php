<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $roles = array (
  0 => 
  array (
    'name' => 'admin',
    'description' => 'Mengelola seluruh data dan konfigurasi.',
  ),
  1 => 
  array (
    'name' => 'guru',
    'description' => 'Mengelola data operasional sesuai tanggung jawab.',
  ),
  2 => 
  array (
    'name' => 'wali_kelas',
    'description' => 'Mengakses data sesuai permission yang diberikan.',
  ),
  3 => 
  array (
    'name' => 'siswa',
    'description' => 'Mengakses data sesuai permission yang diberikan.',
  ),
);

        foreach ($roles as $role) {
            DB::table('roles')->updateOrInsert(['name' => $role['name']], $role);
        }

        $adminRoleId = DB::table('roles')->where('name', $roles[0]['name'])->value('id');

        User::query()->updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin',
                'password' => Hash::make('password123'),
                'role_id' => $adminRoleId,
            ]
        );
    }
}