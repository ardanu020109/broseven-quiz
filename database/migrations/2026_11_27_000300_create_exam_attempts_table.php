<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_student_id')->constrained('assignment_students')->restrictOnDelete();
            $table->foreignId('assignment_id')->constrained('assignments')->restrictOnDelete();
            $table->foreignId('question_package_id')->constrained('question_packages')->restrictOnDelete();
            $table->foreignId('teacher_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('users')->restrictOnDelete();

            $table->dateTime('started_at');
            $table->dateTime('expires_at');
            $table->dateTime('submitted_at')->nullable();
            $table->enum('submit_reason', ['manual', 'timeout', 'expired'])->nullable();

            // Urutan soal dan pilihan disimpan agar tetap sama saat halaman dimuat ulang.
            $table->json('question_order');
            $table->json('option_order')->nullable();

            // Hasil pemeriksaan: diisi pada Fase 10.
            $table->unsignedSmallInteger('correct_count')->nullable();
            $table->unsignedSmallInteger('wrong_count')->nullable();
            $table->unsignedSmallInteger('essay_count')->nullable();
            $table->unsignedSmallInteger('unanswered_count')->nullable();
            $table->decimal('total_score', 8, 2)->nullable();
            $table->decimal('max_score', 8, 2)->nullable();
            $table->decimal('percentage', 5, 2)->nullable();
            $table->boolean('passed')->nullable();
            $table->dateTime('graded_at')->nullable();

            $table->timestamps();

            // Satu assignment hanya boleh dikerjakan satu kali.
            $table->unique('assignment_student_id');
            $table->index(['question_package_id', 'submitted_at']);
            $table->index(['teacher_id', 'submitted_at']);
            $table->index(['student_id', 'submitted_at']);
            $table->index(['submitted_at', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_attempts');
    }
};
