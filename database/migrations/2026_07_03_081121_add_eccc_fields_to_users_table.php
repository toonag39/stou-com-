<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * เพิ่มข้อมูลที่จำเป็นสำหรับผู้ใช้งานระบบควบคุมการสอบออนไลน์
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('username', 100)
                ->unique()
                ->after('name');

            $table->string('role', 50)
                ->default('management_admin')
                ->after('password')
                ->index();

            $table->boolean('is_active')
                ->default(true)
                ->after('role')
                ->index();

            $table->timestamp('last_login_at')
                ->nullable()
                ->after('is_active');

            $table->string('last_login_ip', 45)
                ->nullable()
                ->after('last_login_at');
            $table->softDeletes();
        });
    }

    /**
     * ย้อนกลับการเปลี่ยนแปลง
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropSoftDeletes();

            $table->dropColumn([
                'username',
                'role',
                'is_active',
                'last_login_at',
                'last_login_ip',
            ]);
        });
    }
};
