<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('live_messages', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('exam_session_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->text('message');
            $table->string('level', 50)->default('information')->index();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true)->index();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('created_at')->useCurrent();

            $table->index(['exam_session_id', 'is_active']);
            $table->index(['exam_session_id', 'level']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('live_messages');
    }
};
