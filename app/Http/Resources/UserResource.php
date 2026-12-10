<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $attrs = $this->resource->getAttributes();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->when(array_key_exists('email', $attrs), $this->email),
            'student_id' => $this->when(array_key_exists('student_id', $attrs), $this->student_id),
            'avatar' => $this->when(array_key_exists('avatar', $attrs), $this->avatar),
            'bio' => $this->when(array_key_exists('bio', $attrs), $this->bio),
            'is_active' => $this->when(array_key_exists('is_active', $attrs), (bool) ($this->is_active ?? true)),
            'locked_at' => $this->when(array_key_exists('locked_at', $attrs), $this->locked_at?->toISOString()),
            'role' => $this->whenLoaded('role', function () {
                return [
                    'id' => $this->role->id,
                    'name' => $this->role->name,
                    'display_name' => $this->role->display_name,
                ];
            }),
            'enrolled_at' => $this->whenPivotLoaded('course_user', fn () => $this->pivot->enrolled_at
                ? Carbon::parse($this->pivot->enrolled_at)->toISOString()
                : null),
            'created_at' => $this->when(array_key_exists('created_at', $attrs), $this->created_at?->toISOString()),
        ];
    }
}
