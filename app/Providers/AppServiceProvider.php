<?php

namespace App\Providers;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Kebijakan password: minimal 8 karakter, wajib huruf dan angka.
        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        // Catat query lambat. Nilai binding sengaja tidak dicatat agar data pengguna tidak masuk log.
        DB::listen(function (QueryExecuted $query) {
            $threshold = (float) config('broseven.slow_query_ms', 500);

            if ($threshold > 0 && $query->time >= $threshold) {
                Log::warning('slow_query', [
                    'ms' => round($query->time, 1),
                    'sql' => $query->sql,
                    'path' => request()?->path(),
                ]);
            }
        });
    }
}
