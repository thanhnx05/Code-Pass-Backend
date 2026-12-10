<?php

use App\Http\Controllers\Api\CourseController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Module 2: Quản lý Khóa học, Mã mời, Sinh viên lớp & Thùng rác khóa học
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum', 'active'])->prefix('courses')->group(function () {
    Route::get('/', [CourseController::class, 'index']);
    Route::post('/join', [CourseController::class, 'joinByCode'])
        ->middleware('role:student');

    Route::middleware('role:lecturer,admin')->group(function () {
        Route::get('/trashed', [CourseController::class, 'trashed']);
        Route::post('/{id}/restore', [CourseController::class, 'restore'])->whereNumber('id');
        Route::post('/', [CourseController::class, 'store']);
        Route::put('/{course}', [CourseController::class, 'update']);
        Route::delete('/{course}', [CourseController::class, 'destroy']);
        Route::delete('/{course}/students/{user}', [CourseController::class, 'removeStudent']);
        Route::get('/{course}/invitations', [CourseController::class, 'invitations']);
        Route::post('/{course}/invitations', [CourseController::class, 'generateInvitation']);
        Route::patch('/{course}/invitations/{invitation}/deactivate', [CourseController::class, 'deactivateInvitation']);
    });

    Route::get('/{course}', [CourseController::class, 'show']);
    Route::get('/{course}/students', [CourseController::class, 'students']);
});
