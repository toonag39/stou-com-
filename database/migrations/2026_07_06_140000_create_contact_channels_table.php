<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_channels', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('exam_session_id')->constrained()->cascadeOnDelete();
            $table->string('type', 50);
            $table->string('label', 200);
            $table->string('value', 500);
            $table->string('qr_image_path')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->index(['exam_session_id', 'is_active', 'display_order'], 'contact_exam_active_order_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_channels');
    }
};
