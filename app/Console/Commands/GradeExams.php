<?php

namespace App\Console\Commands;

use App\Services\ExamGradingService;
use Illuminate\Console\Command;

class GradeExams extends Command
{
    protected $signature = 'exams:grade {--all : Periksa ulang semua ujian (penilaian manual tetap dipertahankan)}';

    protected $description = 'Periksa ujian yang sudah dikumpulkan tetapi belum dinilai.';

    public function handle(ExamGradingService $grader): int
    {
        $count = $grader->gradePending(null, null, null, (bool) $this->option('all'));

        $this->info("{$count} ujian diperiksa.");

        return self::SUCCESS;
    }
}
