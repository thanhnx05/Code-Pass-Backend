<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateJudge0ConfigRequest;
use App\Models\SystemSetting;
use App\Services\Judge0Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class Judge0SystemController extends Controller
{
    /**
     * Giám sát trạng thái Server Judge0 (Online, Latency, CPU, RAM, Workers & Hàng đợi Laravel).
     */
    public function monitor(Judge0Service $judge0Service): JsonResponse
    {
        $report = $judge0Service->getMonitorReport();

        $pendingJobs = 0;
        $failedJobs = 0;
        try {
            $pendingJobs = DB::table('jobs')->count();
            $failedJobs = DB::table('failed_jobs')->count();
        } catch (Throwable) {
            // Bỏ qua nếu môi trường test không bật bảng queue
        }

        $report['laravel_queue'] = [
            'connection' => config('queue.default'),
            'pending_jobs' => $pendingJobs,
            'failed_jobs' => $failedJobs,
        ];

        return response()->json([
            'data' => $report,
        ]);
    }

    /**
     * Xem cấu hình thông số hệ thống Judge0 hiện hành (trong DB + thông số từ Judge0 Server nếu online).
     */
    public function showConfig(Judge0Service $judge0Service): JsonResponse
    {
        return response()->json([
            'settings' => SystemSetting::getJudge0Settings(),
            'definitions' => SystemSetting::judge0Definitions(),
            'remote_config_info' => $judge0Service->getConfigInfo(),
        ]);
    }

    /**
     * Cập nhật thông số cấu hình hệ thống Judge0.
     */
    public function updateConfig(UpdateJudge0ConfigRequest $request): JsonResponse
    {
        $updated = SystemSetting::updateJudge0Settings($request->validated());

        return response()->json([
            'message' => 'Cập nhật cấu hình hệ thống Judge0 thành công.',
            'settings' => $updated,
        ]);
    }
}
