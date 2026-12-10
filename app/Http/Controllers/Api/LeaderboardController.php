<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Course;
use App\Services\LeaderboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeaderboardController extends Controller
{
    /**
     * Bảng xếp hạng tổng hợp theo lớp học (hỗ trợ tìm kiếm/lọc thứ hạng qua ?q=, ?rank=, ?max_rank=, ?min_score=, ?limit=).
     */
    public function course(Request $request, Course $course, LeaderboardService $leaderboardService): JsonResponse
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
     * Bảng xếp hạng (Leaderboard) theo bài tập (hỗ trợ tìm kiếm/lọc thứ hạng qua ?q=, ?rank=, ?max_rank=, ?min_score=, ?limit=).
     */
    public function assignment(Request $request, Assignment $assignment, LeaderboardService $leaderboardService): JsonResponse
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
}
