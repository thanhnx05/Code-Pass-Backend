<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Assignment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'course_id',
        'title',
        'description',
        'language_id',
        'language_name',
        'max_score',
        'time_limit',
        'memory_limit',
        'max_submissions',
        'start_time',
        'end_time',
        'status',
        'plagiarism_check',
    ];

    protected function casts(): array
    {
        return [
            'start_time' => 'datetime',
            'end_time' => 'datetime',
            'plagiarism_check' => 'boolean',
        ];
    }

    /**
     * Course this assignment belongs to.
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * Test cases of this assignment.
     */
    public function testCases(): HasMany
    {
        return $this->hasMany(TestCase::class)->orderBy('order');
    }

    /**
     * Submissions for this assignment.
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }

    /**
     * Check if assignment is currently open.
     */
    public function isOpen(): bool
    {
        $now = now();
        return $this->status === 'published' &&
            $this->start_time <= $now &&
            $this->end_time >= $now;
    }
}
