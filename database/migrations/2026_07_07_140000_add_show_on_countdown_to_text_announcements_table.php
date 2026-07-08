<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('text_announcements', function (Blueprint $table): void {
            $table->boolean('show_on_countdown')
                ->default(false)
                ->after('is_pinned')
                ->index();
        });
    }

    public function down(): void
    {
        Schema::table('text_announcements', function (Blueprint $table): void {
            $table->dropColumn('show_on_countdown');
        });
    }
};
