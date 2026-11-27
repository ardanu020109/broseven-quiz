<?php

namespace App\Services;

use App\Enums\AssignmentStatus;
use App\Enums\QuestionType;
use App\Exceptions\ExamException;
use App\Models\AssignmentStudent;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\StudentAnswer;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ExamService
{
    /** Toleransi (detik) untuk jawaban yang tiba sesaat setelah waktu habis (latensi jaringan). */
    public const GRACE_SECONDS = 20;

    public const MAX_ANSWER_LENGTH = 5000;

    // ------------------------------------------------------------------
    // Daftar assignment milik student
    // ------------------------------------------------------------------

    /** Query assignment milik student dengan relasi yang dibutuhkan untuk describe(). */
    public function listQuery(User $student): Builder
    {
        return AssignmentStudent::query()
            ->where('assignment_students.student_id', $student->id)
            ->with([
                'assignment.teacher:id,name',
                'assignment.package' => fn ($q) => $q->withCount('questions'),
                'attempt',
            ]);
    }

    /** Bentuk data satu assignment untuk student (tanpa informasi kunci jawaban). */
    public function describe(AssignmentStudent $row): array
    {
        $assignment = $row->assignment;
        $package = $assignment?->package;
        $attempt = $row->attempt;
        $now = now();

        $window = 'open';
        if ($assignment && $now->lt($assignment->start_at)) {
            $window = 'upcoming';
        } elseif ($assignment && $now->gt($assignment->deadline_at)) {
            $window = 'ended';
        }

        $block = $row->status === AssignmentStatus::Assigned ? $this->startBlock($row) : null;

        return [
            'id' => $row->id,
            'status' => $row->status->value,
            'status_label' => $row->status->label(),
            'title' => $package?->title,
            'description' => $package?->description,
            'teacher_name' => $assignment?->teacher?->name,
            'question_count' => (int) ($package->questions_count ?? 0),
            'duration_minutes' => $assignment?->duration_minutes,
            'start_at' => $assignment?->start_at?->toIso8601String(),
            'deadline_at' => $assignment?->deadline_at?->toIso8601String(),
            'window' => $window,
            'can_start' => $row->status === AssignmentStatus::Assigned && $block === null,
            'blocked_reason' => $block[1] ?? null,
            'can_resume' => $row->status === AssignmentStatus::InProgress
                && $attempt !== null
                && $attempt->submitted_at === null
                && $now->lt($attempt->expires_at),
            'attempt' => $attempt ? [
                'id' => $attempt->id,
                'started_at' => $attempt->started_at?->toIso8601String(),
                'expires_at' => $attempt->expires_at?->toIso8601String(),
                'submitted_at' => $attempt->submitted_at?->toIso8601String(),
                'submit_reason' => $attempt->submit_reason,
            ] : null,
            // Nilai terisi setelah pemeriksaan (Fase 10).
            'result' => $attempt?->graded_at ? [
                'percentage' => $attempt->percentage,
                'passed' => $attempt->passed,
            ] : null,
        ];
    }

    /**
     * Alasan assignment belum bisa dimulai: [kode, pesan], atau null jika boleh dimulai.
     *
     * @return array{0: string, 1: string}|null
     */
    public function startBlock(AssignmentStudent $row): ?array
    {
        $assignment = $row->assignment;
        $package = $assignment?->package;
        $now = now();

        if ($row->status === AssignmentStatus::Completed) {
            return ['finished', 'Ujian ini sudah diselesaikan.'];
        }

        if ($row->status === AssignmentStatus::Expired || ($assignment && $now->gt($assignment->deadline_at))) {
            return ['expired', 'Waktu untuk memulai ujian ini telah berakhir.'];
        }

        if (! $assignment || ! $package || $package->trashed() || ! $package->is_active) {
            return ['package_inactive', 'Paket soal sedang tidak aktif. Hubungi teacher Anda.'];
        }

        if ($now->lt($assignment->start_at)) {
            return ['not_open', 'Ujian belum dibuka. Dapat dikerjakan mulai '.$this->local($assignment->start_at).' WITA.'];
        }

        if ($package->start_at && $now->lt($package->start_at)) {
            return ['not_open', 'Paket soal baru dapat dikerjakan mulai '.$this->local($package->start_at).' WITA.'];
        }

        if ($package->end_at && $now->gt($package->end_at)) {
            return ['expired', 'Paket soal ini sudah ditutup pada '.$this->local($package->end_at).' WITA.'];
        }

        $questions = $package->questions_count ?? $package->questions()->count();

        if ($questions < 1) {
            return ['no_questions', 'Paket soal belum memiliki soal.'];
        }

        return null;
    }

    // ------------------------------------------------------------------
    // Mulai ujian
    // ------------------------------------------------------------------

    public function start(User $student, int $rowId): ExamAttempt
    {
        // Kumpulkan dulu ujian milik student ini yang waktunya sudah lewat.
        $this->finalizeExpired($student->id);

        $attempt = DB::transaction(function () use ($student, $rowId) {
            // Kunci baris: dua klik "Mulai" bersamaan tidak akan membuat dua attempt.
            $row = AssignmentStudent::query()
                ->where('student_id', $student->id)
                ->lockForUpdate()
                ->findOrFail($rowId);

            $row->load('assignment.package');

            if ($row->status === AssignmentStatus::InProgress) {
                $existing = ExamAttempt::query()->where('assignment_student_id', $row->id)->first();

                if ($existing && $existing->submitted_at === null) {
                    return $existing; // lanjutkan ujian yang sedang berjalan
                }

                throw new ExamException('finished', 'Ujian ini sudah diselesaikan.');
            }

            if ($block = $this->startBlock($row)) {
                throw new ExamException($block[0], $block[1]);
            }

            $assignment = $row->assignment;
            $package = $assignment->package;

            $questions = $package->questions()
                ->ordered()
                ->with(['options' => fn ($q) => $q->ordered()])
                ->get();

            $order = $questions->pluck('id')->all();

            if ($package->shuffle_questions) {
                $order = Arr::shuffle($order);
            }

            $optionOrder = [];

            foreach ($questions as $question) {
                if ($question->type !== QuestionType::MultipleChoice) {
                    continue;
                }

                $ids = $question->options->pluck('id')->all();
                $optionOrder[$question->id] = $package->shuffle_options ? Arr::shuffle($ids) : $ids;
            }

            $now = now();

            $attempt = new ExamAttempt();
            $attempt->forceFill([
                'assignment_student_id' => $row->id,
                'assignment_id' => $assignment->id,
                'question_package_id' => $package->id,
                'teacher_id' => $assignment->teacher_id,
                'student_id' => $student->id,
                'started_at' => $now,
                'expires_at' => $now->copy()->addMinutes($assignment->duration_minutes),
                'question_order' => $order,
                'option_order' => $optionOrder,
            ])->save();

            $row->status = AssignmentStatus::InProgress;
            $row->save();

            return $attempt;
        });

        if ($attempt->wasRecentlyCreated) {
            $attempt->loadMissing('package');

            ActivityLogger::record(
                'exam.started',
                "{$student->name} memulai ujian \"{$attempt->package?->title}\".",
                $attempt,
                [],
                $student
            );
        }

        return $attempt;
    }

    // ------------------------------------------------------------------
    // Muat ujian (tanpa kunci jawaban)
    // ------------------------------------------------------------------

    public function load(User $student, int $rowId): array
    {
        $this->finalizeExpired($student->id);

        $row = AssignmentStudent::query()->where('student_id', $student->id)->findOrFail($rowId);

        if ($row->status === AssignmentStatus::Assigned) {
            throw new ExamException('not_started', 'Ujian ini belum dimulai.');
        }

        if ($row->status === AssignmentStatus::Expired) {
            throw new ExamException('expired', 'Waktu untuk memulai ujian ini telah berakhir.');
        }

        $attempt = ExamAttempt::query()->where('assignment_student_id', $row->id)->firstOrFail();

        if ($attempt->submitted_at !== null || $row->status === AssignmentStatus::Completed) {
            throw new ExamException('finished', 'Ujian ini sudah diselesaikan.');
        }

        return $this->payload($attempt);
    }

    private function payload(ExamAttempt $attempt): array
    {
        $attempt->load(['assignment', 'package']);

        $questions = Question::query()
            ->where('question_package_id', $attempt->question_package_id)
            ->whereIn('id', $attempt->question_order)
            ->with('options')
            ->get()
            ->keyBy('id');

        $items = [];

        foreach ($attempt->question_order as $questionId) {
            $question = $questions->get($questionId);

            if (! $question) {
                continue;
            }

            $options = [];

            if ($question->type === QuestionType::MultipleChoice) {
                foreach (($attempt->option_order[$question->id] ?? []) as $optionId) {
                    $option = $question->options->firstWhere('id', $optionId);

                    if ($option) {
                        // Sengaja TIDAK menyertakan is_correct.
                        $options[] = ['id' => $option->id, 'body' => $option->body];
                    }
                }
            }

            // Sengaja TIDAK menyertakan kunci jawaban, pembahasan, atau bobot.
            $items[] = [
                'id' => $question->id,
                'type' => $question->type->value,
                'body' => $question->body,
                'image_url' => $question->image_path ? Storage::disk('public')->url($question->image_path) : null,
                'options' => $options,
            ];
        }

        $answers = StudentAnswer::query()
            ->where('exam_attempt_id', $attempt->id)
            ->get(['question_id', 'question_option_id', 'answer_text'])
            ->map(fn (StudentAnswer $a) => [
                'question_id' => $a->question_id,
                'option_id' => $a->question_option_id,
                'answer_text' => $a->answer_text,
            ])
            ->all();

        return [
            'id' => $attempt->assignment_student_id,
            'title' => $attempt->package?->title,
            'description' => $attempt->package?->description,
            'duration_minutes' => $attempt->assignment->duration_minutes,
            'started_at' => $attempt->started_at->toIso8601String(),
            'expires_at' => $attempt->expires_at->toIso8601String(),
            'server_now' => now()->toIso8601String(),
            'questions' => $items,
            'answers' => $answers,
        ];
    }

    // ------------------------------------------------------------------
    // Simpan jawaban (autosave)
    // ------------------------------------------------------------------

    /** @param  array<int, array<string, mixed>>  $answers */
    public function saveAnswers(User $student, int $rowId, array $answers): array
    {
        $attempt = $this->openAttempt($student, $rowId);

        $this->writeAnswers($attempt, $answers);

        return [
            'saved_at' => now()->toIso8601String(),
            'server_now' => now()->toIso8601String(),
            'expires_at' => $attempt->expires_at->toIso8601String(),
        ];
    }

    /** Attempt milik student yang masih terbuka. Melempar ExamException jika selesai/habis. */
    private function openAttempt(User $student, int $rowId): ExamAttempt
    {
        $attempt = ExamAttempt::query()
            ->where('assignment_student_id', $rowId)
            ->where('student_id', $student->id)
            ->first();

        if (! $attempt) {
            // 404 jika baris bukan milik student ini; selain itu berarti belum dimulai.
            AssignmentStudent::query()->where('student_id', $student->id)->findOrFail($rowId);

            throw new ExamException('not_started', 'Ujian ini belum dimulai.');
        }

        if ($attempt->submitted_at !== null) {
            throw new ExamException('finished', 'Ujian ini sudah diselesaikan.');
        }

        if (now()->gt($attempt->expires_at->copy()->addSeconds(self::GRACE_SECONDS))) {
            $this->finalizeExpired($student->id);

            throw new ExamException('expired', 'Waktu ujian telah habis. Jawaban yang sudah tersimpan dikumpulkan otomatis.');
        }

        return $attempt;
    }

    /** @param  array<int, array<string, mixed>>  $answers */
    private function writeAnswers(ExamAttempt $attempt, array $answers): void
    {
        if ($answers === []) {
            return;
        }

        $allowed = array_flip($attempt->question_order);
        $ids = collect($answers)->pluck('question_id')->map(fn ($id) => (int) $id)->unique()->all();

        foreach ($ids as $id) {
            if (! isset($allowed[$id])) {
                throw ValidationException::withMessages(['answers' => ['Soal tidak termasuk dalam ujian ini.']]);
            }
        }

        $questions = Question::query()
            ->where('question_package_id', $attempt->question_package_id)
            ->whereIn('id', $ids)
            ->with('options:id,question_id')
            ->get()
            ->keyBy('id');

        $now = now();
        $rows = [];

        foreach ($answers as $answer) {
            $questionId = (int) $answer['question_id'];
            $question = $questions->get($questionId);

            if (! $question) {
                throw ValidationException::withMessages(['answers' => ['Soal tidak ditemukan.']]);
            }

            $optionId = null;
            $text = null;

            if ($question->type === QuestionType::MultipleChoice) {
                $optionId = isset($answer['option_id']) && $answer['option_id'] !== '' ? (int) $answer['option_id'] : null;

                if ($optionId !== null && ! $question->options->contains('id', $optionId)) {
                    throw ValidationException::withMessages(['answers' => ['Pilihan jawaban tidak valid.']]);
                }
            } else {
                $raw = (string) ($answer['answer_text'] ?? '');
                $text = trim($raw) === '' ? null : mb_substr($raw, 0, self::MAX_ANSWER_LENGTH);
            }

            // Jika soal yang sama muncul dua kali dalam satu kiriman, yang terakhir menang.
            $rows[$questionId] = [
                'exam_attempt_id' => $attempt->id,
                'question_id' => $questionId,
                'question_option_id' => $optionId,
                'answer_text' => $text,
                'answered_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        StudentAnswer::query()->upsert(
            array_values($rows),
            ['exam_attempt_id', 'question_id'],
            ['question_option_id', 'answer_text', 'answered_at', 'updated_at']
        );
    }

    // ------------------------------------------------------------------
    // Submit
    // ------------------------------------------------------------------

    /** @param  array<int, array<string, mixed>>  $answers */
    public function submit(User $student, int $rowId, array $answers): array
    {
        $result = [];

        DB::transaction(function () use ($student, $rowId, $answers, &$result) {
            $attempt = ExamAttempt::query()
                ->where('assignment_student_id', $rowId)
                ->where('student_id', $student->id)
                ->lockForUpdate()
                ->first();

            if (! $attempt) {
                AssignmentStudent::query()->where('student_id', $student->id)->findOrFail($rowId);

                throw new ExamException('not_started', 'Ujian ini belum dimulai.');
            }

            if ($attempt->submitted_at !== null) {
                throw new ExamException('already_submitted', 'Ujian ini sudah dikumpulkan sebelumnya.');
            }

            $now = now();
            $late = $now->gt($attempt->expires_at->copy()->addSeconds(self::GRACE_SECONDS));

            // Terlambat melewati toleransi: jawaban yang dikirim sekarang diabaikan.
            if (! $late) {
                $this->writeAnswers($attempt, $answers);
            }

            // Alasan ditentukan server, bukan client.
            $timedOut = $now->gte($attempt->expires_at->copy()->subSeconds(3));
            $reason = $late ? 'expired' : ($timedOut ? 'timeout' : 'manual');

            $this->finalize($attempt, $reason, $late ? $attempt->expires_at : $now);

            $result = [
                'reason' => $reason,
                'submitted_at' => $attempt->submitted_at->toIso8601String(),
            ];
        });

        return $result;
    }

    /**
     * Tandai attempt selesai dan assignment menjadi Completed.
     * Dipanggil dari dalam transaksi (submit dan pengumpulan otomatis).
     */
    private function finalize(ExamAttempt $attempt, string $reason, CarbonInterface $at): void
    {
        $attempt->submitted_at = $at;
        $attempt->submit_reason = $reason;
        $attempt->save();

        AssignmentStudent::query()
            ->whereKey($attempt->assignment_student_id)
            ->update(['status' => AssignmentStatus::Completed->value, 'updated_at' => now()]);

        // Pemeriksaan otomatis (pilihan ganda dan essay). Kegagalan pemeriksaan tidak boleh
        // membatalkan pengumpulan jawaban: attempt yang belum dinilai diperiksa ulang nanti.
        try {
            app(ExamGradingService::class)->grade($attempt);
        } catch (\Throwable $e) {
            report($e);
        }

        $attempt->loadMissing('package');
        $student = User::withTrashed()->find($attempt->student_id);

        $how = match ($reason) {
            'manual' => 'mengumpulkan ujian',
            'timeout' => 'kehabisan waktu (dikumpulkan otomatis)',
            default => 'melewati batas waktu (dikumpulkan sistem)',
        };

        ActivityLogger::record(
            'exam.submitted',
            ($student?->name ?? 'Student')." {$how} \"{$attempt->package?->title}\".",
            $attempt,
            ['reason' => $reason],
            $student
        );
    }

    /**
     * Kumpulkan otomatis ujian yang waktunya sudah lewat (melewati toleransi).
     * Dipanggil lazy (student membuka halaman) dan oleh perintah terjadwal.
     */
    public function finalizeExpired(?int $studentId = null, ?int $teacherId = null): int
    {
        $count = 0;

        $query = ExamAttempt::query()
            ->whereNull('submitted_at')
            ->where('expires_at', '<', now()->subSeconds(self::GRACE_SECONDS));

        if ($studentId !== null) {
            $query->where('student_id', $studentId);
        }

        if ($teacherId !== null) {
            $query->where('teacher_id', $teacherId);
        }

        $query->orderBy('id')->chunkById(100, function ($attempts) use (&$count) {
            foreach ($attempts as $attempt) {
                DB::transaction(function () use ($attempt, &$count) {
                    $locked = ExamAttempt::query()->whereKey($attempt->id)->lockForUpdate()->first();

                    if ($locked && $locked->submitted_at === null) {
                        $this->finalize($locked, 'expired', $locked->expires_at);
                        $count++;
                    }
                });
            }
        });

        return $count;
    }

    private function local(CarbonInterface $date): string
    {
        return $date->copy()->timezone(config('broseven.display_timezone', 'Asia/Makassar'))->format('d/m/Y H:i');
    }
}
