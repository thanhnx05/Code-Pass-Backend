<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TestCaseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     * Tự động ẩn input và expected_output đối với sinh viên khi là test case ẩn (is_sample = false).
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $hidePrivateData = ($request->user()?->isStudent() ?? false) && !$this->is_sample;

        return [
            'id' => $this->id,
            'assignment_id' => $this->assignment_id,
            'input' => $this->when(!$hidePrivateData, $this->input),
            'expected_output' => $this->when(!$hidePrivateData, $this->expected_output),
            'score' => (int) $this->score,
            'is_sample' => (bool) $this->is_sample,
            'order' => (int) $this->order,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
