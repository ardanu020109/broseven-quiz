<?php

namespace App\Enums;

enum UserRole: string
{
    case Superadmin = 'superadmin';
    case Teacher = 'teacher';
    case Student = 'student';

    public function label(): string
    {
        return match ($this) {
            self::Superadmin => 'Superadmin',
            self::Teacher => 'Teacher',
            self::Student => 'Student',
        };
    }

    public function dashboardPath(): string
    {
        return match ($this) {
            self::Superadmin => '/superadmin',
            self::Teacher => '/teacher',
            self::Student => '/student',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
