<?php

namespace App\Services;

use App\Enums\QuestionType;
use App\Exceptions\ExamException;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\StudentAnswer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ExamGradingService
{
    public function __construct(private readonly EssaySimilarityService $similarity)
    {
    }

    /**
     * Periksa seluruh jawaban sebuah attempt dan simpan hasilnya.
     * Idempoten: dapat dijalankan ulang. Penilaian manual teacher tidak ditimpa.
     */
    public function grade(ExamAttempt $attempt): void
    {
        if ($attempt->submitted_at === null) {
            throw new RuntimeException('Ujian belum dikumpulkan.');
        }

        DB::transaction(function () use ($attempt) {
            $locked = ExamAttempt::query()->whereKey($attempt->id)->lockForUpdate()->firstOrFail();

            $questions = Question::query()
                ->where('question_package_id', $locked->question_package_id)
                ->whereIn('id', $locked->question_order)
                ->with('options')
                ->get()
                ->keyBy('id');

            $answers = StudentAnswer::query()->where('exam_attempt_id', $locked->id)->get()->keyBy('question_id');

            $now = now();
            $rows = [];

            foreach ($locked->question_order as $questionId) {
                $question = $questions->get($questionId);

                if (! $question) {
                    continue;
                }

                $answer = $answers->get($questionId);

                // Penilaian manual dipertahankan.
                if ($answer && $answer->review_status === 'manual') {
                    continue;
                }

                [$correct, $similarity] = $this->evaluate($question, $answer);

                $rows[] = [
                    'exam_attempt_id' => $locked->id,
                    'question_id' => $question->id,
                    'question_option_id' => $answer?->question_option_id,
                    'answer_text' => $answer?->answer_text,
                    'answered_at' => $answer?->answered_at,
                    'is_correct' => $correct,
                    'similarity' => $similarity,
                    'score' => $correct ? round((float) $question->weight, 2) : 0,
                    'review_status' => 'auto',
                    'reviewed_at' => null,
                    'created_at' => $answer?->created_at ?? $now,
                    'updated_at' => $now,
                ];
            }

            if ($rows !== []) {
                StudentAnswer::query()->upsert(
                    $rows,
                    ['exam_attempt_id', 'question_id'],
                    ['is_correct', 'similarity', 'score', 'review_status', 'reviewed_at', 'updated_at']
                );
            }

            $this->recalculate($locked);
        });
    }

    /**
     * Periksa attempt yang sudah dikumpulkan tetapi belum dinilai.
     * Dengan $all = true, seluruh attempt diperiksa ulang (penilaian manual tetap dipertahankan).
     */
    public function gradePending(?int $packageId = null, ?int $teacherId = null, ?int $limit = 200, bool $all = false): int
    {
        $query = ExamAttempt::query()->whereNotNull('submitted_at');

        if (! $all) {
            $query->whereNull('graded_at');
        }

        if ($packageId !== null) {
            $query->where('question_package_id', $packageId);
        }

        if ($teacherId !== null) {
            $query->where('teacher_id', $teacherId);
        }

        $count = 0;

        $query->orderBy('id')->chunkById(100, function ($attempts) use (&$count, $limit) {
            foreach ($attempts as $attempt) {
                if ($limit !== null && $count >= $limit) {
                    return false;
                }

                try {
                    $this->grade($attempt);
                    $count++;
                } catch (Throwable $e) {
                    report($e);
                }
            }

            return true;
        });

        return $count;
    }

    /** Hitung ulang jumlah benar/salah dan total nilai dari baris jawaban. */
    public function recalculate(ExamAttempt $attempt): void
    {
        $attempt->loadMissing('package');

        $questions = Question::query()
            ->whereIn('id', $attempt->question_order)
            ->get(['id', 'type', 'weight'])
            ->keyBy('id');

        $answers = StudentAnswer::query()->where('exam_attempt_id', $attempt->id)->get()->keyBy('question_id');

        $correct = 0;
        $wrong = 0;
        $essay = 0;
        $unanswered = 0;
        $total = 0.0;
        $max = 0.0;

        foreach ($attempt->question_order as $questionId) {
            $question = $questions->get($questionId);

            if (! $question) {
                continue;
            }

            $answer = $answers->get($questionId);
            $isEssay = $question->type === QuestionType::Essay;

            $max += (float) $question->weight;

            if ($isEssay) {
                $essay++;
            }

            $answered = $isEssay ? filled($answer?->answer_text) : ($answer?->question_option_id !== null);

            if (! $answered) {
                $unanswered++;
            }

            if ($answer?->is_correct) {
                $correct++;
                $total += (float) $answer->score;
            } else {
                $wrong++;
            }
        }

        $percentage = $max > 0 ? round($total / $max * 100, 2) : 0.0;

        $attempt->forceFill([
            'correct_count' => $correct,
            'wrong_count' => $wrong,
            'essay_count' => $essay,
            'unanswered_count' => $unanswered,
            'total_score' => round($total, 2),
            'max_score' => round($max, 2),
            'percentage' => $percentage,
            'passed' => $percentage >= (int) ($attempt->package?->passing_score ?? 0),
            'graded_at' => now(),
        ])->save();
    }

    /**
     * Pemeriksaan manual soal essay oleh teacher.
     * $isCorrect: true = benar (bobot penuh), false = salah (0), null = kembalikan ke penilaian otomatis.
     */
    public function review(ExamAttempt $attempt, int $questionId, ?bool $isCorrect): void
    {
        if ($attempt->submitted_at === null) {
            throw new ExamException('in_progress', 'Ujian ini belum dikumpulkan.');
        }

        if ($attempt->graded_at === null) {
            $this->grade($attempt);
        }

        $question = Question::query()
            ->where('question_package_id', $attempt->question_package_id)
            ->whereIn('id', $attempt->question_order)
            ->find($questionId);

        if (! $question || $question->type !== QuestionType::Essay) {
            throw ValidationException::withMessages([
                'question' => ['Hanya soal essay yang dapat diperiksa manual.'],
            ]);
        }

        DB::transaction(function () use ($attempt, $question, $isCorrect) {
            $answer = StudentAnswer::query()
                ->where('exam_attempt_id', $attempt->id)
                ->where('question_id', $question->id)
                ->lockForUpdate()
                ->first();

            if (! $answer) {
                $answer = new StudentAnswer();
                $answer->exam_attempt_id = $attempt->id;
                $answer->question_id = $question->id;
            }

            if ($isCorrect === null) {
                [$correct, $similarity] = $this->evaluate($question, $answer);

                $answer->is_correct = $correct;
                $answer->similarity = $similarity;
                $answer->score = $correct ? round((float) $question->weight, 2) : 0;
                $answer->review_status = 'auto';
                $answer->reviewed_at = null;
            } else {
                // Persentase kemiripan otomatis dipertahankan sebagai acuan.
                $answer->is_correct = $isCorrect;
                $answer->score = $isCorrect ? round((float) $question->weight, 2) : 0;
                $answer->review_status = 'manual';
                $answer->reviewed_at = now();
            }

            $answer->save();

            $this->recalculate($attempt);
        });

        $attempt->loadMissing(['student', 'package']);

        ActivityLogger::record(
            'exam.reviewed',
            $isCorrect === null
                ? "Mengembalikan penilaian essay {$attempt->student?->name} ke otomatis."
                : "Memeriksa manual essay {$attempt->student?->name} pada \"{$attempt->package?->title}\".",
            $attempt
        );
    }

    /**
     * @return array{0: bool, 1: float|null} [benar?, persentase kemiripan (essay)]
     */
    private function evaluate(Question $question, ?StudentAnswer $answer): array
    {
        if ($question->type === QuestionType::MultipleChoice) {
            $option = $answer?->question_option_id
                ? $question->options->firstWhere('id', $answer->question_option_id)
                : null;

            return [(bool) $option?->is_correct, null];
        }

        $text = $answer?->answer_text;

        if (blank($text)) {
            return [false, 0.0];
        }

        $similarity = $this->similarity->similarity((string) $text, (string) $question->reference_answer);

        return [$similarity >= (int) $question->similarity_threshold, $similarity];
    }
}
