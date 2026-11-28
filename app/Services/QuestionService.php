<?php

namespace App\Services;

use App\Models\Question;
use App\Models\QuestionPackage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class QuestionService
{
    public function create(QuestionPackage $package, array $data, ?UploadedFile $image): Question
    {
        $this->assertEditable($package);
        if ($package->questions()->count() >= QuestionPackageService::MAX_QUESTIONS) {
            throw ValidationException::withMessages([
                'body' => ['Satu paket maksimal berisi '.QuestionPackageService::MAX_QUESTIONS.' soal.'],
            ]);
        }

        $path = ($image ? app(\App\Services\ImageStorage::class)->store($image, 'question-images', 1600) : null) ?: null;
        $order = ((int) Question::query()->where('question_package_id', $package->id)->max('sort_order')) + 1;

        try {
            return DB::transaction(function () use ($package, $data, $path, $order) {
                $question = $package->questions()->create(
                    $this->attributes($data) + ['image_path' => $path, 'sort_order' => $order]
                );

                $this->syncOptions($question, $data);

                return $question->load(['options' => fn ($q) => $q->ordered()]);
            });
        } catch (Throwable $e) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }

            throw $e;
        }
    }

    public function update(Question $question, array $data, ?UploadedFile $image, bool $removeImage): Question
    {
        $this->assertEditable($question->package);
        $oldImage = $question->image_path;
        $newPath = ($image ? app(\App\Services\ImageStorage::class)->store($image, 'question-images', 1600) : null) ?: null;

        try {
            DB::transaction(function () use ($question, $data, $newPath, $removeImage) {
                $attributes = $this->attributes($data);

                if ($newPath) {
                    $attributes['image_path'] = $newPath;
                } elseif ($removeImage) {
                    $attributes['image_path'] = null;
                }

                $question->update($attributes);
                $this->syncOptions($question, $data);
            });
        } catch (Throwable $e) {
            if ($newPath) {
                Storage::disk('public')->delete($newPath);
            }

            throw $e;
        }

        if (($newPath || $removeImage) && $oldImage) {
            Storage::disk('public')->delete($oldImage);
        }

        return $question->load(['options' => fn ($q) => $q->ordered()]);
    }

    public function delete(Question $question): void
    {
        $this->assertEditable($question->package);
        $image = $question->image_path;

        $question->delete();

        if ($image) {
            Storage::disk('public')->delete($image);
        }
    }

    /** @param  array<int, int|string>  $ids */
    public function reorder(QuestionPackage $package, array $ids): void
    {
        $this->assertEditable($package);
        $owned = $package->questions()->whereIn('id', $ids)->count();

        if ($owned !== count($ids)) {
            throw ValidationException::withMessages(['ids' => ['Daftar soal tidak valid.']]);
        }

        DB::transaction(function () use ($ids) {
            foreach (array_values($ids) as $index => $id) {
                Question::query()->whereKey($id)->update(['sort_order' => $index + 1]);
            }
        });
    }

    /** Soal terkunci setelah ada student yang mengerjakan paket ini (menjaga keutuhan riwayat jawaban). */
    private function assertEditable(QuestionPackage $package): void
    {
        if (\App\Models\ExamAttempt::query()->where('question_package_id', $package->id)->exists()) {
            throw ValidationException::withMessages([
                'package' => ['Soal terkunci karena sudah ada student yang mengerjakan paket ini.'],
            ]);
        }
    }

    private function attributes(array $data): array
    {
        $isEssay = $data['type'] === 'essay';

        return [
            'type' => $data['type'],
            'body' => trim($data['body']),
            'explanation' => filled($data['explanation'] ?? null) ? trim($data['explanation']) : null,
            'weight' => round((float) $data['weight'], 2),
            'reference_answer' => $isEssay ? trim($data['reference_answer']) : null,
            'similarity_threshold' => $isEssay ? (int) ($data['similarity_threshold'] ?? 80) : 80,
        ];
    }

    /** Pilihan ganda: sinkronkan opsi berdasarkan id (ubah, tambah, hapus). Essay: tanpa opsi. */
    private function syncOptions(Question $question, array $data): void
    {
        if ($data['type'] === 'essay') {
            $question->options()->delete();

            return;
        }

        $existing = $question->options()->get()->keyBy('id');
        $keep = [];

        foreach (array_values($data['options'] ?? []) as $index => $option) {
            $payload = [
                'body' => trim($option['body']),
                'is_correct' => filter_var($option['is_correct'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'sort_order' => $index,
            ];

            $id = (int) ($option['id'] ?? 0);

            if ($id && $existing->has($id)) {
                $existing[$id]->update($payload);
                $keep[] = $id;
            } else {
                $keep[] = $question->options()->create($payload)->id;
            }
        }

        $question->options()->whereNotIn('id', $keep)->delete();
    }
}
