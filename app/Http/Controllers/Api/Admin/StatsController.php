<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DailyReportRequest;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Submission;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\JsonResponse;

class StatsController extends Controller
{
    /**
     * Thống kê tổng quan hệ thống.
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'total_users' => User::count(),
            'total_lecturers' => User::whereHas('role', fn ($q) => $q->where('name', 'lecturer'))->count(),
            'total_students' => User::whereHas('role', fn ($q) => $q->where('name', 'student'))->count(),
            'total_courses' => Course::count(),
            'total_assignments' => Assignment::count(),
            'total_submissions' => Submission::count(),
        ]);
    }

    /**
     * Báo cáo biểu đồ tần suất tạo bài tập và nộp bài theo từng ngày.
     * Hỗ trợ ?days=14 (1..90) hoặc ?from=YYYY-MM-DD&to=YYYY-MM-DD.
     */
    public function dailyReport(DailyReportRequest $request): JsonResponse
    {
        $validated = $request->validated();

        if (isset($validated['from']) || isset($validated['to'])) {
            $endDate = isset($validated['to'])
                ? Carbon::createFromFormat('Y-m-d', $validated['to'])->endOfDay()
                : now()->endOfDay();
            $startDate = isset($validated['from'])
                ? Carbon::createFromFormat('Y-m-d', $validated['from'])->startOfDay()
                : $endDate->copy()->subDays(13)->startOfDay();

            if ($startDate->diffInDays($endDate) >= 90) {
                $startDate = $endDate->copy()->subDays(89)->startOfDay();
            }
        } else {
            $days = (int) ($validated['days'] ?? 14);
            $endDate = now()->endOfDay();
            $startDate = now()->subDays($days - 1)->startOfDay();
        }

        $assignmentsByDay = Assignment::whereBetween('created_at', [$startDate, $endDate])
            ->get(['created_at'])
            ->groupBy(fn (Assignment $a) => $a->created_at->format('Y-m-d'))
            ->map->count();

        $submissionsInWindow = Submission::whereBetween('submitted_at', [$startDate, $endDate])
            ->get(['submitted_at', 'overall_status']);

        $submissionsByDay = $submissionsInWindow
            ->groupBy(fn (Submission $s) => $s->submitted_at->format('Y-m-d'));

        $series = [];
        $totalAssignments = 0;
        $totalSubmissions = 0;
        $totalAccepted = 0;

        foreach (CarbonPeriod::create($startDate->copy()->startOfDay(), '1 day', $endDate->copy()->startOfDay()) as $day) {
            $dateKey = $day->format('Y-m-d');
            $assignmentsCount = (int) ($assignmentsByDay[$dateKey] ?? 0);
            $daySubs = $submissionsByDay->get($dateKey, collect());
            $submissionsCount = $daySubs->count();
            $acceptedCount = $daySubs->where('overall_status', 'accepted')->count();

            $totalAssignments += $assignmentsCount;
            $totalSubmissions += $submissionsCount;
            $totalAccepted += $acceptedCount;

            $series[] = [
                'date' => $dateKey,
                'assignments_created' => $assignmentsCount,
                'submissions_count' => $submissionsCount,
                'accepted_submissions_count' => $acceptedCount,
            ];
        }

        $dayCount = max(1, count($series));

        return response()->json([
            'summary' => [
                'from' => $startDate->toDateString(),
                'to' => $endDate->toDateString(),
                'days' => count($series),
                'total_assignments' => $totalAssignments,
                'total_submissions' => $totalSubmissions,
                'total_accepted_submissions' => $totalAccepted,
                'avg_assignments_per_day' => round($totalAssignments / $dayCount, 2),
                'avg_submissions_per_day' => round($totalSubmissions / $dayCount, 2),
            ],
            'chart_data' => $series,
        ]);
    }
}
