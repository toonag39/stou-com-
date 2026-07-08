<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scenes', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('exam_session_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('layout_id')
                ->constrained()
                ->restrictOnDelete();

            $table->string('code', 100);
            $table->string('name_th');
            $table->string('scene_type', 100)->index();
            $table->json('config_json')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->unique(['exam_session_id', 'code']);
            $table->index(['exam_session_id', 'is_active']);
            $table->index(['exam_session_id', 'display_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scenes');
    }
};
