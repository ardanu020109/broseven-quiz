<?php

namespace App\Services;

use App\Models\QuestionPackage;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

class QuestionPackageService
{
    public const MAX_QUESTIONS = 300;

    public function create(User $teacher, array $data): QuestionPackage
    {
        $package = new QuestionPackage();
        $this->fill($package, $data);
        $package->teacher_id = $teacher->id;
        $package->is_active = false;
        $package->save();

        ActivityLogger::record('package.created', "Membuat paket soal \"{$package->title}\".", $package);

        return $package;
    }

    public function update(QuestionPackage $package, array $data): QuestionPackage
    {
        $this->fill($package, $data);
        $package->save();

        ActivityLogger::record('package.updated', "Memperbarui paket soal \"{$package->title}\".", $package);

        return $package;
    }

    public function setActive(QuestionPackage $package, bool $active): QuestionPackage
    {
        if ($active && ! $package->questions()->exists()) {
            throw ValidationException::withMessages([
                'is_active' => ['Tambahkan minimal 1 soal sebelum mengaktifkan paket.'],
            ]);
        }

        $package->is_active = $active;
        $package->save();

        ActivityLogger::record(
            $active ? 'package.activated' : 'package.deactivated',
            ($active ? 'Mengaktifkan' : 'Menonaktifkan')." paket soal \"{$package->title}\".",
            $package
        );

        return $package;
    }

    public function delete(QuestionPackage $package): void
    {
        if (\App\Models\Assignment::query()->where('question_package_id', $package->id)->exists()) {
            throw ValidationException::withMessages([
                'package' => ['Paket soal sudah diberikan kepada student (assignment) sehingga tidak dapat dihapus. Nonaktifkan paket jika tidak ingin dipakai lagi.'],
            ]);
        }

        $package->delete();

        ActivityLogger::record('package.deleted', "Menghapus paket soal \"{$package->title}\".", $package);
    }

    private function fill(QuestionPackage $package, array $data): void
    {
        $flag = fn (string $key) => filter_var($data[$key] ?? false, FILTER_VALIDATE_BOOLEAN);

        $package->fill([
            'title' => trim($data['title']),
            'description' => filled($data['description'] ?? null) ? trim($data['description']) : null,
            'duration_minutes' => (int) $data['duration_minutes'],
            'passing_score' => (int) $data['passing_score'],
            'shuffle_questions' => $flag('shuffle_questions'),
            'shuffle_options' => $flag('shuffle_options'),
            'show_answer_review' => $flag('show_answer_review'),
        ]);

        $package->category_id = $data['category_id'] ?? null;
        $package->start_at = $this->utc($data['start_at'] ?? null);
        $package->end_at = $this->utc($data['end_at'] ?? null);
    }

    /** Waktu dari frontend membawa offset (+08:00); simpan sebagai UTC. */
    private function utc(?string $value): ?CarbonImmutable
    {
        return filled($value) ? CarbonImmutable::parse($value)->utc() : null;
    }
}
