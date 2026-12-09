<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Course extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'name',
        'code',
        'description',
        'semester',
        'status',
    ];

    /**
     * Lecturer who created the course.
     */
    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Students enrolled in the course.
     */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'course_user')
            ->withPivot('enrolled_at')
            ->withTimestamps();
    }

    /**
     * Assignments of this course.
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    /**
     * Invitations for this course.
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(CourseInvitation::class);
    }

    /**
     * Check if the given user owns or administers this course.
     */
    public function isManagedBy(User $user): bool
    {
        return $user->isAdmin() || ($user->isLecturer() && $this->user_id === $user->id);
    }

    /**
     * Check if the given user is enrolled in this course.
     */
    public function isEnrolledBy(User $user): bool
    {
        return $this->students()->where('users.id', $user->id)->exists();
    }
}
