<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $legacySystemName = 'STOU '.'ECCC';

        DB::table('users')
            ->where('name', 'ผู้ดูแลระบบ '.$legacySystemName)
            ->update(['name' => 'แอดมินระบบควบคุมการสอบออนไลน์']);

        DB::table('app_settings')
            ->where('key', 'system_name')
            ->where('value', $legacySystemName)
            ->update(['value' => 'ระบบควบคุมการสอบออนไลน์']);
    }

    public function down(): void
    {
        $legacySystemName = 'STOU '.'ECCC';

        DB::table('users')
            ->where('name', 'แอดมินระบบควบคุมการสอบออนไลน์')
            ->update(['name' => 'ผู้ดูแลระบบ '.$legacySystemName]);

        DB::table('app_settings')
            ->where('key', 'system_name')
            ->where('value', 'ระบบควบคุมการสอบออนไลน์')
            ->update(['value' => $legacySystemName]);
    }
};
