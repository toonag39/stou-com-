<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voice_broadcasts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('exam_session_id')->constrained()->cascadeOnDelete();
            $table->text('message_text');
            $table->string('audio_path')->nullable();
            $table->string('level', 50)->default('notice');
            $table->string('status', 50)->default('draft')->index();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['exam_session_id', 'status', 'published_at'], 'voice_exam_status_pub_idx');
        });

        Schema::create('voice_playback_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('voice_broadcast_id')->constrained()->cascadeOnDelete();
            $table->foreignId('viewer_session_id')->constrained()->cascadeOnDelete();
            $table->timestamp('played_at')->useCurrent();
            $table->string('playback_status', 50);
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['voice_broadcast_id', 'viewer_session_id'], 'voice_playback_viewer_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voice_playback_logs');
        Schema::dropIfExists('voice_broadcasts');
    }
};
