<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_sessions', function (Blueprint $table): void {
            $table->id();
            $table->string('academic_year', 10);
            $table->string('semester', 50);
            $table->string('exam_type', 100);
            $table->string('display_title');
            $table->date('exam_date');
            $table->string('round_name', 100);
            $table->dateTime('start_time');
            $table->dateTime('end_time');
            $table->dateTime('submission_end_time');
            $table->string('status', 50)->default('draft')->index();
            $table->string('viewer_shared_password_hash')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['exam_date', 'status']);
            $table->index(['start_time', 'end_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_sessions');
    }
};
