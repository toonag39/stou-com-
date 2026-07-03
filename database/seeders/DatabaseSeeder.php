<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * เติมข้อมูลเริ่มต้นของระบบ
     */
    public function run(): void
    {
        $this->call([
            SystemAdminSeeder::class,
        ]);
    }
}
