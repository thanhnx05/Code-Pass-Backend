<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionResult extends Model
{
    use HasFactory;

    protected $fillable = [
        'submission_id',
        'test_case_id',
        'judge0_token',
        'stdout',
        'stderr',
        'compile_output',
        'message',
        'time',
        'memory',
        'status_id',
        'status_description',
        'score',
        'passed',
    ];

    protected function casts(): array
    {
        return [
            'time' => 'float',
            'memory' => 'integer',
            'status_id' => 'integer',
            'score' => 'integer',
            'passed' => 'boolean',
        ];
    }

    /**
     * Submission this result belongs to.
     */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    /**
     * TestCase this result is for.
     */
    public function testCase(): BelongsTo
    {
        return $this->belongsTo(TestCase::class);
    }
}
