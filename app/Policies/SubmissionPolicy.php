<?php

namespace App\Policies;

use App\Models\Submission;
use App\Models\User;

class SubmissionPolicy
{
    /**
     * Xem chi tiết bài nộp: Admin, giảng viên quản lý khóa học chứa bài tập, hoặc chủ bài nộp.
     */
    public function view(User $user, Submission $submission): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($submission->user_id === $user->id) {
            return true;
        }

        return $submission->assignment?->course?->isManagedBy($user) ?? false;
    }

    /**
     * Kiểm tra trạng thái chấm bài (polling).
     */
    public function status(User $user, Submission $submission): bool
    {
        return $this->view($user, $submission);
    }
}
