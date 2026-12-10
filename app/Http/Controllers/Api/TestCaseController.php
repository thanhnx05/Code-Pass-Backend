<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TestCase\IndexTestCaseRequest;
use App\Http\Requests\TestCase\StoreTestCaseRequest;
use App\Http\Requests\TestCase\UpdateTestCaseRequest;
use App\Http\Resources\TestCaseResource;
use App\Models\Assignment;
use App\Models\TestCase;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class TestCaseController extends Controller
{
    /**
     * Danh sách test case của bài tập (hỗ trợ phân trang và lọc/tìm kiếm qua ?q=, ?is_sample=, ?page=, ?per_page=).
     */
    public function index(IndexTestCaseRequest $request, Assignment $assignment): JsonResponse
    {
        $query = $assignment->testCases();

        $isSample = $request->validated('is_sample');
        if ($isSample !== null) {
            $query->where('is_sample', (bool) $isSample);
        }

        if ($keyword = $request->searchKeyword()) {
            $query->where(function ($q) use ($keyword) {
                $q->where('input', 'like', "%{$keyword}%")
                    ->orWhere('expected_output', 'like', "%{$keyword}%");
            });
        }

        $testCases = $query->orderBy('order')
            ->orderBy('id')
            ->paginate($request->perPage(20))
            ->withQueryString();

        return TestCaseResource::collection($testCases)->response();
    }

    /**
     * Thêm test case cho bài tập (Giảng viên sở hữu khóa / Admin).
     */
    public function store(StoreTestCaseRequest $request, Assignment $assignment): JsonResponse
    {
        $testCase = $assignment->testCases()->create($request->validated());

        return response()->json([
            'message' => 'Tạo test case thành công.',
            'data' => new TestCaseResource($testCase),
        ], Response::HTTP_CREATED);
    }

    /**
     * Chi tiết test case.
     */
    public function show(TestCase $testCase): JsonResponse
    {
        $this->authorize('view', $testCase);

        return response()->json([
            'data' => new TestCaseResource($testCase),
        ]);
    }

    /**
     * Cập nhật test case.
     */
    public function update(UpdateTestCaseRequest $request, TestCase $testCase): JsonResponse
    {
        $testCase->update($request->validated());

        return response()->json([
            'message' => 'Cập nhật test case thành công.',
            'data' => new TestCaseResource($testCase->fresh()),
        ]);
    }

    /**
     * Xóa test case.
     */
    public function destroy(TestCase $testCase): JsonResponse
    {
        $this->authorize('delete', $testCase);

        $testCase->delete();

        return response()->json([
            'message' => 'Xóa test case thành công.',
        ]);
    }
}
