<?php

namespace App\Enums;

enum AssignmentStatus: string
{
    case Assigned = 'assigned';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Assigned => 'Ditugaskan',
            self::InProgress => 'Berlangsung',
            self::Completed => 'Selesai',
            self::Expired => 'Kedaluwarsa',
        };
    }

    /** Boleh dibatalkan hanya jika student belum mulai mengerjakan. */
    public function cancellable(): bool
    {
        return in_array($this, self::cancellableCases(), true);
    }

    /** @return array<int, self> */
    public static function cancellableCases(): array
    {
        return [self::Assigned, self::Expired];
    }

    /** @return array<int, string> */
    public static function startedValues(): array
    {
        return [self::InProgress->value, self::Completed->value];
    }
}
