<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\OptionalTable;
use Carbon\CarbonImmutable;

class DashboardStatsService
{
    public function summary(): array
    {
        return [
            'counts' => $this->counts(),
            'charts' => ['logins' => $this->loginsLastSevenDays()],
            'recent_activities' => ActivityLog::query()
                ->with('user:id,name')
                ->latest('created_at')
                ->latest('id')
                ->limit(10)
                ->get()
                ->map(fn (ActivityLog $log) => [
                    'id' => $log->id,
                    'action' => $log->action,
                    'description' => $log->description,
                    'user_name' => $log->user?->name,
                    'created_at' => $log->created_at?->toIso8601String(),
                ])
                ->all(),
        ];
    }

    private function counts(): array
    {
        $rows = User::query()
            ->selectRaw('role, is_active, COUNT(*) as total')
            ->whereIn('role', [UserRole::Teacher->value, UserRole::Student->value])
            ->groupBy('role', 'is_active')
            ->get();

        $pick = function (UserRole $role, ?bool $active = null) use ($rows): int {
            return (int) $rows
                ->filter(fn ($row) => $row->role === $role
                    && ($active === null || (bool) $row->is_active === $active))
                ->sum('total');
        };

        return [
            'teachers_total' => $pick(UserRole::Teacher),
            'teachers_active' => $pick(UserRole::Teacher, true),
            'teachers_inactive' => $pick(UserRole::Teacher, false),
            'students_total' => $pick(UserRole::Student),
            'students_active' => $pick(UserRole::Student, true),
            'students_inactive' => $pick(UserRole::Student, false),
            'students_unassigned' => User::query()->students()->whereNull('teacher_id')->count(),
            'packages_total' => OptionalTable::count(
                'question_packages',
                fn ($q) => $q->whereNull('deleted_at')
            ),
            'exams_completed' => OptionalTable::count(
                'exam_attempts',
                fn ($q) => $q->whereNotNull('submitted_at')
            ),
        ];
    }

    /**
     * Jumlah login per hari (7 hari terakhir, per zona waktu tampilan).
     *
     * @return array<int, array{date: string, total: int}>
     */
    private function loginsLastSevenDays(): array
    {
        $timezone = config('broseven.display_timezone', 'Asia/Makassar');
        $today = CarbonImmutable::now($timezone)->startOfDay();
        $start = $today->subDays(6);

        $perDay = ActivityLog::query()
            ->where('action', 'auth.login')
            ->where('created_at', '>=', $start->setTimezone('UTC'))
            ->pluck('created_at')
            ->countBy(fn ($createdAt) => CarbonImmutable::parse($createdAt)->setTimezone($timezone)->format('Y-m-d'));

        $result = [];

        for ($i = 0; $i < 7; $i++) {
            $date = $start->addDays($i)->format('Y-m-d');
            $result[] = ['date' => $date, 'total' => (int) ($perDay[$date] ?? 0)];
        }

        return $result;
    }
}
