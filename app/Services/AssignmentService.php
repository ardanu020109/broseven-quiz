<?php

namespace App\Services;

use App\Enums\AssignmentStatus;
use App\Models\Assignment;
use App\Models\AssignmentStudent;
use App\Models\QuestionPackage;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignmentService
{
    public function __construct(private readonly AssignmentStatusService $statuses)
    {
    }

    /**
     * Buat assignment untuk banyak student sekaligus.
     *
     * @return array{assignment: Assignment, added: int, skipped: array<int, array{id: int, name: string}>}
     */
    public function create(User $teacher, QuestionPackage $package, array $data): array
    {
        [$newIds, $skipped] = $this->split($package->id, $data['student_ids']);

        if ($newIds === []) {
            throw ValidationException::withMessages([
                'student_ids' => ['Semua student yang dipilih sudah memiliki paket soal ini.'],
            ]);
        }

        try {
            $assignment = DB::transaction(function () use ($teacher, $package, $data, $newIds) {
                $assignment = new Assignment([
                    'start_at' => filled($data['start_at'] ?? null) ? $this->utc($data['start_at']) : now(),
                    'deadline_at' => $this->utc($data['deadline_at']),
                    'duration_minutes' => (int) $data['duration_minutes'],
                ]);
                $assignment->teacher_id = $teacher->id;
                $assignment->question_package_id = $package->id;
                $assignment->save();

                $this->insertStudents($assignment, $newIds);

                return $assignment;
            });
        } catch (UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages([
                'student_ids' => ['Terjadi bentrok data assignment. Silakan coba lagi.'],
            ]);
        }

        ActivityLogger::record(
            'assignment.created',
            "Memberikan paket \"{$package->title}\" kepada ".count($newIds).' student.',
            $assignment,
            ['students' => count($newIds), 'skipped' => count($skipped)]
        );

        return ['assignment' => $assignment, 'added' => count($newIds), 'skipped' => $skipped];
    }

    /**
     * Tambah student ke assignment yang sudah ada.
     *
     * @return array{added: int, skipped: array<int, array{id: int, name: string}>}
     */
    public function addStudents(Assignment $assignment, array $studentIds): array
    {
        if ($assignment->deadline_at->isPast()) {
            throw ValidationException::withMessages([
                'assignment' => ['Assignment sudah berakhir. Perpanjang deadline terlebih dahulu untuk menambah student.'],
            ]);
        }

        [$newIds, $skipped] = $this->split($assignment->question_package_id, $studentIds);

        if ($newIds === []) {
            throw ValidationException::withMessages([
                'student_ids' => ['Semua student yang dipilih sudah memiliki paket soal ini.'],
            ]);
        }

        try {
            DB::transaction(fn () => $this->insertStudents($assignment, $newIds));
        } catch (UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages([
                'student_ids' => ['Terjadi bentrok data assignment. Silakan coba lagi.'],
            ]);
        }

        $assignment->loadMissing('package');

        ActivityLogger::record(
            'assignment.students_added',
            'Menambah '.count($newIds)." student pada assignment \"{$assignment->package?->title}\".",
            $assignment
        );

        return ['added' => count($newIds), 'skipped' => $skipped];
    }

    public function update(Assignment $assignment, array $data): Assignment
    {
        $start = $this->utc($data['start_at']);
        $deadline = $this->utc($data['deadline_at']);
        $duration = (int) $data['duration_minutes'];

        $started = $assignment->students()
            ->whereIn('status', AssignmentStatus::startedValues())
            ->exists();

        // Setelah ada student yang mulai, durasi dan waktu mulai dikunci.
        if ($started) {
            if ($duration !== $assignment->duration_minutes) {
                throw ValidationException::withMessages([
                    'duration_minutes' => ['Durasi tidak dapat diubah karena sudah ada student yang mulai mengerjakan.'],
                ]);
            }

            if ($start->format('Y-m-d H:i') !== $assignment->start_at->format('Y-m-d H:i')) {
                throw ValidationException::withMessages([
                    'start_at' => ['Waktu mulai tidak dapat diubah karena sudah ada student yang mulai mengerjakan.'],
                ]);
            }
        }

        $assignment->fill([
            'start_at' => $start,
            'deadline_at' => $deadline,
            'duration_minutes' => $duration,
        ])->save();

        $this->statuses->reviveFor($assignment);

        $assignment->loadMissing('package');

        ActivityLogger::record(
            'assignment.updated',
            "Memperbarui jadwal assignment \"{$assignment->package?->title}\".",
            $assignment
        );

        return $assignment;
    }

    public function delete(Assignment $assignment): void
    {
        $assignment->loadMissing('package');

        DB::transaction(function () use ($assignment) {
            $started = $assignment->students()
                ->whereIn('status', AssignmentStatus::startedValues())
                ->exists();

            if ($started) {
                throw ValidationException::withMessages([
                    'assignment' => ['Assignment tidak dapat dihapus karena sudah ada student yang mulai atau selesai mengerjakan.'],
                ]);
            }

            $assignment->delete();
        });

        ActivityLogger::record(
            'assignment.deleted',
            "Menghapus assignment \"{$assignment->package?->title}\".",
            $assignment
        );
    }

    /**
     * Batalkan assignment satu student. Mengembalikan true jika assignment ikut dihapus (jadi kosong).
     */
    public function cancelStudent(Assignment $assignment, AssignmentStudent $item): bool
    {
        $student = User::withTrashed()->find($item->student_id);

        $assignmentDeleted = DB::transaction(function () use ($assignment, $item) {
            // Update bersyarat: aman jika student kebetulan mulai di saat yang sama.
            $removed = AssignmentStudent::query()
                ->whereKey($item->id)
                ->whereIn('status', array_map(fn (AssignmentStatus $s) => $s->value, AssignmentStatus::cancellableCases()))
                ->delete();

            if ($removed === 0) {
                throw ValidationException::withMessages([
                    'assignment' => ['Assignment tidak dapat dibatalkan karena student sudah mulai atau selesai mengerjakan.'],
                ]);
            }

            if (! $assignment->students()->exists()) {
                $assignment->delete();

                return true;
            }

            return false;
        });

        ActivityLogger::record(
            'assignment.student_cancelled',
            'Membatalkan assignment untuk '.($student?->name ?? 'student').'.',
            $assignment
        );

        return $assignmentDeleted;
    }

    // ------------------------------------------------------------------

    /**
     * Pisahkan student yang belum punya paket ini dan yang sudah punya (dilewati).
     *
     * @param  array<int, int|string>  $ids
     * @return array{0: array<int, int>, 1: array<int, array{id: int, name: string}>}
     */
    private function split(int $packageId, array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));

        $existing = AssignmentStudent::query()
            ->where('question_package_id', $packageId)
            ->whereIn('student_id', $ids)
            ->pluck('student_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $skipped = $existing === []
            ? []
            : User::withTrashed()
                ->whereIn('id', $existing)
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (User $user) => ['id' => $user->id, 'name' => $user->name])
                ->all();

        return [array_values(array_diff($ids, $existing)), $skipped];
    }

    /** @param  array<int, int>  $studentIds */
    private function insertStudents(Assignment $assignment, array $studentIds): void
    {
        $now = now();

        $rows = array_map(fn (int $id) => [
            'assignment_id' => $assignment->id,
            'question_package_id' => $assignment->question_package_id,
            'student_id' => $id,
            'status' => AssignmentStatus::Assigned->value,
            'created_at' => $now,
            'updated_at' => $now,
        ], $studentIds);

        foreach (array_chunk($rows, 200) as $chunk) {
            AssignmentStudent::query()->insert($chunk);
        }
    }

    /** Waktu dari frontend membawa offset (+08:00); simpan sebagai UTC. */
    private function utc(string $value): CarbonImmutable
    {
        return CarbonImmutable::parse($value)->utc();
    }
}
