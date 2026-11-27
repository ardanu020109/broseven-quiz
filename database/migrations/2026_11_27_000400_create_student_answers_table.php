<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->constrained('exam_attempts')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('questions')->restrictOnDelete();
            $table->foreignId('question_option_id')->nullable()->constrained('question_options')->nullOnDelete();
            $table->text('answer_text')->nullable();
            $table->dateTime('answered_at')->nullable();

            // Hasil pemeriksaan: diisi pada Fase 10.
            $table->boolean('is_correct')->nullable();
            $table->decimal('similarity', 5, 2)->nullable();
            $table->decimal('score', 8, 2)->nullable();
            $table->enum('review_status', ['auto', 'manual'])->nullable();
            $table->dateTime('reviewed_at')->nullable();

            $table->timestamps();

            $table->unique(['exam_attempt_id', 'question_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_answers');
    }
};
