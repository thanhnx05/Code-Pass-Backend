<?php

namespace App\Policies;

use App\Models\Assignment;
use App\Models\TestCase;
use App\Models\User;

class TestCasePolicy
{
    /**
     * Xem danh sách toàn bộ test case của bài tập: Chỉ Admin hoặc giảng viên sở hữu khóa học.
     */
    public function viewAny(User $user, Assignment $assignment): bool
    {
        return $assignment->course?->isManagedBy($user) ?? false;
    }

    /**
     * Xem chi tiết test case: Chỉ Admin hoặc giảng viên sở hữu khóa học.
     */
    public function view(User $user, TestCase $testCase): bool
    {
        return $testCase->assignment?->course?->isManagedBy($user) ?? false;
    }

    /**
     * Tạo test case cho bài tập: Chỉ Admin hoặc giảng viên sở hữu khóa học.
     */
    public function create(User $user, Assignment $assignment): bool
    {
        return $assignment->course?->isManagedBy($user) ?? false;
    }

    /**
     * Cập nhật test case: Chỉ Admin hoặc giảng viên sở hữu khóa học.
     */
    public function update(User $user, TestCase $testCase): bool
    {
        return $testCase->assignment?->course?->isManagedBy($user) ?? false;
    }

    /**
     * Xóa test case: Chỉ Admin hoặc giảng viên sở hữu khóa học.
     */
    public function delete(User $user, TestCase $testCase): bool
    {
        return $testCase->assignment?->course?->isManagedBy($user) ?? false;
    }
}
