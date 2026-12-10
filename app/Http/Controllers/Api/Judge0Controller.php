<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Judge0Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class Judge0Controller extends Controller
{
    private const CACHE_TTL_SECONDS = 3600;

    public function __construct(protected Judge0Service $judge0Service)
    {
    }

    /**
     * Lấy danh sách ngôn ngữ lập trình được Judge0 hỗ trợ (có cache).
     */
    public function languages(): JsonResponse
    {
        $languages = $this->rememberNonEmpty(
            'judge0.languages',
            fn (): array => $this->judge0Service->getLanguages()
        );

        return response()->json([
            'data' => $languages,
        ]);
    }

    /**
     * Lấy bảng mã trạng thái chấm bài của Judge0 (có cache).
     */
    public function statuses(): JsonResponse
    {
        $statuses = $this->rememberNonEmpty(
            'judge0.statuses',
            fn (): array => $this->judge0Service->getStatuses()
        );

        return response()->json([
            'data' => $statuses,
        ]);
    }

    /**
     * Chỉ lưu cache khi dữ liệu từ Judge0 không rỗng để tránh cache lỗi tạm thời.
     */
    private function rememberNonEmpty(string $key, callable $resolver): array
    {
        $cached = Cache::get($key);
        if (is_array($cached) && $cached !== []) {
            return $cached;
        }

        $data = $resolver();
        if ($data !== []) {
            Cache::put($key, $data, self::CACHE_TTL_SECONDS);
        }

        return $data;
    }
}
