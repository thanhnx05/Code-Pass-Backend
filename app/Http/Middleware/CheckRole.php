<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user();

        // 1. Kiểm tra xác thực (đã đăng nhập chưa)
        if (!$user) {
            return response()->json([
                'message' => 'Yêu cầu đăng nhập để truy cập tài nguyên này.',
            ], Response::HTTP_UNAUTHORIZED); // 401
        }

        // 2. Lấy role của user
        $userRole = $user->role?->name;

        // 3. Kiểm tra xem role của user có nằm trong danh sách cho phép không
        if (!in_array($userRole, $roles, true)) {
            return response()->json([
                'message' => 'Bạn không có quyền thực hiện chức năng này.',
                'required_roles' => $roles,
                'your_role' => $userRole,
            ], Response::HTTP_FORBIDDEN); // 403
        }

        return $next($request);
    }
}
