<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SystemAdminSeeder extends Seeder
{
    /**
     * สร้างบัญชี System Admin เริ่มต้น
     */
    public function run(): void
    {
        User::updateOrCreate(
            [
                'username' => 'admin',
            ],
            [
                'name' => 'แอดมินระบบควบคุมการสอบออนไลน์',
                'email' => 'systemadmin@stou.local',
                'password' => Hash::make('Admin@1234'),
                'role' => UserRole::SYSTEM_ADMIN,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
    }
}
