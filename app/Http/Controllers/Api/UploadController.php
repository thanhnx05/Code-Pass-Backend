<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Upload\MultipleUploadRequest;
use App\Http\Requests\Upload\SingleUploadRequest;
use App\Services\CloudinaryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class UploadController extends Controller
{
    public function __construct(protected CloudinaryService $cloudinaryService)
    {
    }

    /**
     * Upload 1 tệp tin duy nhất (Local hoặc Cloudinary tùy cấu hình UPLOAD_DRIVER) và trả về URL công khai.
     */
    public function uploadSingle(SingleUploadRequest $request): JsonResponse
    {
        $folder = $request->input('folder') ?: 'uploads';
        /** @var UploadedFile $file */
        $file = $request->file('file');

        try {
            $meta = $this->storeAndFormat($file, $folder);
        } catch (RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'message' => 'Tải tệp tin lên thành công.',
            'data' => $meta,
        ], Response::HTTP_CREATED);
    }

    /**
     * Upload nhiều tệp tin cùng lúc (tối đa 10 tệp) và trả về danh sách URL công khai.
     */
    public function uploadMultiple(MultipleUploadRequest $request): JsonResponse
    {
        $folder = $request->input('folder') ?: 'uploads';
        /** @var array<int, UploadedFile> $files */
        $files = $request->file('files', []);

        $uploadedItems = [];
        $urls = [];

        try {
            foreach ($files as $file) {
                $meta = $this->storeAndFormat($file, $folder);
                $uploadedItems[] = $meta;
                $urls[] = $meta['url'];
            }
        } catch (RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'message' => 'Tải danh sách tệp tin lên thành công.',
            'data' => [
                'urls' => $urls,
                'files' => $uploadedItems,
            ],
        ], Response::HTTP_CREATED);
    }

    /**
     * Lưu tệp lên Cloudinary hoặc disk public cục bộ tùy cấu hình services.upload.driver.
     *
     * @return array{url: string, path: string, provider: string, original_name: string, mime_type: string|null, size: int}
     */
    private function storeAndFormat(UploadedFile $file, string $folder): array
    {
        $driver = strtolower((string) config('services.upload.driver', 'local'));

        if ($driver === 'cloudinary') {
            return $this->cloudinaryService->upload($file, $folder);
        }

        $storedPath = $file->store($folder, 'public');
        if ($storedPath === false) {
            throw new RuntimeException('Không thể lưu tệp tin vào bộ nhớ lưu trữ.');
        }

        $fullUrl = url('/storage/' . ltrim($storedPath, '/'));

        return [
            'url' => $fullUrl,
            'path' => $storedPath,
            'provider' => 'local',
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'size' => $file->getSize(),
        ];
    }
}
