<?php

namespace App\Jobs;

use App\Models\Submission;
use App\Services\Judge0Service;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class GradeSubmissionJob implements ShouldQueue
{
    use Queueable;

    public int $submissionId;

    /**
     * Số giây tối đa cho phép job chạy trước khi bị ngắt.
     */
    public int $timeout = 60;

    /**
     * Create a new job instance.
     */
    public function __construct(int $submissionId)
    {
        $this->submissionId = $submissionId;
    }

    /**
     * Execute the job.
     */
    public function handle(Judge0Service $judge0Service): void
    {
        $submission = Submission::find($this->submissionId);
        if (!$submission) {
            Log::warning("GradeSubmissionJob: Không tìm thấy submission ID {$this->submissionId}.");
            return;
        }

        try {
            $judge0Service->gradeSubmission($submission);
        } catch (Throwable $e) {
            Log::error("GradeSubmissionJob thất bại cho submission {$this->submissionId}: " . $e->getMessage());
            $submission->update(['overall_status' => 'error']);
        }
    }

    /**
     * Xử lý khi job bị lỗi nghiêm trọng (ví dụ vượt quá timeout của worker).
     */
    public function failed(Throwable $exception): void
    {
        Log::error("GradeSubmissionJob failed hook cho submission {$this->submissionId}: " . $exception->getMessage());
        Submission::where('id', $this->submissionId)->update(['overall_status' => 'error']);
    }
}
