<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_package_id')->constrained('question_packages')->cascadeOnDelete();
            $table->enum('type', ['multiple_choice', 'essay']);
            $table->text('body');
            $table->string('image_path')->nullable();
            $table->text('explanation')->nullable();
            $table->decimal('weight', 6, 2)->default(1);
            $table->text('reference_answer')->nullable();
            $table->unsignedTinyInteger('similarity_threshold')->default(80);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['question_package_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};
