<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubmissionResultResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     * Tự động ẩn stdout và stderr đối với sinh viên khi là test case ẩn (is_sample = false).
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isStudent = $request->user()?->isStudent() ?? false;
        $isHiddenTestCase = $this->relationLoaded('testCase')
            ? ($this->testCase && !$this->testCase->is_sample)
            : !($this->testCase?->is_sample ?? false);
        $hideRuntimeOutput = $isStudent && $isHiddenTestCase;

        return [
            'id' => $this->id,
            'submission_id' => $this->submission_id,
            'test_case_id' => $this->test_case_id,
            'judge0_token' => $this->judge0_token,
            'stdout' => $this->when(!$hideRuntimeOutput, $this->stdout),
            'stderr' => $this->when(!$hideRuntimeOutput, $this->stderr),
            'compile_output' => $this->compile_output,
            'message' => $this->message,
            'time' => $this->time,
            'memory' => $this->memory,
            'status_id' => $this->status_id,
            'status_description' => $this->status_description,
            'score' => (int) $this->score,
            'passed' => (bool) $this->passed,
            'test_case' => new TestCaseResource($this->whenLoaded('testCase')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
