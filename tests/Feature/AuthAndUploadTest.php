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

class AuthAndUploadTest extends TestCase
{
    use RefreshDatabase;

    private Role $studentRole;

    protected function setUp(): void
    {
        parent::setUp();

        $this->studentRole = Role::create([
            'name' => 'student',
            'display_name' => 'Sinh viên',
            'description' => 'Student',
        ]);
    }

    public function test_registration_login_profile_password_change_and_logout(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Nguyen Van A',
            'email' => 'a@example.com',
            'student_id' => 'SV12345',
            'password' => 'oldpass123',
            'confirmpassword' => 'oldpass123',
        ])->assertCreated();

        $login = $this->postJson('/api/auth/login', [
            'email' => 'a@example.com',
            'password' => 'oldpass123',
        ])->assertOk()
            ->assertJsonPath('data.user.email', 'a@example.com');

        $token = $login->json('data.access_token');
        $headers = ['Authorization' => 'Bearer ' . $token];

        $this->withHeaders($headers)->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.user.student_id', 'SV12345');

        $this->withHeaders($headers)->patchJson('/api/auth/me', [
            'name' => 'Nguyen Van B',
            'avatar' => 'https://example.com/avatar.png',
            'bio' => 'Sinh viên lập trình.',
        ])->assertOk()
            ->assertJsonPath('data.user.bio', 'Sinh viên lập trình.');

        $this->withHeaders($headers)->putJson('/api/auth/password', [
            'current_password' => 'oldpass123',
            'password' => 'newpass123',
            'confirmpassword' => 'newpass123',
        ])->assertOk();

        $this->assertTrue(Hash::check('newpass123', User::where('email', 'a@example.com')->firstOrFail()->password));

        $this->withHeaders($headers)->postJson('/api/auth/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->app['auth']->forgetGuards();
        $this->withHeaders($headers)->getJson('/api/auth/me')->assertUnauthorized();

        $this->postJson('/api/auth/login', [
            'email' => 'SV12345',
            'password' => 'newpass123',
        ])->assertOk();
    }

    public function test_single_and_multiple_uploads_return_public_file_urls(): void
    {
        Storage::fake('public');
        $user = User::create([
            'role_id' => $this->studentRole->id,
            'name' => 'Upload User',
            'email' => 'upload@example.com',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
        $token = $user->createToken('test')->plainTextToken;
        $headers = ['Authorization' => 'Bearer ' . $token];

        $single = $this->withHeaders($headers)->postJson('/api/uploads/single', [
            'file' => UploadedFile::fake()->createWithContent('avatar.txt', 'avatar'),
            'folder' => 'avatars',
        ])->assertCreated()
            ->assertJsonPath('data.provider', 'local')
            ->assertJsonPath('data.original_name', 'avatar.txt');

        Storage::disk('public')->assertExists($single->json('data.path'));

        $multiple = $this->withHeaders($headers)->postJson('/api/uploads/multiple', [
            'files' => [
                UploadedFile::fake()->createWithContent('one.txt', 'one'),
                UploadedFile::fake()->createWithContent('two.txt', 'two'),
            ],
            'folder' => 'documents',
        ])->assertCreated()
            ->assertJsonCount(2, 'data.urls')
            ->assertJsonCount(2, 'data.files');

        foreach ($multiple->json('data.files') as $file) {
            Storage::disk('public')->assertExists($file['path']);
        }
    }

    public function test_cloudinary_upload_returns_provider_url(): void
    {
        config([
            'services.upload.driver' => 'cloudinary',
            'services.cloudinary.cloud_name' => 'test-cloud',
            'services.cloudinary.api_key' => 'test-key',
            'services.cloudinary.api_secret' => 'test-secret',
            'services.cloudinary.base_folder' => 'codepass',
        ]);
        Http::fake([
            'https://api.cloudinary.com/*' => Http::response([
                'secure_url' => 'https://res.cloudinary.com/test-cloud/image/upload/test.jpg',
                'public_id' => 'codepass/avatars/test',
                'bytes' => 5,
            ]),
        ]);

        $user = User::create([
            'role_id' => $this->studentRole->id,
            'name' => 'Cloud Upload User',
            'email' => 'cloud-upload@example.com',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
        $token = $user->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/uploads/single', [
                'file' => UploadedFile::fake()->createWithContent('test.txt', 'hello'),
                'folder' => 'avatars',
            ])->assertCreated()
                ->assertJsonPath('data.provider', 'cloudinary')
                ->assertJsonPath('data.url', 'https://res.cloudinary.com/test-cloud/image/upload/test.jpg');

        Http::assertSent(fn ($request): bool => $request->url() === 'https://api.cloudinary.com/v1_1/test-cloud/auto/upload');
    }
}
