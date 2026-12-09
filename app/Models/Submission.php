<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Submission extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'assignment_id',
        'source_code',
        'language_id',
        'total_score',
        'passed_count',
        'total_count',
        'overall_status',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'total_score' => 'integer',
            'passed_count' => 'integer',
            'total_count' => 'integer',
            'submitted_at' => 'datetime',
        ];
    }

    /**
     * User (student) who submitted.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Assignment for this submission.
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    /**
     * Detailed results for each test case.
     */
    public function results(): HasMany
    {
        return $this->hasMany(SubmissionResult::class);
    }
}
