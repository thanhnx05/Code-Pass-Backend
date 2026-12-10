<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubmissionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'assignment_id' => $this->assignment_id,
            'source_code' => $this->source_code,
            'language_id' => (int) $this->language_id,
            'total_score' => (int) $this->total_score,
            'passed_count' => (int) $this->passed_count,
            'total_count' => (int) $this->total_count,
            'overall_status' => $this->overall_status,
            'is_finished' => !in_array($this->overall_status, ['pending', 'running'], true),
            'submitted_at' => $this->submitted_at?->toISOString(),
            'user' => new UserResource($this->whenLoaded('user')),
            'assignment' => new AssignmentResource($this->whenLoaded('assignment')),
            'results' => SubmissionResultResource::collection($this->whenLoaded('results')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
