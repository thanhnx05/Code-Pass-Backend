<?php

namespace App\Policies;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\User;

class AssignmentPolicy
{
    /**
     * Xem chi tiết bài tập: Admin, giảng viên của khóa học, hoặc sinh viên đã ghi danh (chỉ bài published).
     */
    public function view(User $user, Assignment $assignment): bool
    {
        $course = $assignment->course;
        if (!$course) {
            return false;
        }

        if ($course->isManagedBy($user)) {
            return true;
        }

        return $assignment->status === 'published' && $course->isEnrolledBy($user);
    }

    /**
     * Xem bảng xếp hạng của bài tập.
     */
    public function viewLeaderboard(User $user, Assignment $assignment): bool
    {
        return $this->view($user, $assignment);
    }

    /**
     * Nộp bài để chấm trên Judge0:
     * Admin và giảng viên sở hữu khóa được phép nộp thử; sinh viên phải ghi danh vào khóa học.
     */
    public function submit(User $user, Assignment $assignment): bool
    {
        $course = $assignment->course;
        if (!$course) {
            return false;
        }

        if ($course->isManagedBy($user)) {
            return true;
        }

        return $user->isStudent() && $course->isEnrolledBy($user);
    }

    /**
     * Tạo bài tập mới trong khóa học: Chỉ Admin hoặc giảng viên sở hữu khóa học đó.
     */
    public function create(User $user, ?Course $course = null): bool
    {
        if ($course === null) {
            return $user->isAdmin() || $user->isLecturer();
        }

        return $course->isManagedBy($user);
    }

    /**
     * Cập nhật bài tập: Chỉ Admin hoặc giảng viên sở hữu khóa học.
     */
    public function update(User $user, Assignment $assignment): bool
    {
        return $assignment->course?->isManagedBy($user) ?? false;
    }

    /**
     * Xóa bài tập: Chỉ Admin hoặc giảng viên sở hữu khóa học.
     */
    public function delete(User $user, Assignment $assignment): bool
    {
        return $assignment->course?->isManagedBy($user) ?? false;
    }

    /**
     * Khôi phục bài tập đã xóa mềm: Chỉ Admin hoặc giảng viên sở hữu khóa học.
     */
    public function restore(User $user, Assignment $assignment): bool
    {
        return $assignment->course()->withTrashed()->first()?->isManagedBy($user) ?? false;
    }
}
