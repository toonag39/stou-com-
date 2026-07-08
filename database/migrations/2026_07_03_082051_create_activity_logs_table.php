<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->unsignedBigInteger('viewer_session_id')->nullable();

            $table->string('role_context', 50)->nullable();
            $table->string('action', 100);
            $table->string('module', 100);
            $table->nullableMorphs('target');

            $table->json('old_values_json')->nullable();
            $table->json('new_values_json')->nullable();

            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index(['module', 'action']);
            $table->index('created_at');
            $table->index('viewer_session_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
