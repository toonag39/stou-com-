<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('problem_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('exam_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('viewer_session_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reporter_workstation', 150);
            $table->string('problem_type', 100);
            $table->string('urgency', 50)->index();
            $table->text('description');
            $table->string('status', 50)->default('new')->index();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('received_at')->useCurrent();
            $table->timestamp('resolved_at')->nullable();
            $table->text('resolution_note')->nullable();
            $table->timestamps();

            $table->index(['exam_session_id', 'status', 'urgency']);
            $table->index(['viewer_session_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('problem_reports');
    }
};
