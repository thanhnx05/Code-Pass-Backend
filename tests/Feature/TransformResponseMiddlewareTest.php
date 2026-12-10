<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TransformResponseMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $student;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::create(['name' => 'admin', 'display_name' => 'Quản trị viên', 'description' => 'Admin']);
        $studentRole = Role::create(['name' => 'student', 'display_name' => 'Sinh viên', 'description' => 'Student']);

        $this->admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@transform.vn',
            'password' => Hash::make('123456'),
            'role_id' => $adminRole->id,
        ]);

        $this->student = User::create([
            'name' => 'Student',
            'email' => 'student@transform.vn',
            'password' => Hash::make('123456'),
            'role_id' => $studentRole->id,
        ]);
    }

    public function test_success_and_paginated_api_responses_follow_standard_envelope(): void
    {
        // 1. Login (200)
        $loginRes = $this->postJson('/api/auth/login', [
            'email' => 'admin@transform.vn',
            'password' => '123456',
        ]);

        $loginRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('statusCode', 200)
            ->assertJsonPath('message', 'Đăng nhập thành công.')
            ->assertJsonStructure([
                'success',
                'statusCode',
                'message',
                'data' => ['access_token', 'token_type', 'user'],
                'timestamp',
            ]);

        // 2. Paginated response (GET /api/admin/users) không bọc trùng data.data và rút gọn meta (bỏ links)
        $listRes = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/users');

        $listRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('statusCode', 200)
            ->assertJsonStructure([
                'success',
                'statusCode',
                'message',
                'data',
                'meta' => ['current_page', 'per_page', 'total', 'total_pages'],
                'timestamp',
            ])
            ->assertJsonMissingPath('links')
            ->assertJsonMissingPath('meta.links')
            ->assertJsonMissingPath('meta.path');

        $this->assertIsArray($listRes->json('data'));
        $this->assertArrayNotHasKey('data', $listRes->json('data'));
    }

    public function test_error_responses_401_403_404_422_follow_standard_envelope(): void
    {
        // 401 Unauthenticated (đã Việt hóa)
        $this->getJson('/api/auth/me')
            ->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonPath('statusCode', 401)
            ->assertJsonPath('message', 'Yêu cầu đăng nhập để truy cập tài nguyên này.')
            ->assertJsonPath('data', null)
            ->assertJsonStructure(['success', 'statusCode', 'message', 'data', 'timestamp']);

        // 403 Forbidden (CheckRole)
        $this->actingAs($this->student, 'sanctum')
            ->getJson('/api/admin/users')
            ->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonPath('statusCode', 403)
            ->assertJsonPath('message', 'Bạn không có quyền thực hiện chức năng này.')
            ->assertJsonPath('data', null)
            ->assertJsonStructure(['success', 'statusCode', 'message', 'meta' => ['required_roles', 'your_role'], 'data', 'timestamp']);

        // 404 Not Found (đã Việt hóa)
        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/courses/999999')
            ->assertStatus(404)
            ->assertJsonPath('success', false)
            ->assertJsonPath('statusCode', 404)
            ->assertJsonPath('message', 'Không tìm thấy tài nguyên yêu cầu.')
            ->assertJsonPath('data', null);

        // 422 Validation Error (vẫn giữ errors ở top-level)
        $this->postJson('/api/auth/register', [
            'name' => 'Test',
            'email' => 'bad-email',
            'password' => '123',
        ])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('statusCode', 422)
            ->assertJsonPath('data', null)
            ->assertJsonStructure(['success', 'statusCode', 'message', 'errors', 'data', 'timestamp'])
            ->assertJsonValidationErrors(['email', 'password', 'confirmpassword']);
    }

    public function test_non_api_web_route_is_not_transformed(): void
    {
        $res = $this->getJson('/');

        $res->assertStatus(200)
            ->assertJsonPath('status', 'online')
            ->assertJsonMissingPath('statusCode');
    }
}
