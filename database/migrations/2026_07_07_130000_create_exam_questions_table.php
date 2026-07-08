<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('exam_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('viewer_session_id')->constrained()->cascadeOnDelete();
            $table->string('workstation_name', 150);
            $table->string('subject_code', 50)->nullable();
            $table->string('question_type', 100)->default('general');
            $table->text('question_text');
            $table->string('status', 50)->default('new')->index();
            $table->foreignId('answered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('answer_text')->nullable();
            $table->timestamp('asked_at')->useCurrent();
            $table->timestamp('answered_at')->nullable();
            $table->timestamps();

            $table->index(['exam_session_id', 'status', 'asked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_questions');
    }
};
