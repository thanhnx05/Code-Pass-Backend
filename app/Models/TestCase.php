<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TestCase extends Model
{
    use HasFactory;

    protected $fillable = [
        'assignment_id',
        'input',
        'expected_output',
        'score',
        'is_sample',
        'order',
    ];

    protected function casts(): array
    {
        return [
            'is_sample' => 'boolean',
            'score' => 'integer',
            'order' => 'integer',
        ];
    }

    /**
     * Assignment this test case belongs to.
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    /**
     * Submission results for this test case.
     */
    public function submissionResults(): HasMany
    {
        return $this->hasMany(SubmissionResult::class);
    }
}
