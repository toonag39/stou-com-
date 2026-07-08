<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auto_playlists', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('exam_session_id')->constrained()->cascadeOnDelete();
            $table->string('name', 200);
            $table->boolean('is_active')->default(false)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['exam_session_id', 'is_active'], 'playlist_exam_active_idx');
        });

        Schema::create('auto_playlist_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('auto_playlist_id')->constrained()->cascadeOnDelete();
            $table->foreignId('scene_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('display_order')->default(0);
            $table->unsignedInteger('duration_seconds')->default(15);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->index(['auto_playlist_id', 'is_active', 'display_order'], 'playlist_items_order_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auto_playlist_items');
        Schema::dropIfExists('auto_playlists');
    }
};
