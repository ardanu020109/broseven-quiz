<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Throwable;

class ActivityLogger
{
    /**
     * Catat aktivitas. JANGAN memasukkan password atau data rahasia ke $properties.
     */
    public static function record(
        string $action,
        string $description,
        ?Model $subject = null,
        array $properties = [],
        ?User $actor = null
    ): void {
        try {
            $actor ??= auth()->user();

            ActivityLog::create([
                'user_id' => $actor?->id,
                'action' => $action,
                'description' => mb_substr($description, 0, 250),
                'subject_type' => $subject ? class_basename($subject) : null,
                'subject_id' => $subject?->getKey(),
                'properties' => $properties ?: null,
                'ip_address' => request()?->ip(),
                'created_at' => now(),
            ]);
        } catch (Throwable $e) {
            // Kegagalan pencatatan tidak boleh menggagalkan proses utama.
            report($e);
        }
    }
}
