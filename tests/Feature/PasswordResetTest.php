<?php

namespace Tests\Feature;

use App\Mail\ResetPasswordOtpMail;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private User $student;
    private User $lockedStudent;

    protected function setUp(): void
    {
        parent::setUp();

        $studentRole = Role::create([
            'name' => 'student',
            'display_name' => 'Sinh viên',
            'description' => 'Student',
        ]);

        $this->student = User::create([
            'role_id' => $studentRole->id,
            'name' => 'Sinh viên Quên MK',
            'email' => 'reset.sv@codepass.vn',
            'student_id' => 'SV77001',
            'password' => Hash::make('oldpass123'),
            'is_active' => true,
        ]);

        $this->lockedStudent = User::create([
            'role_id' => $studentRole->id,
            'name' => 'Sinh viên bị khóa',
            'email' => 'locked.sv@codepass.vn',
            'student_id' => 'SV77002',
            'password' => Hash::make('oldpass123'),
            'is_active' => false,
            'locked_at' => now(),
        ]);
    }

    public function test_full_three_step_password_reset_flow_with_otp(): void
    {
        Mail::fake();

        // Tạo sẵn 1 token đăng nhập cũ để kiểm tra sẽ bị thu hồi sau khi đặt lại mật khẩu
        $oldToken = $this->student->createToken('old_device')->plainTextToken;

        // 1. Gọi forgot-password -> gửi OTP 6 số
        $forgotRes = $this->postJson('/api/auth/forgot-password', [
            'email' => $this->student->email,
        ]);

        $forgotRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.expires_in_minutes', 10);

        $capturedOtp = null;
        Mail::assertSent(ResetPasswordOtpMail::class, function (ResetPasswordOtpMail $mail) use (&$capturedOtp): bool {
            $capturedOtp = $mail->otp;

            return $mail->hasTo($this->student->email)
                && strlen($mail->otp) === 6
                && ctype_digit($mail->otp);
        });

        $this->assertNotNull($capturedOtp);

        // Cooldown 60 giây: gọi lại ngay lập tức bị 429
        $this->postJson('/api/auth/forgot-password', [
            'email' => $this->student->email,
        ])->assertStatus(429);

        // 2. Xác thực OTP: sai -> 422, đúng -> 200
        $this->postJson('/api/auth/verify-otp', [
            'email' => $this->student->email,
            'otp' => '000000',
        ])->assertStatus(422);

        $this->postJson('/api/auth/verify-otp', [
            'email' => $this->student->email,
            'otp' => $capturedOtp,
        ])->assertStatus(200)
            ->assertJsonPath('message', 'Mã OTP hợp lệ. Bạn có thể đặt lại mật khẩu mới.');

        // 3. Đặt lại mật khẩu: sai confirmpassword -> 422
        $this->postJson('/api/auth/reset-password', [
            'email' => $this->student->email,
            'otp' => $capturedOtp,
            'password' => 'newpass123',
            'confirmpassword' => 'khongkhop',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['confirmpassword']);

        // Đặt lại mật khẩu hợp lệ -> 200
        $this->postJson('/api/auth/reset-password', [
            'email' => $this->student->email,
            'otp' => $capturedOtp,
            'password' => 'newpass123',
            'confirmpassword' => 'newpass123',
        ])->assertStatus(200)
            ->assertJsonPath('success', true);

        // Kiểm tra OTP đã bị xóa (không thể tái sử dụng)
        $this->postJson('/api/auth/verify-otp', [
            'email' => $this->student->email,
            'otp' => $capturedOtp,
        ])->assertStatus(422);

        // Kiểm tra token đăng nhập cũ đã bị thu hồi
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->withHeader('Authorization', "Bearer {$oldToken}")
            ->getJson('/api/auth/me')
            ->assertStatus(401);

        // Kiểm tra đăng nhập thành công bằng mật khẩu mới
        $this->postJson('/api/auth/login', [
            'email' => $this->student->email,
            'password' => 'newpass123',
        ])->assertStatus(200);
    }

    public function test_forgot_password_rejects_unknown_email_locked_account_and_expired_otp(): void
    {
        Mail::fake();

        // Email chưa đăng ký -> 404
        $this->postJson('/api/auth/forgot-password', [
            'email' => 'khongtontai@codepass.vn',
        ])->assertStatus(404)
            ->assertJsonPath('message', 'Email chưa được đăng ký trong hệ thống.');

        // Tài khoản bị khóa -> 403
        $this->postJson('/api/auth/forgot-password', [
            'email' => $this->lockedStudent->email,
        ])->assertStatus(403);

        // OTP đã quá hạn 10 phút -> 422
        DB::table('password_reset_tokens')->insert([
            'email' => $this->student->email,
            'token' => Hash::make('123456'),
            'created_at' => now()->subMinutes(11),
        ]);

        $this->postJson('/api/auth/verify-otp', [
            'email' => $this->student->email,
            'otp' => '123456',
        ])->assertStatus(422)
            ->assertJsonPath('message', 'Mã OTP không chính xác hoặc đã hết hạn.');
    }

    public function test_repeated_invalid_otp_attempts_temporarily_lock_reset_flow(): void
    {
        Mail::fake();

        $this->postJson('/api/auth/forgot-password', [
            'email' => $this->student->email,
        ])->assertOk();
        $validOtp = null;
        Mail::assertSent(ResetPasswordOtpMail::class, function (ResetPasswordOtpMail $mail) use (&$validOtp): bool {
            $validOtp = $mail->otp;

            return $mail->hasTo($this->student->email);
        });
        $invalidOtp = $validOtp === '000000' ? '000001' : '000000';

        for ($attempt = 1; $attempt < 5; $attempt++) {
            $this->postJson('/api/auth/verify-otp', [
                'email' => $this->student->email,
                'otp' => $invalidOtp,
            ])->assertUnprocessable();
        }

        $this->postJson('/api/auth/verify-otp', [
            'email' => $this->student->email,
            'otp' => $invalidOtp,
        ])->assertStatus(429)
            ->assertJsonPath('success', false);

        $this->assertDatabaseHas('users', [
            'id' => $this->student->id,
            'is_active' => true,
        ]);

        $this->postJson('/api/auth/verify-otp', [
            'email' => $this->student->email,
            'otp' => $validOtp,
        ])->assertStatus(429);

        $this->travel(61)->seconds();
        $this->postJson('/api/auth/forgot-password', [
            'email' => $this->student->email,
        ])->assertOk();

        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => $this->student->email,
            'otp_attempts' => 0,
            'locked_until' => null,
        ]);
    }
}
