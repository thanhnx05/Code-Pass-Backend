<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndexUserRequest;
use App\Http\Requests\Admin\UpdateUserRoleRequest;
use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class UserController extends Controller
{
    /**
     * Danh sách toàn bộ người dùng trong hệ thống (hỗ trợ phân trang và lọc/tìm kiếm qua ?q=, ?role=, ?is_active=, ?page=, ?per_page=).
     */
    public function index(IndexUserRequest $request): JsonResponse
    {
        $roleName = $request->validated('role');
        $search = $request->searchKeyword();
        $isActive = $request->validated('is_active');

        $query = User::with('role');

        if ($roleName) {
            $query->whereHas('role', fn ($q) => $q->where('name', $roleName));
        }

        if ($isActive !== null) {
            $query->where('is_active', (bool) $isActive);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('student_id', 'like', "%{$search}%");
            });
        }

        $users = $query->latest()
            ->paginate($request->perPage(20))
            ->withQueryString();

        return UserResource::collection($users)->response();
    }

    /**
     * Thay đổi vai trò người dùng (Cấp quyền Giảng viên / Quản trị viên).
     */
    public function updateRole(UpdateUserRoleRequest $request, User $user): JsonResponse
    {
        $validated = $request->validated();

        $newRole = Role::where('name', $validated['role'])->firstOrFail();
        $user->update(['role_id' => $newRole->id]);

        return response()->json([
            'message' => "Đã cập nhật vai trò của người dùng thành '{$newRole->display_name}'.",
            'user' => new UserResource($user->load('role')),
        ]);
    }

    /**
     * Khóa tài khoản người dùng và thu hồi toàn bộ token đang đăng nhập.
     */
    public function lock(Request $request, User $user): JsonResponse
    {
        if ($request->user()->id === $user->id) {
            return response()->json([
                'message' => 'Bạn không thể tự khóa tài khoản của chính mình.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $user->update([
            'is_active' => false,
            'locked_at' => $user->locked_at ?? now(),
        ]);

        $user->tokens()->delete();

        return response()->json([
            'message' => 'Đã khóa tài khoản người dùng thành công.',
            'user' => new UserResource($user->fresh('role')),
        ]);
    }

    /**
     * Mở khóa tài khoản người dùng.
     */
    public function unlock(User $user): JsonResponse
    {
        $user->update([
            'is_active' => true,
            'locked_at' => null,
        ]);

        return response()->json([
            'message' => 'Đã mở khóa tài khoản người dùng thành công.',
            'user' => new UserResource($user->fresh('role')),
        ]);
    }
}
