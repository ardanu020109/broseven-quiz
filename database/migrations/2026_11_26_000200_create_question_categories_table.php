<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('question_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 80);
            $table->timestamps();

            $table->unique(['teacher_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('question_categories');
    }
};
