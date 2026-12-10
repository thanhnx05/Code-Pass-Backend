<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Assignment\IndexAssignmentRequest;
use App\Http\Requests\Assignment\StoreAssignmentRequest;
use App\Http\Requests\Assignment\UpdateAssignmentRequest;
use App\Http\Resources\AssignmentResource;
use App\Models\Assignment;
use App\Services\LeaderboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AssignmentController extends Controller
{
    /**
     * Danh sách bài tập được giới hạn phạm vi theo vai trò (hỗ trợ phân trang và tìm kiếm/lọc qua ?q=, ?course_id=, ?status=, ?language_id=, ?page=, ?per_page=).
     */
    public function index(IndexAssignmentRequest $request): JsonResponse
    {
        $user = $request->user();

        $query = Assignment::query();

        if ($courseId = $request->validated('course_id')) {
            $query->where('course_id', (int) $courseId);
        }

        if ($languageId = $request->validated('language_id')) {
            $query->where('language_id', (int) $languageId);
        }

        if ($status = $request->validated('status')) {
            $query->where('status', $status);
        }

        if ($keyword = $request->searchKeyword()) {
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                    ->orWhere('description', 'like', "%{$keyword}%");
            });
        }

        if ($user->isStudent()) {
            $query->where('status', 'published')
                ->whereHas('course.students', fn ($q) => $q->where('users.id', $user->id));
        } elseif ($user->isLecturer()) {
            $query->whereHas('course', fn ($q) => $q->where('user_id', $user->id));
        }

        $assignments = $query->with('course')
            ->latest()
            ->paginate($request->perPage(15))
            ->withQueryString();

        return AssignmentResource::collection($assignments)->response();
    }

    /**
     * Chi tiết bài tập (Sinh viên chỉ xem được test case mẫu is_sample = true).
     */
    public function show(Request $request, Assignment $assignment): JsonResponse
    {
        $this->authorize('view', $assignment);

        $assignment->load('course');

        if ($request->user()->isStudent()) {
            $assignment->load(['testCases' => function ($q) {
                $q->where('is_sample', true);
            }]);
        } else {
            $assignment->load('testCases');
        }

        return response()->json([
            'data' => new AssignmentResource($assignment),
        ]);
    }

    /**
     * Tạo bài tập mới (Giảng viên sở hữu khóa học / Admin).
     */
    public function store(StoreAssignmentRequest $request): JsonResponse
    {
        $assignment = Assignment::create($request->validated());

        return response()->json([
            'message' => 'Tạo bài tập thành công.',
            'data' => new AssignmentResource($assignment),
        ], Response::HTTP_CREATED);
    }

    /**
     * Cập nhật bài tập.
     */
    public function update(UpdateAssignmentRequest $request, Assignment $assignment): JsonResponse
    {
        $assignment->update($request->validated());

        return response()->json([
            'message' => 'Cập nhật bài tập thành công.',
            'data' => new AssignmentResource($assignment->fresh()),
        ]);
    }

    /**
     * Xóa bài tập (Xóa mềm - Soft Delete).
     */
    public function destroy(Assignment $assignment): JsonResponse
    {
        $this->authorize('delete', $assignment);

        $assignment->delete();

        return response()->json([
            'message' => 'Đã chuyển bài tập vào thùng rác (xóa mềm).',
        ]);
    }

    /**
     * Bảng xếp hạng (Leaderboard) theo bài tập (hỗ trợ tìm kiếm/lọc thứ hạng qua ?q=, ?rank=, ?max_rank=, ?min_score=, ?limit=).
     */
    public function leaderboard(Request $request, Assignment $assignment, LeaderboardService $leaderboardService): JsonResponse
    {
        $this->authorize('viewLeaderboard', $assignment);

        $filters = $request->only(['q', 'rank', 'max_rank', 'min_score', 'limit']);
        $leaderboard = $leaderboardService->forAssignment($assignment, $filters);

        return response()->json([
            'assignment' => [
                'id' => $assignment->id,
                'title' => $assignment->title,
                'max_score' => $assignment->max_score,
            ],
            'leaderboard' => $leaderboard,
        ]);
    }

    /**
     * Danh sách bài tập trong thùng rác (đã xóa mềm) của Giảng viên / Admin.
     */
    public function trashed(IndexAssignmentRequest $request): JsonResponse
    {
        $user = $request->user();

        $query = Assignment::onlyTrashed()->with(['course' => fn ($q) => $q->withTrashed()]);

        if ($user->isLecturer()) {
            $query->whereHas('course', fn ($q) => $q->withTrashed()->where('user_id', $user->id));
        }

        if ($courseId = $request->validated('course_id')) {
            $query->where('course_id', (int) $courseId);
        }

        if ($languageId = $request->validated('language_id')) {
            $query->where('language_id', (int) $languageId);
        }

        if ($status = $request->validated('status')) {
            $query->where('status', $status);
        }

        if ($keyword = $request->searchKeyword()) {
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                    ->orWhere('description', 'like', "%{$keyword}%");
            });
        }

        $assignments = $query->latest('deleted_at')
            ->paginate($request->perPage(15))
            ->withQueryString();

        return AssignmentResource::collection($assignments)->response();
    }

    /**
     * Khôi phục bài tập đã xóa mềm (Giảng viên sở hữu / Admin).
     */
    public function restore(int $id): JsonResponse
    {
        $assignment = Assignment::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $assignment);

        $assignment->restore();

        return response()->json([
            'message' => 'Khôi phục bài tập thành công.',
            'data' => new AssignmentResource($assignment->fresh()),
        ]);
    }
}
