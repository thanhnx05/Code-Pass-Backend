<?php

use App\Http\Controllers\Api\AssignmentController;
use App\Http\Controllers\Api\TestCaseController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Module 3: Quản lý Bài tập, Thùng rác bài tập & Bộ Test Case
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::prefix('assignments')->group(function () {
        Route::get('/', [AssignmentController::class, 'index']);

        Route::middleware('role:lecturer,admin')->group(function () {
            Route::get('/trashed', [AssignmentController::class, 'trashed']);
            Route::post('/{id}/restore', [AssignmentController::class, 'restore'])->whereNumber('id');
            Route::post('/', [AssignmentController::class, 'store']);
            Route::put('/{assignment}', [AssignmentController::class, 'update']);
            Route::delete('/{assignment}', [AssignmentController::class, 'destroy']);
        });

        Route::get('/{assignment}', [AssignmentController::class, 'show']);
    });

    Route::apiResource('assignments.test-cases', TestCaseController::class)
        ->shallow()
        ->parameters(['test-cases' => 'testCase'])
        ->middleware('role:lecturer,admin');
});
