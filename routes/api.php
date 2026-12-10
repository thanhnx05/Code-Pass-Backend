<?php

use App\Http\Controllers\Api\Admin\Judge0SystemController;
use App\Http\Controllers\Api\Admin\StatsController;
use App\Http\Controllers\Api\Admin\UserController;
use App\Http\Controllers\Api\AssignmentController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CourseController;
use App\Http\Controllers\Api\Judge0Controller;
use App\Http\Controllers\Api\SubmissionController;
use App\Http\Controllers\Api\TestCaseController;
use App\Http\Controllers\Api\UploadController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - CodePass
|--------------------------------------------------------------------------
|
| Hệ thống RESTful API cho ứng dụng nộp và chấm mã nguồn tự động CodePass.
|
*/

// =========================================================================
// 1. NHÓM PUBLIC (Không yêu cầu đăng nhập - có giới hạn tốc độ)
// =========================================================================
Route::prefix('auth')->middleware('throttle:10,1')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);
});

// =========================================================================
// 2. NHÓM BẢO VỆ (Yêu cầu Bearer Token & tài khoản đang hoạt động)
// =========================================================================
Route::middleware(['auth:sanctum', 'active'])->group(function () {

    // --- Xác thực & Hồ sơ cá nhân ---
    Route::prefix('auth')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::match(['put', 'patch'], '/me', [AuthController::class, 'updateProfile']);
        Route::put('/password', [AuthController::class, 'changePassword']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });

    // --- Upload tập tin (2 bước: local / Cloudinary) ---
    Route::prefix('uploads')->middleware('throttle:30,1')->group(function () {
        Route::post('/single', [UploadController::class, 'uploadSingle']);
        Route::post('/multiple', [UploadController::class, 'uploadMultiple']);
    });

    // --- Thông tin metadata Judge0 (Ngôn ngữ & Trạng thái) ---
    Route::prefix('judge0')->group(function () {
        Route::get('/languages', [Judge0Controller::class, 'languages']);
        Route::get('/statuses', [Judge0Controller::class, 'statuses']);
    });

    // --- Quản lý Khóa học (Courses) ---
    Route::prefix('courses')->group(function () {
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
        Route::get('/{course}/leaderboard', [CourseController::class, 'leaderboard']);
    });

    // --- Quản lý Bài tập (Assignments) ---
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
        Route::get('/{assignment}/leaderboard', [AssignmentController::class, 'leaderboard']);
    });

    // --- Quản lý Bộ kiểm thử (Test Cases) ---
    Route::apiResource('assignments.test-cases', TestCaseController::class)
        ->shallow()
        ->parameters(['test-cases' => 'testCase'])
        ->middleware('role:lecturer,admin');

    // --- Nộp bài & Theo dõi kết quả chấm (Submissions) ---
    Route::post('/assignments/{assignment}/submit', [SubmissionController::class, 'submit'])
        ->middleware('throttle:20,1');

    Route::prefix('submissions')->group(function () {
        Route::get('/', [SubmissionController::class, 'index']);
        Route::get('/{submission}', [SubmissionController::class, 'show']);
        Route::get('/{submission}/status', [SubmissionController::class, 'status']);
    });

    // --- Quản trị hệ thống (Chỉ dành cho Admin) ---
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
