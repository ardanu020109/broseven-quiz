<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Assignment
 */
class AssignmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $a = $this->resource->getAttributes();

        return [
            'id' => $this->id,
            'package' => $this->whenLoaded('package', fn () => $this->package ? [
                'id' => $this->package->id,
                'title' => $this->package->title,
                'is_active' => (bool) $this->package->is_active,
            ] : null),
            'start_at' => $this->start_at?->toIso8601String(),
            'deadline_at' => $this->deadline_at?->toIso8601String(),
            'duration_minutes' => $this->duration_minutes,
            'phase' => $this->phase(),
            'counts' => [
                'total' => (int) ($a['students_total'] ?? 0),
                'assigned' => (int) ($a['assigned_count'] ?? 0),
                'in_progress' => (int) ($a['in_progress_count'] ?? 0),
                'completed' => (int) ($a['completed_count'] ?? 0),
                'expired' => (int) ($a['expired_count'] ?? 0),
            ],
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
