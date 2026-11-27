<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\QuestionPackage
 */
class QuestionPackageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $attributes = $this->resource->getAttributes();

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'category_id' => $this->category_id,
            'category' => $this->whenLoaded('category', fn () => $this->category
                ? ['id' => $this->category->id, 'name' => $this->category->name]
                : null),
            'duration_minutes' => $this->duration_minutes,
            'passing_score' => $this->passing_score,
            'start_at' => $this->start_at?->toIso8601String(),
            'end_at' => $this->end_at?->toIso8601String(),
            'shuffle_questions' => $this->shuffle_questions,
            'shuffle_options' => $this->shuffle_options,
            'show_answer_review' => $this->show_answer_review,
            'is_active' => $this->is_active,
            'availability' => $this->availability(),
            'questions_count' => (int) ($attributes['questions_count'] ?? 0),
            'locked' => (int) ($attributes['attempts_count'] ?? 0) > 0,
            'multiple_choice_count' => (int) ($attributes['multiple_choice_count'] ?? 0),
            'essay_count' => (int) ($attributes['essay_count'] ?? 0),
            'total_weight' => (float) ($attributes['total_weight'] ?? 0),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
