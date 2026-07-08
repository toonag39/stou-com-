<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_logs', function (Blueprint $table): void {
            $table->foreignId('exam_session_id')
                ->nullable()
                ->after('viewer_session_id')
                ->constrained()
                ->nullOnDelete();

            $table->index(['exam_session_id', 'created_at'], 'activity_exam_created_idx');
        });
    }

    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table): void {
            $table->dropIndex('activity_exam_created_idx');
            $table->dropConstrainedForeignId('exam_session_id');
        });
    }
};
