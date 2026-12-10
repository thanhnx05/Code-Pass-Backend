<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountManagementTest extends TestCase
{
    use RefreshDatabase;

    private Role $adminRole;
    private Role $lecturerRole;
    private Role $studentRole;

    private User $admin;
    private User $lecturer;
    private User $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminRole = Role::create(['name' => 'admin', 'display_name' => 'Quản trị viên', 'description' => 'Admin']);
        $this->lecturerRole = Role::create(['name' => 'lecturer', 'display_name' => 'Giảng viên', 'description' => 'Lecturer']);
        $this->studentRole = Role::create(['name' => 'student', 'display_name' => 'Sinh viên', 'description' => 'Student']);

        $this->admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@codepass.vn',
            'password' => Hash::make('123456'),
            'role_id' => $this->adminRole->id,
            'is_active' => true,
        ]);

        $this->lecturer = User::create([
            'name' => 'Lecturer User',
            'email' => 'lecturer@codepass.vn',
            'password' => Hash::make('123456'),
            'role_id' => $this->lecturerRole->id,
            'is_active' => true,
        ]);

        $this->student = User::create([
            'name' => 'Student User',
            'email' => 'student@codepass.vn',
            'student_id' => 'SV2026001',
            'password' => Hash::make('123456'),
            'role_id' => $this->studentRole->id,
            'is_active' => true,
        ]);
    }

    public function test_user_can_view_and_update_profile(): void
    {
        // Xem thông tin cá nhân
        $this->actingAs($this->student, 'sanctum')
            ->getJson('/api/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'student@codepass.vn')
            ->assertJsonPath('data.user.is_active', true);

        // Sinh viên cập nhật thông tin cá nhân (không thể tự leo thang role_id)
        $this->actingAs($this->student, 'sanctum')
            ->putJson('/api/auth/me', [
                'name' => 'Nguyễn Văn Mới',
                'student_id' => 'SV2026999',
                'avatar' => 'https://example.com/avatar.png',
                'role_id' => $this->adminRole->id,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.user.name', 'Nguyễn Văn Mới')
            ->assertJsonPath('data.user.student_id', 'SV2026999')
            ->assertJsonPath('data.user.role.name', 'student');

        // Giảng viên cập nhật tên qua PATCH
        $this->actingAs($this->lecturer, 'sanctum')
            ->patchJson('/api/auth/me', ['name' => 'TS. Giảng Viên'])
            ->assertStatus(200)
            ->assertJsonPath('data.user.name', 'TS. Giảng Viên');
    }

    public function test_user_can_change_password_and_login_with_new_password(): void
    {
        // Thiếu confirmpassword hoặc gửi rỗng -> 422
        $this->actingAs($this->student, 'sanctum')
            ->putJson('/api/auth/password', [
                'current_password' => '123456',
                'password' => 'newpass123',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['confirmpassword']);

        $this->actingAs($this->student, 'sanctum')
            ->putJson('/api/auth/password', [
                'current_password' => '123456',
                'password' => 'newpass123',
                'confirmpassword' => '',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['confirmpassword']);

        // Gửi password_confirmation thay cho confirmpassword -> không chấp nhận (422)
        $this->actingAs($this->student, 'sanctum')
            ->putJson('/api/auth/password', [
                'current_password' => '123456',
                'password' => 'newpass123',
                'password_confirmation' => 'newpass123',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['confirmpassword']);

        // confirmpassword không khớp -> 422
        $this->actingAs($this->student, 'sanctum')
            ->putJson('/api/auth/password', [
                'current_password' => '123456',
                'password' => 'newpass123',
                'confirmpassword' => 'khacnhau123',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['confirmpassword']);

        // Lệch dấu cách cuối -> 422
        $this->actingAs($this->student, 'sanctum')
            ->putJson('/api/auth/password', [
                'current_password' => '123456',
                'password' => 'newpass123',
                'confirmpassword' => 'newpass123 ',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['confirmpassword']);

        // Đăng ký tài khoản với confirmpassword không khớp -> 422, khớp -> 201
        $this->postJson('/api/auth/register', [
            'name' => 'Test Reg',
            'email' => 'reg_fail@codepass.vn',
            'password' => 'secret123',
            'confirmpassword' => 'secret999',
        ])->assertStatus(422)->assertJsonValidationErrors(['confirmpassword']);

        $this->postJson('/api/auth/register', [
            'name' => 'Test Reg',
            'email' => 'reg_ok@codepass.vn',
            'password' => 'secret123',
            'confirmpassword' => 'secret123',
        ])->assertStatus(201);

        // Mật khẩu mới trùng mật khẩu cũ -> 422
        $this->actingAs($this->student, 'sanctum')
            ->putJson('/api/auth/password', [
                'current_password' => '123456',
                'password' => '123456',
                'confirmpassword' => '123456',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password']);

        // Sai mật khẩu hiện tại -> 422
        $this->actingAs($this->student, 'sanctum')
            ->putJson('/api/auth/password', [
                'current_password' => 'wrong_pass',
                'password' => 'newpass123',
                'confirmpassword' => 'newpass123',
            ])
            ->assertStatus(422);

        // Đổi mật khẩu thành công bằng confirmpassword
        $this->actingAs($this->student, 'sanctum')
            ->putJson('/api/auth/password', [
                'current_password' => '123456',
                'password' => 'newpass123',
                'confirmpassword' => 'newpass123',
            ])
            ->assertStatus(200);

        // Đăng nhập bằng mật khẩu cũ thất bại, mật khẩu mới thành công
        $this->postJson('/api/auth/login', [
            'email' => 'student@codepass.vn',
            'password' => '123456',
        ])->assertStatus(401);

        $this->postJson('/api/auth/login', [
            'email' => 'SV2026001',
            'password' => 'newpass123',
        ])->assertStatus(200);
    }

    public function test_admin_can_lock_and_unlock_user_account(): void
    {
        // Tạo token thật cho sinh viên
        $token = $this->student->createToken('test-device')->plainTextToken;

        // Không phải Admin không thể khóa tài khoản
        $this->actingAs($this->lecturer, 'sanctum')
            ->patchJson("/api/admin/users/{$this->student->id}/lock")
            ->assertStatus(403);

        // Admin không thể tự khóa chính mình
        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/admin/users/{$this->admin->id}/lock")
            ->assertStatus(422);

        // Admin khóa tài khoản sinh viên
        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/admin/users/{$this->student->id}/lock")
            ->assertStatus(200)
            ->assertJsonPath('data.user.is_active', false);

        // Token cũ đã bị thu hồi
        $this->assertDatabaseCount('personal_access_tokens', 0);

        // Token cũ không dùng được nữa (kiểm tra trước actingAs để guard đọc token từ DB)
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/auth/me')
            ->assertStatus(401);

        // Nếu chưa có token mới và bị khóa -> login bị chặn (403)
        $this->postJson('/api/auth/login', [
            'email' => 'student@codepass.vn',
            'password' => '123456',
        ])->assertStatus(403);

        // Kể cả middleware active chặn request nếu user đang ở trạng thái locked
        $this->actingAs($this->student->fresh(), 'sanctum')
            ->getJson('/api/auth/me')
            ->assertStatus(403);

        // Admin mở khóa tài khoản
        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/admin/users/{$this->student->id}/unlock")
            ->assertStatus(200)
            ->assertJsonPath('data.user.is_active', true)
            ->assertJsonPath('data.user.locked_at', null);

        // Đăng nhập lại thành công sau khi mở khóa
        $this->postJson('/api/auth/login', [
            'email' => 'student@codepass.vn',
            'password' => '123456',
        ])->assertStatus(200);
    }

    public function test_two_step_single_and_multiple_file_upload_and_avatar_url_only(): void
    {
        Storage::fake('public');

        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');

        // 1. Bước 1: Frontend gọi POST /api/uploads/single -> nhận về URL
        $singleFile = UploadedFile::fake()->createWithContent('avatar.png', $tinyPng);
        $uploadRes = $this->actingAs($this->student, 'sanctum')
            ->post('/api/uploads/single', [
                'file' => $singleFile,
                'folder' => 'avatars',
            ], ['Accept' => 'application/json']);

        $uploadRes->assertStatus(201);
        $uploadedUrl = $uploadRes->json('data.url');
        $storedPath = $uploadRes->json('data.path');

        $this->assertNotEmpty($uploadedUrl);
        $this->assertStringStartsWith('http', $uploadedUrl);
        $this->assertStringStartsWith('avatars/', $storedPath);
        Storage::disk('public')->assertExists($storedPath);

        // 2. Bước 2: Frontend gửi URL vừa nhận vào PUT /api/auth/me -> lưu thẳng URL vào DB
        $profileRes = $this->actingAs($this->student, 'sanctum')
            ->putJson('/api/auth/me', [
                'name' => 'Sinh Viên Có Avatar URL',
                'avatar' => $uploadedUrl,
            ]);

        $profileRes->assertStatus(200)
            ->assertJsonPath('data.user.name', 'Sinh Viên Có Avatar URL')
            ->assertJsonPath('data.user.avatar', $uploadedUrl);

        $this->assertEquals($uploadedUrl, $this->student->fresh()->avatar);

        // 3. Nếu gửi chuỗi không phải URL hợp lệ vào avatar -> bị từ chối 422
        $this->actingAs($this->student, 'sanctum')
            ->putJson('/api/auth/me', [
                'avatar' => 'avatars/not-a-full-url.png',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['avatar']);

        // 4. Kiểm tra API upload nhiều file cùng lúc (POST /api/uploads/multiple)
        $fileA = UploadedFile::fake()->createWithContent('img1.png', $tinyPng);
        $fileB = UploadedFile::fake()->create('note.txt', 10, 'text/plain');

        $multiRes = $this->actingAs($this->lecturer, 'sanctum')
            ->post('/api/uploads/multiple', [
                'files' => [$fileA, $fileB],
                'folder' => 'attachments',
            ], ['Accept' => 'application/json']);

        $multiRes->assertStatus(201)
            ->assertJsonCount(2, 'data.urls')
            ->assertJsonCount(2, 'data.files');

        foreach ($multiRes->json('data.files') as $item) {
            Storage::disk('public')->assertExists($item['path']);
        }

        // 5. Chặn folder path traversal & file thực thi nguy hiểm (.php)
        $this->actingAs($this->student, 'sanctum')
            ->post('/api/uploads/single', [
                'file' => $singleFile,
                'folder' => '../hack',
            ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['folder']);

        $badPhp = UploadedFile::fake()->create('shell.php', 10, 'application/x-httpd-php');
        $this->actingAs($this->student, 'sanctum')
            ->post('/api/uploads/single', [
                'file' => $badPhp,
            ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['file']);
    }

    public function test_cloudinary_driver_uploads_signed_file_and_saves_cloud_url_to_avatar(): void
    {
        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $file = UploadedFile::fake()->createWithContent('cloud_avatar.png', $tinyPng);

        // 1. Khi bật UPLOAD_DRIVER=cloudinary nhưng thiếu key -> trả lỗi hướng dẫn rõ ràng (422)
        config([
            'services.upload.driver' => 'cloudinary',
            'services.cloudinary.cloud_name' => '',
            'services.cloudinary.api_key' => '',
            'services.cloudinary.api_secret' => '',
            'services.cloudinary.url' => '',
        ]);

        $this->actingAs($this->student, 'sanctum')
            ->post('/api/uploads/single', ['file' => $file], ['Accept' => 'application/json'])
            ->assertStatus(422);

        // 2. Khi cấu hình đầy đủ thông tin Cloudinary -> gọi Signed REST API và trả secure_url
        config([
            'services.upload.driver' => 'cloudinary',
            'services.cloudinary.cloud_name' => 'codepass-cloud',
            'services.cloudinary.api_key' => '123456789',
            'services.cloudinary.api_secret' => 'my_secret_key',
            'services.cloudinary.base_folder' => 'codepass',
        ]);

        $cloudUrl = 'https://res.cloudinary.com/codepass-cloud/image/upload/v1733555000/codepass/avatars/sample.png';

        Http::fake([
            'https://api.cloudinary.com/v1_1/codepass-cloud/auto/upload' => Http::response([
                'public_id' => 'codepass/avatars/sample',
                'secure_url' => $cloudUrl,
                'bytes' => strlen($tinyPng),
            ], 200),
        ]);

        $uploadRes = $this->actingAs($this->student, 'sanctum')
            ->post('/api/uploads/single', [
                'file' => $file,
                'folder' => 'avatars',
            ], ['Accept' => 'application/json']);

        $uploadRes->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('statusCode', 201)
            ->assertJsonPath('data.url', $cloudUrl)
            ->assertJsonPath('data.provider', 'cloudinary')
            ->assertJsonPath('data.path', 'codepass/avatars/sample');

        // 3. Lưu secure_url từ Cloudinary vào cột avatar trong DB qua PUT /api/auth/me
        $this->actingAs($this->student, 'sanctum')
            ->putJson('/api/auth/me', [
                'avatar' => $cloudUrl,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.user.avatar', $cloudUrl);

        $this->assertEquals($cloudUrl, $this->student->fresh()->avatar);
    }
}
