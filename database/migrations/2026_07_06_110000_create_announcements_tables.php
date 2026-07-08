<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('text_announcements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('exam_session_id')->constrained()->cascadeOnDelete();
            $table->string('title', 200);
            $table->text('body');
            $table->string('level', 50)->default('notice');
            $table->string('font_family', 100)->nullable();
            $table->unsignedSmallInteger('font_size')->default(48);
            $table->string('text_align', 20)->default('center');
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->foreignId('copied_from_id')->nullable()->constrained('text_announcements')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['exam_session_id', 'is_active', 'is_pinned', 'display_order'], 'txt_ann_exam_active_order_idx');
            $table->index(['starts_at', 'ends_at'], 'txt_ann_window_idx');
        });

        Schema::create('image_announcements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('exam_session_id')->constrained()->cascadeOnDelete();
            $table->string('title', 200);
            $table->string('image_path');
            $table->string('display_mode', 20)->default('fit');
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->foreignId('copied_from_id')->nullable()->constrained('image_announcements')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['exam_session_id', 'is_active', 'is_pinned', 'display_order'], 'img_ann_exam_active_order_idx');
            $table->index(['starts_at', 'ends_at'], 'img_ann_window_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('image_announcements');
        Schema::dropIfExists('text_announcements');
    }
};
