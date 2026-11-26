<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assignment_students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained('assignments')->cascadeOnDelete();
            // Denormalisasi disengaja: memungkinkan constraint unik (paket, student) di level database.
            $table->foreignId('question_package_id')->constrained('question_packages')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $table->enum('status', ['assigned', 'in_progress', 'completed', 'expired'])->default('assigned');
            $table->timestamps();

            // Satu student hanya boleh memiliki satu assignment per paket soal.
            $table->unique(['question_package_id', 'student_id']);
            $table->unique(['assignment_id', 'student_id']);
            $table->index(['student_id', 'status']);
            $table->index(['assignment_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assignment_students');
    }
};
