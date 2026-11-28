<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Kumpulkan otomatis ujian yang waktunya habis (jalankan scheduler: php artisan schedule:work).
\Illuminate\Support\Facades\Schedule::command('exams:finalize-expired')->everyMinute()->withoutOverlapping();

// Bersihkan riwayat aktivitas yang sudah lama (default: simpan 180 hari).
\Illuminate\Support\Facades\Schedule::command('activity:prune')->dailyAt('02:00');
