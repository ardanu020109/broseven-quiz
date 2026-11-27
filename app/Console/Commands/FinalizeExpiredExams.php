<?php

namespace App\Console\Commands;

use App\Services\ExamService;
use Illuminate\Console\Command;

class FinalizeExpiredExams extends Command
{
    protected $signature = 'exams:finalize-expired';

    protected $description = 'Kumpulkan otomatis ujian yang waktunya sudah habis.';

    public function handle(ExamService $exams): int
    {
        $count = $exams->finalizeExpired();

        $this->info("{$count} ujian dikumpulkan otomatis.");

        return self::SUCCESS;
    }
}
