<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('text_announcements', function (Blueprint $table): void {
            $table->boolean('show_on_exam_countdown')
                ->default(false)
                ->after('show_on_countdown')
                ->index();
            $table->boolean('show_on_submission_countdown')
                ->default(false)
                ->after('show_on_exam_countdown')
                ->index();
        });

        DB::table('text_announcements')
            ->where('show_on_countdown', true)
            ->update([
                'show_on_exam_countdown' => true,
                'show_on_submission_countdown' => true,
            ]);
    }

    public function down(): void
    {
        Schema::table('text_announcements', function (Blueprint $table): void {
            $table->dropColumn([
                'show_on_exam_countdown',
                'show_on_submission_countdown',
            ]);
        });
    }
};
