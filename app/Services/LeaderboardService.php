<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Collection;

class LeaderboardService
{
    /**
     * Bảng xếp hạng theo bài tập (có đánh số hạng và hỗ trợ tìm kiếm/lọc thứ hạng).
     *
     * @param  array<string, mixed>  $filters
     * @return array<int, array<string, mixed>>
     */
    public function forAssignment(Assignment $assignment, array $filters = []): array
    {
        $rows = Submission::where('assignment_id', $assignment->id)
            ->whereHas('user.role', fn ($q) => $q->where('name', 'student'))
            ->select('user_id')
            ->selectRaw('MAX(total_score) as max_score, MIN(submitted_at) as earliest_time, COUNT(*) as submissions_count')
            ->groupBy('user_id')
            ->orderByDesc('max_score')
            ->orderBy('earliest_time')
            ->orderBy('user_id')
            ->with('user:id,name,student_id,avatar')
            ->get();

        $ranked = [];
        foreach ($rows->values() as $index => $row) {
            $ranked[] = [
                'rank' => $index + 1,
                'user_id' => $row->user_id,
                'max_score' => (int) $row->max_score,
                'submissions_count' => (int) $row->submissions_count,
                'earliest_time' => $row->earliest_time,
                'user' => $this->formatUser($row->user),
            ];
        }

        return $this->applyFilters($ranked, $filters, 'max_score');
    }

    /**
     * Bảng xếp hạng tổng hợp theo lớp học (tính tổng điểm cao nhất của mỗi bài tập trong khóa).
     *
     * @param  array<string, mixed>  $filters
     * @return array{meta: array<string, mixed>, leaderboard: array<int, array<string, mixed>>}
     */
    public function forCourse(Course $course, array $filters = []): array
    {
        $assignments = $course->assignments()
            ->whereIn('status', ['published', 'closed'])
            ->get(['id', 'title', 'max_score']);

        $assignmentIds = $assignments->pluck('id');
        $maxTotalScore = (int) $assignments->sum('max_score');

        $enrolledStudents = $course->students()
            ->whereHas('role', fn ($q) => $q->where('name', 'student'))
            ->get(['users.id', 'users.name', 'users.student_id', 'users.avatar'])
            ->keyBy('id');

        $perAssignmentBest = $assignmentIds->isEmpty()
            ? collect()
            : Submission::whereIn('assignment_id', $assignmentIds)
                ->whereHas('user.role', fn ($q) => $q->where('name', 'student'))
                ->select('user_id', 'assignment_id')
                ->selectRaw('MAX(total_score) as best_score, MIN(submitted_at) as first_submitted_at, COUNT(*) as attempts_count')
                ->groupBy('user_id', 'assignment_id')
                ->get();

        // Bổ sung cả sinh viên có bài nộp nếu chưa nằm trong collection enrolled
        $submitterIds = $perAssignmentBest->pluck('user_id')->unique()->diff($enrolledStudents->keys());
        if ($submitterIds->isNotEmpty()) {
            $extraUsers = User::whereIn('id', $submitterIds)
                ->get(['id', 'name', 'student_id', 'avatar'])
                ->keyBy('id');
            $enrolledStudents = $enrolledStudents->union($extraUsers);
        }

        $groupedByUser = $perAssignmentBest->groupBy('user_id');

        $entries = [];
        foreach ($enrolledStudents as $userId => $student) {
            /** @var Collection<int, Submission> $userRows */
            $userRows = $groupedByUser->get($userId, collect());

            $totalScore = (int) $userRows->sum('best_score');
            $assignmentsAttempted = $userRows->count();
            $totalSubmissions = (int) $userRows->sum('attempts_count');
            $earliestTime = $userRows->isNotEmpty()
                ? $userRows->min('first_submitted_at')
                : null;

            $entries[] = [
                'user_id' => (int) $userId,
                'total_score' => $totalScore,
                'assignments_completed' => $assignmentsAttempted,
                'total_submissions' => $totalSubmissions,
                'earliest_time' => $earliestTime,
                'user' => $this->formatUser($student),
            ];
        }

        usort($entries, function (array $a, array $b): int {
            if ($a['total_score'] !== $b['total_score']) {
                return $b['total_score'] <=> $a['total_score'];
            }
            if ($a['assignments_completed'] !== $b['assignments_completed']) {
                return $b['assignments_completed'] <=> $a['assignments_completed'];
            }
            if ($a['earliest_time'] !== $b['earliest_time']) {
                if ($a['earliest_time'] === null) {
                    return 1;
                }
                if ($b['earliest_time'] === null) {
                    return -1;
                }
                return strcmp((string) $a['earliest_time'], (string) $b['earliest_time']);
            }

            return $a['user_id'] <=> $b['user_id'];
        });

        $ranked = [];
        foreach ($entries as $idx => $entry) {
            $ranked[] = array_merge(['rank' => $idx + 1], $entry);
        }

        return [
            'meta' => [
                'course_id' => $course->id,
                'course_name' => $course->name,
                'course_code' => $course->code,
                'assignments_count' => $assignments->count(),
                'max_total_score' => $maxTotalScore,
                'total_ranked_students' => count($ranked),
            ],
            'leaderboard' => $this->applyFilters($ranked, $filters, 'total_score'),
        ];
    }

    /**
     * Lọc kết quả bảng xếp hạng theo từ khóa (tên/MSSV), hạng cụ thể, top N, điểm tối thiểu (giữ nguyên rank gốc).
     *
     * @param  array<int, array<string, mixed>>  $ranked
     * @param  array<string, mixed>  $filters
     * @return array<int, array<string, mixed>>
     */
    private function applyFilters(array $ranked, array $filters, string $scoreKey): array
    {
        $keyword = isset($filters['q']) ? mb_strtolower(trim((string) $filters['q'])) : '';
        $exactRank = isset($filters['rank']) && $filters['rank'] !== '' ? (int) $filters['rank'] : null;
        $maxRank = isset($filters['max_rank']) && $filters['max_rank'] !== '' ? (int) $filters['max_rank'] : null;
        $minScore = isset($filters['min_score']) && $filters['min_score'] !== '' ? (int) $filters['min_score'] : null;
        $limit = isset($filters['limit']) && $filters['limit'] !== '' ? max(1, (int) $filters['limit']) : null;

        $filtered = array_filter($ranked, function (array $item) use ($keyword, $exactRank, $maxRank, $minScore, $scoreKey): bool {
            if ($exactRank !== null && $item['rank'] !== $exactRank) {
                return false;
            }

            if ($maxRank !== null && $item['rank'] > $maxRank) {
                return false;
            }

            if ($minScore !== null && $item[$scoreKey] < $minScore) {
                return false;
            }

            if ($keyword !== '') {
                $name = mb_strtolower((string) ($item['user']['name'] ?? ''));
                $studentId = mb_strtolower((string) ($item['user']['student_id'] ?? ''));
                if (!str_contains($name, $keyword) && !str_contains($studentId, $keyword)) {
                    return false;
                }
            }

            return true;
        });

        $result = array_values($filtered);

        if ($limit !== null) {
            $result = array_slice($result, 0, $limit);
        }

        return $result;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function formatUser(?User $user): ?array
    {
        if (!$user) {
            return null;
        }

        return [
            'id' => $user->id,
            'name' => $user->name,
            'student_id' => $user->student_id,
            'avatar' => $user->avatar,
        ];
    }
}
