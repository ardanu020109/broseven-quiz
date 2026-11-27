<?php

namespace App\Console\Commands;

use App\Services\EssaySimilarityService;
use Illuminate\Console\Command;

class EssaySimilarityCommand extends Command
{
    protected $signature = 'essay:similarity {answer : Jawaban student} {reference : Jawaban referensi}';

    protected $description = 'Hitung kemiripan dua teks essay (untuk menguji algoritma).';

    public function handle(EssaySimilarityService $service): int
    {
        $answer = (string) $this->argument('answer');
        $reference = (string) $this->argument('reference');

        $this->line('Jawaban (normalisasi)   : '.$service->normalize($answer));
        $this->line('Referensi (normalisasi) : '.$service->normalize($reference));
        $this->info('Kemiripan: '.number_format($service->similarity($answer, $reference), 2).'%');

        return self::SUCCESS;
    }
}
