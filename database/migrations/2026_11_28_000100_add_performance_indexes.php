<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Grafik login: WHERE action = 'auth.login' AND created_at >= ...
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->index(['action', 'created_at'], 'activity_logs_action_created_idx');
        });

        // Ranking: WHERE question_package_id = ? AND graded_at IS NOT NULL ORDER BY total_score DESC
        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->index(['question_package_id', 'graded_at', 'total_score'], 'exam_attempts_rank_idx');
        });
    }

    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropIndex('activity_logs_action_created_idx');
        });

        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->dropIndex('exam_attempts_rank_idx');
        });
    }
};
