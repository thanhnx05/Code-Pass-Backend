<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssignmentResource extends JsonResource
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
            'course_id' => $this->when(array_key_exists('course_id', $attrs), $this->course_id),
            'title' => $this->title,
            'description' => $this->when(array_key_exists('description', $attrs), $this->description),
            'language_id' => $this->when(array_key_exists('language_id', $attrs), $this->language_id),
            'language_name' => $this->when(array_key_exists('language_name', $attrs), $this->language_name),
            'max_score' => $this->when(array_key_exists('max_score', $attrs), $this->max_score),
            'time_limit' => $this->when(array_key_exists('time_limit', $attrs), $this->time_limit),
            'memory_limit' => $this->when(array_key_exists('memory_limit', $attrs), $this->memory_limit),
            'max_submissions' => $this->when(array_key_exists('max_submissions', $attrs), $this->max_submissions),
            'start_time' => $this->when(array_key_exists('start_time', $attrs), $this->start_time?->toISOString()),
            'end_time' => $this->when(array_key_exists('end_time', $attrs), $this->end_time?->toISOString()),
            'status' => $this->when(array_key_exists('status', $attrs), $this->status),
            'plagiarism_check' => $this->when(array_key_exists('plagiarism_check', $attrs), (bool) $this->plagiarism_check),
            'is_open' => $this->when(
                array_key_exists('status', $attrs) && array_key_exists('start_time', $attrs) && array_key_exists('end_time', $attrs),
                fn () => $this->isOpen()
            ),
            'course' => new CourseResource($this->whenLoaded('course')),
            'test_cases' => TestCaseResource::collection($this->whenLoaded('testCases')),
            'created_at' => $this->when(array_key_exists('created_at', $attrs), $this->created_at?->toISOString()),
            'updated_at' => $this->when(array_key_exists('updated_at', $attrs), $this->updated_at?->toISOString()),
        ];
    }
}
