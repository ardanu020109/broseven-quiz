<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Log keamanan terpisah: storage/logs/security-YYYY-MM-DD.log (disimpan 30 hari).
 * JANGAN pernah memasukkan password atau data rahasia ke $context.
 */
class SecurityLogger
{
    public static function warning(string $event, array $context = []): void
    {
        self::write('warning', $event, $context);
    }

    public static function info(string $event, array $context = []): void
    {
        self::write('info', $event, $context);
    }

    private static function write(string $level, string $event, array $context): void
    {
        try {
            $request = request();

            Log::build([
                'driver' => 'daily',
                'path' => storage_path('logs/security.log'),
                'days' => 30,
            ])->{$level}($event, array_merge([
                'ip' => $request?->ip(),
                'user_id' => auth()->id(),
                'method' => $request?->method(),
                'path' => $request?->path(),
                'agent' => mb_substr((string) $request?->userAgent(), 0, 160),
            ], $context));
        } catch (Throwable $e) {
            // Kegagalan logging tidak boleh mengganggu proses utama.
            report($e);
        }
    }
}
