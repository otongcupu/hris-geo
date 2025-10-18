<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Password bisa diubah via .env
        $password = env('ADMIN_PASSWORD', 'admin123');

        // Buat/Update user admin tanpa NIK (employee_id = null)
        $user = User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name'        => 'Administrator',
                'password'    => Hash::make($password),
                'employee_id' => null,
                'is_active'   => true,
                // 'email'    => null, // opsional, jika kolom masih ada & unik, biarkan null
            ]
        );

        // Pastikan role 'admin' sudah ada dari RoleSeeder, lalu assign
        if (! $user->hasRole('admin')) {
            $user->assignRole('admin');
        }
    }
}
