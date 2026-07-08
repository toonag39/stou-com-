<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('display_states', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('exam_session_id')
                ->unique()
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('current_scene_id')
                ->nullable()
                ->constrained('scenes')
                ->nullOnDelete();

            $table->string('mode', 50)->default('manual')->index();
            $table->unsignedBigInteger('auto_playlist_id')->nullable();

            $table->foreignId('emergency_scene_id')
                ->nullable()
                ->constrained('scenes')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('updated_at')->nullable();

            $table->index('auto_playlist_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('display_states');
    }
};
