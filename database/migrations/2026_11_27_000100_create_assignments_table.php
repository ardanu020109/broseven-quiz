<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('question_package_id')->constrained('question_packages')->restrictOnDelete();
            // dateTime (bukan timestamp) agar tidak terkena perilaku otomatis kolom timestamp MySQL/MariaDB.
            $table->dateTime('start_at');
            $table->dateTime('deadline_at');
            $table->unsignedSmallInteger('duration_minutes');
            $table->timestamps();

            $table->index(['teacher_id', 'created_at']);
            $table->index('deadline_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assignments');
    }
};
