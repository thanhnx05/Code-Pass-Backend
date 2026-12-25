<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Course\GenerateInvitationRequest;
use App\Http\Requests\Course\IndexCourseInvitationRequest;
use App\Http\Requests\Course\IndexCourseRequest;
use App\Http\Requests\Course\IndexCourseStudentRequest;
use App\Http\Requests\Course\JoinCourseRequest;
use App\Http\Requests\Course\StoreCourseRequest;
use App\Http\Requests\Course\UpdateCourseRequest;
use App\Http\Resources\CourseInvitationResource;
use App\Http\Resources\CourseResource;
use App\Http\Resources\UserResource;
use App\Models\Course;
use App\Models\CourseInvitation;
use App\Models\User;
use App\Services\LeaderboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class CourseController extends Controller
{
    /**
     * Danh sách khóa học theo vai trò (hỗ trợ phân trang và tìm kiếm/lọc qua ?q=, ?status=, ?semester=, ?page=, ?per_page=).
     */
    public function index(IndexCourseRequest $request): JsonResponse
    {
        $user = $request->user();

        if ($user->isStudent()) {
            $query = $user->enrolledCourses()->with('lecturer');
        } elseif ($user->isLecturer()) {
            $query = $user->createdCourses()->withCount('students');
        } else {
            $query = Course::with('lecturer')->withCount('students');
        }

        if ($status = $request->validated('status')) {
            $query->where('courses.status', $status);
        }

        if ($semester = $request->validated('semester')) {
            $query->where('courses.semester', $semester);
        }

        if ($keyword = $request->searchKeyword()) {
            $query->where(function ($q) use ($keyword) {
                $q->where('courses.name', 'like', "%{$keyword}%")
                    ->orWhere('courses.code', 'like', "%{$keyword}%")
                    ->orWhere('courses.description', 'like', "%{$keyword}%");
            });
        }

        $courses = $query->latest('courses.created_at')
            ->paginate($request->perPage(15))
            ->withQueryString();

        return CourseResource::collection($courses)->response();
    }

    /**
     * Chi tiết khóa học (ẩn bài tập nháp/đã đóng với sinh viên).
     */
    public function show(Request $request, Course $course): JsonResponse
    {
        $this->authorize('view', $course);

        $course->load([
            'lecturer',
            'assignments' => function ($query) use ($request) {
                if ($request->user()->isStudent()) {
                    $query->where('status', 'published');
                }
            },
        ]);

        return response()->json([
            'data' => new CourseResource($course),
        ]);
    }

    /**
     * Tạo khóa học mới (Giảng viên / Admin).
     */
    public function store(StoreCourseRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        $ownerId = ($user->isAdmin() && !empty($validated['lecturer_id']))
            ? (int) $validated['lecturer_id']
            : $user->id;

        $course = Course::create([
            'user_id' => $ownerId,
            'name' => $validated['name'],
            'code' => strtoupper($validated['code']),
            'description' => $validated['description'] ?? null,
            'semester' => $validated['semester'],
            'status' => 'active',
        ]);

        return response()->json([
            'message' => 'Tạo khóa học thành công.',
            'data' => new CourseResource($course->load('lecturer')),
        ], Response::HTTP_CREATED);
    }

    /**
     * Cập nhật thông tin khóa học.
     */
    public function update(UpdateCourseRequest $request, Course $course): JsonResponse
    {
        $validated = $request->validated();

        if (isset($validated['code'])) {
            $validated['code'] = strtoupper($validated['code']);
        }

        if ($request->user()->isAdmin() && !empty($validated['lecturer_id'])) {
            $validated['user_id'] = (int) $validated['lecturer_id'];
        }

        unset($validated['lecturer_id']);

        $course->update($validated);

        return response()->json([
            'message' => 'Cập nhật khóa học thành công.',
            'data' => new CourseResource($course->fresh('lecturer')),
        ]);
    }

    /**
     * Xóa khóa học (Xóa mềm - Soft Delete).
     */
    public function destroy(Course $course): JsonResponse
    {
        $this->authorize('delete', $course);

        $course->delete();

        return response()->json([
            'message' => 'Đã chuyển khóa học vào thùng rác (xóa mềm).',
        ]);
    }

    /**
     * Sinh viên tham gia khóa học bằng mã mời.
     */
    public function joinByCode(JoinCourseRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $invitation = CourseInvitation::where('code', $validated['code'])->first();

        if (!$invitation || !$invitation->isValid()) {
            return response()->json([
                'message' => 'Mã mời không tồn tại, đã hết hạn hoặc hết số lượt sử dụng.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $course = $invitation->course;
        if (!$course) {
            return response()->json([
                'message' => 'Khóa học gắn với mã mời không còn tồn tại.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($course->status === 'archived') {
            return response()->json([
                'message' => 'Khóa học này đã được lưu trữ, không thể tham gia bằng mã mời.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $user = $request->user();

        if ($user->enrolledCourses()->where('course_id', $invitation->course_id)->exists()) {
            return response()->json([
                'message' => 'Bạn đã là thành viên của khóa học này.',
            ], Response::HTTP_CONFLICT);
        }

        $user->enrolledCourses()->attach($invitation->course_id, ['enrolled_at' => now()]);
        $invitation->increment('uses_count');

        return response()->json([
            'message' => 'Tham gia khóa học thành công!',
            'course' => new CourseResource($invitation->course),
        ]);
    }

    /**
     * Giảng viên tạo mã mời mới cho khóa học.
     */
    public function generateInvitation(GenerateInvitationRequest $request, Course $course): JsonResponse
    {
        if ($course->status === 'archived') {
            return response()->json([
                'message' => 'Khóa học này đã được lưu trữ, không thể tạo mã mời mới.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $validated = $request->validated();

        $invitation = CourseInvitation::create([
            'course_id' => $course->id,
            'code' => strtoupper(Str::random(8)),
            'max_uses' => $validated['max_uses'] ?? null,
            'expires_at' => $validated['expires_at'] ?? null,
            'is_active' => true,
        ]);

        return response()->json([
            'message' => 'Tạo mã mời tham gia lớp học thành công.',
            'data' => new CourseInvitationResource($invitation),
        ], Response::HTTP_CREATED);
    }

    /**
     * Bảng xếp hạng tổng hợp theo lớp học (hỗ trợ tìm kiếm/lọc thứ hạng qua ?q=, ?rank=, ?max_rank=, ?min_score=, ?limit=).
     */
    public function leaderboard(Request $request, Course $course, LeaderboardService $leaderboardService): JsonResponse
    {
        $this->authorize('viewLeaderboard', $course);

        $filters = $request->only(['q', 'rank', 'max_rank', 'min_score', 'limit']);
        $report = $leaderboardService->forCourse($course, $filters);

        return response()->json([
            'course' => $report['meta'],
            'leaderboard' => $report['leaderboard'],
        ]);
    }

    /**
     * Danh sách sinh viên đã tham gia khóa học (hỗ trợ phân trang & tìm kiếm ?q=).
     */
    public function students(IndexCourseStudentRequest $request, Course $course): JsonResponse
    {
        $query = $course->students()->with('role');

        if ($keyword = $request->searchKeyword()) {
            $query->where(function ($q) use ($keyword) {
                $q->where('users.name', 'like', "%{$keyword}%")
                    ->orWhere('users.email', 'like', "%{$keyword}%")
                    ->orWhere('users.student_id', 'like', "%{$keyword}%");
            });
        }

        $students = $query->orderByDesc('course_user.enrolled_at')
            ->paginate($request->perPage(20))
            ->withQueryString();

        return UserResource::collection($students)->response();
    }

    /**
     * Gỡ một sinh viên ra khỏi khóa học (Giảng viên sở hữu / Admin).
     */
    public function removeStudent(Course $course, User $user): JsonResponse
    {
        $this->authorize('manageStudents', $course);

        if (!$course->students()->where('users.id', $user->id)->exists()) {
            return response()->json([
                'message' => 'Sinh viên này hiện không có trong khóa học.',
            ], Response::HTTP_NOT_FOUND);
        }

        $course->students()->detach($user->id);

        return response()->json([
            'message' => 'Đã xóa sinh viên khỏi khóa học thành công.',
        ]);
    }

    /**
     * Danh sách mã mời của khóa học (Giảng viên sở hữu / Admin, có phân trang & filter).
     */
    public function invitations(IndexCourseInvitationRequest $request, Course $course): JsonResponse
    {
        $query = $course->invitations();

        $isActive = $request->validated('is_active');
        if ($isActive !== null) {
            $query->where('is_active', (bool) $isActive);
        }

        if ($keyword = $request->searchKeyword()) {
            $query->where('code', 'like', "%{$keyword}%");
        }

        $invitations = $query->latest()
            ->paginate($request->perPage(20))
            ->withQueryString();

        return CourseInvitationResource::collection($invitations)->response();
    }

    /**
     * Vô hiệu hóa một mã mời tham gia khóa học (Giảng viên sở hữu / Admin).
     */
    public function deactivateInvitation(Course $course, CourseInvitation $invitation): JsonResponse
    {
        $this->authorize('generateInvitation', $course);

        if ($invitation->course_id !== $course->id) {
            return response()->json([
                'message' => 'Mã mời không thuộc khóa học này.',
            ], Response::HTTP_NOT_FOUND);
        }

        $invitation->update(['is_active' => false]);

        return response()->json([
            'message' => 'Đã vô hiệu hóa mã mời thành công.',
            'data' => new CourseInvitationResource($invitation->fresh()),
        ]);
    }

    /**
     * Danh sách khóa học trong thùng rác (đã xóa mềm) của Giảng viên / Admin.
     */
    public function trashed(IndexCourseRequest $request): JsonResponse
    {
        $user = $request->user();

        $query = Course::onlyTrashed()->with('lecturer')->withCount('students');
        if ($user->isLecturer()) {
            $query->where('user_id', $user->id);
        }

        if ($status = $request->validated('status')) {
            $query->where('status', $status);
        }

        if ($semester = $request->validated('semester')) {
            $query->where('semester', $semester);
        }

        if ($keyword = $request->searchKeyword()) {
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('code', 'like', "%{$keyword}%")
                    ->orWhere('description', 'like', "%{$keyword}%");
            });
        }

        $courses = $query->latest('deleted_at')
            ->paginate($request->perPage(15))
            ->withQueryString();

        return CourseResource::collection($courses)->response();
    }

    /**
     * Khôi phục khóa học đã xóa mềm (Giảng viên sở hữu / Admin).
     */
    public function restore(int $id): JsonResponse
    {
        $course = Course::onlyTrashed()->findOrFail($id);
        $this->authorize('restore', $course);

        $course->restore();

        return response()->json([
            'message' => 'Khôi phục khóa học thành công.',
            'data' => new CourseResource($course->fresh()),
        ]);
    }
}
