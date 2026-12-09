<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TransformResponse
{
    /**
     * Chuẩn hóa toàn bộ JSON response cho các route /api/* theo phong cách TransformInterceptor của NestJS.
     *
     * Format thành công (2xx):
     * {
     *   "success": true,
     *   "statusCode": 200,
     *   "message": "...",
     *   "data": ...,
     *   "meta": {           // (khi có phân trang — rút gọn)
     *     "current_page": 1,
     *     "per_page": 15,
     *     "total": 100,
     *     "total_pages": 7
     *   },
     *   "timestamp": "..."
     * }
     *
     * Format lỗi (4xx/5xx):
     * {
     *   "success": false,
     *   "statusCode": 422,
     *   "message": "...",
     *   "errors": { ... },  // (khi có lỗi validation / chi tiết)
     *   "data": null,
     *   "timestamp": "..."
     * }
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (!$request->is('api/*')) {
            return $response;
        }

        if (!$response instanceof JsonResponse || $response->getStatusCode() === Response::HTTP_NO_CONTENT) {
            return $response;
        }

        $statusCode = $response->getStatusCode();
        $original = $response->getData(true);

        // Tránh bọc trùng nếu response đã ở đúng format chuẩn
        if (
            is_array($original)
            && array_key_exists('success', $original)
            && array_key_exists('statusCode', $original)
            && array_key_exists('data', $original)
        ) {
            return $response;
        }

        $isSuccess = $statusCode >= 200 && $statusCode < 300;
        $formatted = $isSuccess
            ? $this->formatSuccess($original, $statusCode)
            : $this->formatError($original, $statusCode);

        $response->setData($formatted);

        return $response;
    }

    /**
     * Format response thành công (2xx).
     *
     * @return array<string, mixed>
     */
    private function formatSuccess(mixed $original, int $statusCode): array
    {
        $message = 'Thành công.';
        $meta = null;
        $data = $original;

        if (is_array($original)) {
            $payload = $original;

            if (isset($payload['message']) && is_string($payload['message'])) {
                $message = $payload['message'];
                unset($payload['message']);
            }

            if ($payload === []) {
                $data = null;
            } elseif ($this->isDataEnvelopeOnly($payload)) {
                $data = $payload['data'];
                $meta = isset($payload['meta']) ? $this->compactPaginationMeta($payload['meta']) : null;
            } else {
                $data = $payload;
            }
        }

        $result = [
            'success' => true,
            'statusCode' => $statusCode,
            'message' => $message,
            'data' => $data,
        ];

        if ($meta !== null) {
            $result['meta'] = $meta;
        }

        $result['timestamp'] = now()->toISOString();

        return $result;
    }

    /**
     * Rút gọn thông tin phân trang của Laravel Resource thành dạng ngắn gọn (bỏ links/path/from/to).
     *
     * @param  mixed  $meta
     * @return mixed
     */
    private function compactPaginationMeta(mixed $meta): mixed
    {
        if (
            is_array($meta)
            && array_key_exists('current_page', $meta)
            && array_key_exists('last_page', $meta)
            && array_key_exists('per_page', $meta)
            && array_key_exists('total', $meta)
        ) {
            return [
                'current_page' => (int) $meta['current_page'],
                'per_page' => (int) $meta['per_page'],
                'total' => (int) $meta['total'],
                'total_pages' => (int) $meta['last_page'],
            ];
        }

        return $meta;
    }

    /**
     * Format response lỗi (4xx / 5xx).
     *
     * @return array<string, mixed>
     */
    private function formatError(mixed $original, int $statusCode): array
    {
        $defaultMessage = Response::$statusTexts[$statusCode] ?? 'Đã xảy ra lỗi.';
        $message = $defaultMessage;
        $errors = null;
        $extra = [];

        if (is_array($original)) {
            if (isset($original['message']) && is_string($original['message']) && $original['message'] !== '') {
                $message = $this->localizeErrorMessage($original['message'], $statusCode);
            }

            if (isset($original['errors'])) {
                $errors = $original['errors'];
            }

            foreach (['required_roles', 'your_role'] as $key) {
                if (array_key_exists($key, $original)) {
                    $extra[$key] = $original[$key];
                }
            }
        }

        $result = [
            'success' => false,
            'statusCode' => $statusCode,
            'message' => $message,
        ];

        if ($errors !== null) {
            $result['errors'] = $errors;
        }

        if ($extra !== []) {
            $result['meta'] = $extra;
        }

        $result['data'] = null;
        $result['timestamp'] = now()->toISOString();

        return $result;
    }

    /**
     * Việt hóa các thông báo lỗi mặc định tiếng Anh của Laravel (401/403/404/405/429).
     */
    private function localizeErrorMessage(string $message, int $statusCode): string
    {
        if ($message === 'This action is unauthorized.') {
            return 'Bạn không có quyền thực hiện chức năng này.';
        }

        if ($message === 'Unauthenticated.') {
            return 'Yêu cầu đăng nhập để truy cập tài nguyên này.';
        }

        if (
            $statusCode === Response::HTTP_NOT_FOUND
            && (
                str_starts_with($message, 'No query results for model')
                || (str_starts_with($message, 'The route ') && str_ends_with($message, ' could not be found.'))
            )
        ) {
            return 'Không tìm thấy tài nguyên yêu cầu.';
        }

        return $message;
    }

    /**
     * Kiểm tra xem payload chỉ gồm khóa 'data' (và tùy chọn 'meta', 'links' khi phân trang)
     * để tránh bọc lồng data.data.
     *
     * @param  array<mixed>  $payload
     */
    private function isDataEnvelopeOnly(array $payload): bool
    {
        if (!array_key_exists('data', $payload)) {
            return false;
        }

        $allowedKeys = ['data', 'meta', 'links'];
        foreach (array_keys($payload) as $key) {
            if (!in_array($key, $allowedKeys, true)) {
                return false;
            }
        }

        return true;
    }
}
