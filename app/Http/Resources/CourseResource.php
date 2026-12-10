<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

class CourseResource extends JsonResource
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
            'name' => $this->name,
            'code' => $this->code,
            'description' => $this->description,
            'semester' => $this->semester,
            'status' => $this->status,
            'students_count' => $this->whenCounted('students'),
            'enrolled_at' => $this->whenPivotLoaded('course_user', fn () => $this->pivot->enrolled_at
                ? Carbon::parse($this->pivot->enrolled_at)->toISOString()
                : null),
            'lecturer' => new UserResource($this->whenLoaded('lecturer')),
            'assignments' => AssignmentResource::collection($this->whenLoaded('assignments')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
