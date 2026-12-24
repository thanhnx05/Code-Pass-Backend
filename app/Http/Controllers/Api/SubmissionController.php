<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Submission\IndexSubmissionRequest;
use App\Http\Requests\Submission\SubmitCodeRequest;
use App\Http\Resources\SubmissionResource;
use App\Jobs\GradeSubmissionJob;
use App\Models\Assignment;
use App\Models\Submission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SubmissionController extends Controller
{
    /**
     * Danh sách bài nộp được lọc theo vai trò (hỗ trợ phân trang và tìm kiếm/lọc qua ?q=, ?assignment_id=, ?course_id=, ?status=, ?page=, ?per_page=):
     * - Sinh viên: chỉ thấy bài của chính mình
     * - Giảng viên: chỉ thấy bài nộp thuộc các khóa học mình phụ trách
     * - Admin: xem toàn bộ
     */
    public function index(IndexSubmissionRequest $request): JsonResponse
    {
        $user = $request->user();

        $query = Submission::query();

        if ($assignmentId = $request->validated('assignment_id')) {
            $query->where('assignment_id', (int) $assignmentId);
        }

        if ($courseId = $request->validated('course_id')) {
            $query->whereHas('assignment', fn ($q) => $q->where('course_id', (int) $courseId));
        }

        if ($status = $request->validated('status')) {
            $query->where('overall_status', $status);
        }

        if ($user->isStudent()) {
            $query->where('user_id', $user->id);
        } elseif ($user->isLecturer()) {
            $query->whereHas('assignment.course', fn ($q) => $q->where('user_id', $user->id))
                ->with('user:id,name,student_id');
        } else {
            $query->with('user:id,name,student_id');
        }

        if ($keyword = $request->searchKeyword()) {
            $query->where(function ($q) use ($keyword, $user) {
                $q->whereHas('assignment', fn ($aq) => $aq->where('title', 'like', "%{$keyword}%"));

                if (!$user->isStudent()) {
                    $q->orWhereHas('user', function ($uq) use ($keyword) {
                        $uq->where('name', 'like', "%{$keyword}%")
                            ->orWhere('student_id', 'like', "%{$keyword}%")
                            ->orWhere('email', 'like', "%{$keyword}%");
                    });
                }
            });
        }

        $submissions = $query->with('assignment:id,title,max_score')
            ->latest()
            ->paginate($request->perPage(20))
            ->withQueryString();

        return SubmissionResource::collection($submissions)->response();
    }

    /**
     * Chi tiết bài nộp và kết quả từng test case (tự động ẩn dữ liệu test case ẩn với sinh viên qua Resource).
     */
    public function show(Submission $submission): JsonResponse
    {
        $this->authorize('view', $submission);

        $submission->load(['assignment', 'results.testCase']);

        return response()->json([
            'data' => new SubmissionResource($submission),
        ]);
    }

    /**
     * Nộp bài làm (source code) để chấm tự động qua Judge0.
     * Giảng viên/Admin có thể nộp thử nghiệm cho bài tập họ quản lý.
     */
    public function submit(SubmitCodeRequest $request, Assignment $assignment): JsonResponse
    {
        $user = $request->user();

        if ($user->isStudent() && $assignment->course?->status === 'archived') {
            return response()->json([
                'message' => 'Khóa học này đã được lưu trữ, không thể nộp bài mới.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($user->isStudent() && !$assignment->isOpen()) {
            return response()->json([
                'message' => 'Bài tập này hiện không mở để nộp bài hoặc đã hết hạn deadline.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $validated = $request->validated();

        if (
            isset($validated['language_id'])
            && (int) $validated['language_id'] !== (int) $assignment->language_id
        ) {
            return response()->json([
                'message' => "Ngôn ngữ nộp bài không khớp với ngôn ngữ quy định của bài tập ({$assignment->language_name}).",
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $testCasesCount = $assignment->testCases()->count();

        if ($user->isStudent() && $testCasesCount === 0) {
            return response()->json([
                'message' => 'Bài tập này hiện chưa được thiết lập bộ test case để chấm điểm.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        // Kiểm tra số lần nộp tối đa đối với sinh viên (nếu có giới hạn)
        if ($user->isStudent() && $assignment->max_submissions !== null) {
            $count = Submission::where('user_id', $user->id)
                ->where('assignment_id', $assignment->id)
                ->count();

            if ($count >= $assignment->max_submissions) {
                return response()->json([
                    'message' => "Bạn đã hết số lượt nộp bài cho phép ({$assignment->max_submissions} lần).",
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        $submission = Submission::create([
            'user_id' => $user->id,
            'assignment_id' => $assignment->id,
            'source_code' => $validated['source_code'],
            'language_id' => (int) $assignment->language_id,
            'total_score' => 0,
            'passed_count' => 0,
            'total_count' => $testCasesCount,
            'overall_status' => 'pending',
            'submitted_at' => now(),
        ]);

        // Đẩy tác vụ chấm bài vào Queue để GradeSubmissionJob xử lý nền qua Judge0
        GradeSubmissionJob::dispatch($submission->id);

        $submission = $submission->fresh(['results.testCase', 'assignment:id,title,max_score']);

        return response()->json([
            'message' => 'Nộp bài thành công. Hệ thống đang tiến hành chấm điểm qua Judge0.',
            'data' => new SubmissionResource($submission),
        ], Response::HTTP_CREATED);
    }

    /**
     * Kiểm tra trạng thái chấm bài (Polling từ Frontend).
     */
    public function status(Submission $submission): JsonResponse
    {
        $this->authorize('status', $submission);

        return response()->json([
            'submission_id' => $submission->id,
            'overall_status' => $submission->overall_status,
            'total_score' => $submission->total_score,
            'passed_count' => $submission->passed_count,
            'total_count' => $submission->total_count,
            'is_finished' => !in_array($submission->overall_status, ['pending', 'running'], true),
        ]);
    }
}
