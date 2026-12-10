<?php

use App\Http\Controllers\Api\Admin\Judge0SystemController;
use App\Http\Controllers\Api\Admin\StatsController;
use App\Http\Controllers\Api\Admin\UserController;
use App\Http\Controllers\Api\LeaderboardController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Module 5: Quản trị hệ thống (Admin), Thống kê, Cấu hình Judge0 & Leaderboard
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::get('/courses/{course}/leaderboard', [LeaderboardController::class, 'course']);
    Route::get('/assignments/{assignment}/leaderboard', [LeaderboardController::class, 'assignment']);

    Route::prefix('admin')->middleware('role:admin')->group(function () {
        Route::get('/users', [UserController::class, 'index']);
        Route::patch('/users/{user}/role', [UserController::class, 'updateRole']);
        Route::patch('/users/{user}/lock', [UserController::class, 'lock']);
        Route::patch('/users/{user}/unlock', [UserController::class, 'unlock']);

        Route::get('/stats', [StatsController::class, 'index']);
        Route::get('/stats/daily', [StatsController::class, 'dailyReport']);

        Route::get('/judge0/monitor', [Judge0SystemController::class, 'monitor']);
        Route::get('/judge0/config', [Judge0SystemController::class, 'showConfig']);
        Route::put('/judge0/config', [Judge0SystemController::class, 'updateConfig']);
    });
});
