<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class CloudinaryService
{
    /**
     * Upload một tệp tin lên Cloudinary qua Signed Upload REST API (hỗ trợ cả ảnh và tài liệu qua resource_type = auto).
     *
     * @return array{url: string, path: string, provider: string, original_name: string, mime_type: string|null, size: int}
     */
    public function upload(UploadedFile $file, string $folder = 'uploads'): array
    {
        [$cloudName, $apiKey, $apiSecret, $baseFolder] = $this->resolveCredentials();

        $cleanFolder = trim($folder, '/');
        $targetFolder = $baseFolder !== ''
            ? trim($baseFolder, '/') . ($cleanFolder !== '' ? '/' . $cleanFolder : '')
            : $cleanFolder;

        $timestamp = time();
        $paramsToSign = [
            'folder' => $targetFolder,
            'timestamp' => $timestamp,
        ];

        $signature = $this->generateSignature($paramsToSign, $apiSecret);

        $endpoint = "https://api.cloudinary.com/v1_1/{$cloudName}/auto/upload";
        $fileContents = $file->get();
        if (!is_string($fileContents)) {
            throw new RuntimeException('Không thể đọc nội dung tệp tin cần tải lên.');
        }

        try {
            $response = Http::timeout(30)
                ->attach(
                    'file',
                    $fileContents,
                    $file->getClientOriginalName()
                )
                ->post($endpoint, [
                    'api_key' => $apiKey,
                    'timestamp' => $timestamp,
                    'folder' => $targetFolder,
                    'signature' => $signature,
                ]);
        } catch (ConnectionException $e) {
            Log::error('Cloudinary upload connection failed', [
                'error' => $e->getMessage(),
            ]);

            throw new RuntimeException('Không thể kết nối đến Cloudinary để tải tệp lên.', 0, $e);
        }

        if (!$response->successful()) {
            Log::error('Cloudinary upload failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            $errorMessage = $response->json('error.message') ?? $response->body();
            throw new RuntimeException('Tải tệp lên Cloudinary thất bại: ' . $errorMessage);
        }

        $payload = $response->json();
        $secureUrl = (string) ($payload['secure_url'] ?? $payload['url'] ?? '');

        if ($secureUrl === '') {
            throw new RuntimeException('Cloudinary không trả về đường dẫn secure_url hợp lệ.');
        }

        return [
            'url' => $secureUrl,
            'path' => (string) ($payload['public_id'] ?? ''),
            'provider' => 'cloudinary',
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'size' => (int) ($payload['bytes'] ?? $file->getSize()),
        ];
    }

    /**
     * Tạo chữ ký SHA-1 theo đúng đặc tả của Cloudinary (sắp xếp key tăng dần, không URL-encode dấu '/').
     *
     * @param  array<string, scalar>  $params
     */
    public function generateSignature(array $params, string $apiSecret): string
    {
        ksort($params);

        $pairs = [];
        foreach ($params as $key => $value) {
            if ($value !== '' && $value !== null) {
                $pairs[] = "{$key}={$value}";
            }
        }

        return sha1(implode('&', $pairs) . $apiSecret);
    }

    /**
     * Đọc thông tin xác thực từ CLOUDINARY_CLOUD_NAME / KEY / SECRET hoặc phân tích từ CLOUDINARY_URL.
     *
     * @return array{0: string, 1: string, 2: string, 3: string}
     */
    private function resolveCredentials(): array
    {
        $cloudName = (string) config('services.cloudinary.cloud_name', '');
        $apiKey = (string) config('services.cloudinary.api_key', '');
        $apiSecret = (string) config('services.cloudinary.api_secret', '');
        $baseFolder = (string) config('services.cloudinary.base_folder', 'codepass');
        $cloudinaryUrl = (string) config('services.cloudinary.url', '');

        if (($cloudName === '' || $apiKey === '' || $apiSecret === '') && str_starts_with($cloudinaryUrl, 'cloudinary://')) {
            $parsed = parse_url($cloudinaryUrl);
            if (is_array($parsed)) {
                $cloudName = $cloudName ?: (string) ($parsed['host'] ?? '');
                $apiKey = $apiKey ?: urldecode((string) ($parsed['user'] ?? ''));
                $apiSecret = $apiSecret ?: urldecode((string) ($parsed['pass'] ?? ''));
            }
        }

        if ($cloudName === '' || $apiKey === '' || $apiSecret === '') {
            throw new RuntimeException(
                'Chưa cấu hình đầy đủ thông tin Cloudinary (CLOUDINARY_CLOUD_NAME, CLOUDINARY_API_KEY, CLOUDINARY_API_SECRET) trong file .env.'
            );
        }

        return [$cloudName, $apiKey, $apiSecret, $baseFolder];
    }
}
