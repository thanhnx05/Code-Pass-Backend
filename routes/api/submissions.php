<?php

use App\Http\Controllers\Api\Judge0Controller;
use App\Http\Controllers\Api\SubmissionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Module 4: Nộp mã nguồn, Chấm tự động Judge0 & Theo dõi bài nộp
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::prefix('judge0')->group(function () {
        Route::get('/languages', [Judge0Controller::class, 'languages']);
        Route::get('/statuses', [Judge0Controller::class, 'statuses']);
    });

    Route::post('/assignments/{assignment}/submit', [SubmissionController::class, 'submit'])
        ->middleware('throttle:20,1');

    Route::prefix('submissions')->group(function () {
        Route::get('/', [SubmissionController::class, 'index']);
        Route::get('/{submission}', [SubmissionController::class, 'show']);
        Route::get('/{submission}/status', [SubmissionController::class, 'status']);
    });
});
