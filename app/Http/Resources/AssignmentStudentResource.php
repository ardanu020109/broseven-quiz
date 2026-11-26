<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * Baris assignment_students yang di-join dengan users (kolom student_*).
 *
 * @mixin \App\Models\AssignmentStudent
 */
class AssignmentStudentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $a = $this->resource->getAttributes();

        return [
            'id' => $this->id,
            'student_id' => $this->student_id,
            'name' => $a['student_name'] ?? null,
            'username' => $a['student_username'] ?? null,
            'profile_photo_url' => ! empty($a['student_photo']) ? Storage::disk('public')->url($a['student_photo']) : null,
            'student_active' => (bool) ($a['student_active'] ?? false),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'cancellable' => $this->status->cancellable(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
