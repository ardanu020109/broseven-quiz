<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * Resource untuk TEACHER (memuat kunci jawaban). Jangan dipakai untuk student.
 *
 * @mixin \App\Models\Question
 */
class QuestionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'body' => $this->body,
            'image_url' => $this->image_path ? Storage::disk('public')->url($this->image_path) : null,
            'explanation' => $this->explanation,
            'weight' => (float) $this->weight,
            'reference_answer' => $this->reference_answer,
            'similarity_threshold' => $this->similarity_threshold,
            'sort_order' => $this->sort_order,
            'options' => $this->whenLoaded('options', fn () => $this->options->map(fn ($option) => [
                'id' => $option->id,
                'body' => $option->body,
                'is_correct' => $option->is_correct,
                'sort_order' => $option->sort_order,
            ])->values()),
        ];
    }
}
