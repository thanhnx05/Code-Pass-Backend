<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;

class CoursePolicy
{
    /**
     * Xem chi tiết khóa học: Admin, giảng viên sở hữu khóa, hoặc sinh viên đã ghi danh.
     */
    public function view(User $user, Course $course): bool
    {
        return $course->isManagedBy($user) || $course->isEnrolledBy($user);
    }

    /**
     * Xem bảng xếp hạng của khóa học.
     */
    public function viewLeaderboard(User $user, Course $course): bool
    {
        return $this->view($user, $course);
    }

    /**
     * Tạo khóa học mới: Chỉ giảng viên hoặc Admin.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isLecturer();
    }

    /**
     * Cập nhật khóa học: Chỉ Admin hoặc giảng viên sở hữu khóa.
     */
    public function update(User $user, Course $course): bool
    {
        return $course->isManagedBy($user);
    }

    /**
     * Xóa khóa học: Chỉ Admin hoặc giảng viên sở hữu khóa.
     */
    public function delete(User $user, Course $course): bool
    {
        return $course->isManagedBy($user);
    }

    /**
     * Tạo mã mời tham gia khóa học: Chỉ Admin hoặc giảng viên sở hữu khóa.
     */
    public function generateInvitation(User $user, Course $course): bool
    {
        return $course->isManagedBy($user);
    }

    /**
     * Quản lý danh sách sinh viên trong khóa học (gỡ sinh viên khỏi lớp): Chỉ Admin hoặc giảng viên sở hữu khóa.
     */
    public function manageStudents(User $user, Course $course): bool
    {
        return $course->isManagedBy($user);
    }

    /**
     * Khôi phục khóa học đã xóa mềm: Chỉ Admin hoặc giảng viên sở hữu khóa.
     */
    public function restore(User $user, Course $course): bool
    {
        return $course->isManagedBy($user);
    }
}
