<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('viewer_sessions', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('exam_session_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('workstation_name', 150);
            $table->string('session_token_hash', 64)->unique();
            $table->timestamp('duty_started_at')->nullable();
            $table->boolean('audio_enabled')->default(false);
            $table->timestamp('last_seen_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('status', 50)->default('online')->index();
            $table->timestamps();

            $table->index(['exam_session_id', 'status', 'last_seen_at']);
            $table->index(['exam_session_id', 'workstation_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('viewer_sessions');
    }
};
