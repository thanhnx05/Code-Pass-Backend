<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Http\Resources\UserResource;
use App\Mail\ResetPasswordOtpMail;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class AuthController extends Controller
{
    private const OTP_EXPIRE_MINUTES = 10;
    private const OTP_COOLDOWN_SECONDS = 60;
    private const OTP_MAX_ATTEMPTS = 5;
    private const OTP_LOCK_MINUTES = 15;
    /**
     * Đăng ký tài khoản mới (Mặc định vai trò Sinh viên).
     * Yêu cầu: name, email, password, confirmpassword
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        if (User::where('email', $request->email)->exists()) {
            return response()->json([
                'message' => 'Email này đã được đăng ký trong hệ thống. Vui lòng sử dụng email khác.',
            ], Response::HTTP_CONFLICT);
        }

        $studentRole = Role::where('name', 'student')->firstOrFail();

        User::create([
            'role_id' => $studentRole->id,
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'student_id' => $request->input('student_id', null),
            'is_active' => true,
        ]);

        return response()->json([
            'message' => 'Đăng ký tài khoản sinh viên thành công.',
        ], Response::HTTP_CREATED);
    }

    /**
     * Đăng nhập (Hỗ trợ nhập Email hoặc Mã số sinh viên - MSSV).
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $loginInput = $request->email;

        $user = User::where('email', $loginInput)
            ->orWhere('student_id', $loginInput)
            ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Thông tin đăng nhập không chính xác (Email/MSSV hoặc Mật khẩu sai).',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if ($user->isLocked()) {
            return response()->json([
                'message' => 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.',
            ], Response::HTTP_FORBIDDEN);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Đăng nhập thành công.',
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user->load('role')),
        ], Response::HTTP_OK);
    }

    /**
     * Lấy thông tin người dùng đang đăng nhập.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => new UserResource($request->user()->load('role')),
        ], Response::HTTP_OK);
    }

    /**
     * Cập nhật thông tin cá nhân của tài khoản đang đăng nhập (nhận avatar dưới dạng URL).
     */
    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        $data = array_intersect_key($validated, array_flip(['name', 'avatar', 'bio']));

        if ($user->isStudent() && array_key_exists('student_id', $validated)) {
            $data['student_id'] = $validated['student_id'];
        }

        $user->update($data);

        return response()->json([
            'message' => 'Cập nhật thông tin cá nhân thành công.',
            'user' => new UserResource($user->fresh('role')),
        ], Response::HTTP_OK);
    }

    /**
     * Đổi mật khẩu của người dùng đang đăng nhập.
     */
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'message' => 'Mật khẩu hiện tại không chính xác.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        // Thu hồi các token đăng nhập cũ trên thiết bị khác
        $currentToken = $user->currentAccessToken();
        if ($currentToken instanceof PersonalAccessToken) {
            $user->tokens()->where('id', '!=', $currentToken->id)->delete();
        }

        return response()->json([
            'message' => 'Đổi mật khẩu thành công.',
        ], Response::HTTP_OK);
    }

    /**
     * Đăng xuất (Thu hồi token hiện tại).
     */
    public function logout(Request $request): JsonResponse
    {
        $currentToken = $request->user()->currentAccessToken();
        if ($currentToken instanceof PersonalAccessToken) {
            $currentToken->delete();
        }

        return response()->json([
            'message' => 'Đăng xuất thành công.',
        ], Response::HTTP_OK);
    }

    /**
     * Bước 1 (Quên mật khẩu): Gửi mã OTP 6 chữ số về email (hạn 10 phút, cooldown 60 giây).
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $email = $request->validated('email');
        $user = User::where('email', $email)->first();

        if (!$user) {
            return response()->json([
                'message' => 'Email chưa được đăng ký trong hệ thống.',
            ], Response::HTTP_NOT_FOUND);
        }

        if ($user->isLocked()) {
            return response()->json([
                'message' => 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.',
            ], Response::HTTP_FORBIDDEN);
        }

        $existing = DB::table('password_reset_tokens')->where('email', $user->email)->first();
        if ($existing && $existing->created_at) {
            $elapsedSeconds = Carbon::parse($existing->created_at)->diffInSeconds(now(), false);
            if ($elapsedSeconds >= 0 && $elapsedSeconds < self::OTP_COOLDOWN_SECONDS) {
                $waitSeconds = self::OTP_COOLDOWN_SECONDS - (int) $elapsedSeconds;

                return response()->json([
                    'message' => "Vui lòng đợi {$waitSeconds} giây trước khi yêu cầu mã OTP mới.",
                ], Response::HTTP_TOO_MANY_REQUESTS);
            }
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'token' => Hash::make($otp),
                'created_at' => now(),
                'otp_attempts' => 0,
                'locked_until' => null,
            ]
        );

        try {
            Mail::to($user->email)->send(new ResetPasswordOtpMail(
                userName: $user->name,
                otp: $otp,
                expiresInMinutes: self::OTP_EXPIRE_MINUTES,
            ));
        } catch (Throwable $e) {
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            Log::error('Gửi email OTP đặt lại mật khẩu thất bại', [
                'email' => $user->email,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Không thể gửi email OTP lúc này. Vui lòng thử lại sau.',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return response()->json([
            'message' => 'Mã OTP đặt lại mật khẩu đã được gửi về email của bạn.',
            'expires_in_minutes' => self::OTP_EXPIRE_MINUTES,
        ], Response::HTTP_OK);
    }

    /**
     * Bước 2 (Quên mật khẩu): Xác thực mã OTP trước khi chuyển sang bước nhập mật khẩu mới.
     */
    public function verifyOtp(VerifyOtpRequest $request): JsonResponse
    {
        $validated = $request->validated();

        if (!$this->isValidOtpRecord($validated['email'], $validated['otp'])) {
            return $this->otpFailureResponse($validated['email']);
        }

        return response()->json([
            'message' => 'Mã OTP hợp lệ. Bạn có thể đặt lại mật khẩu mới.',
        ], Response::HTTP_OK);
    }

    /**
     * Bước 3 (Quên mật khẩu): Đặt lại mật khẩu mới bằng email + OTP + password + confirmpassword.
     */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $validated = $request->validated();

        if (!$this->isValidOtpRecord($validated['email'], $validated['otp'])) {
            return $this->otpFailureResponse($validated['email']);
        }

        $user = User::where('email', $validated['email'])->first();
        if (!$user) {
            return response()->json([
                'message' => 'Email chưa được đăng ký trong hệ thống.',
            ], Response::HTTP_NOT_FOUND);
        }

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        // Xóa OTP đã dùng và thu hồi toàn bộ Sanctum token cũ
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();
        $user->tokens()->delete();

        return response()->json([
            'message' => 'Đặt lại mật khẩu thành công. Vui lòng đăng nhập lại bằng mật khẩu mới.',
        ], Response::HTTP_OK);
    }

    /**
     * Kiểm tra mã OTP khớp hash và còn nằm trong thời hạn hiệu lực (10 phút).
     */
    private function isValidOtpRecord(string $email, string $otp): bool
    {
        $record = DB::table('password_reset_tokens')->where('email', $email)->first();

        if (!$record || !$record->created_at) {
            return false;
        }

        if ($this->isOtpLocked($email)) {
            return false;
        }

        if (Carbon::parse($record->created_at)->addMinutes(self::OTP_EXPIRE_MINUTES)->isPast()) {
            return false;
        }

        if (Hash::check($otp, $record->token)) {
            DB::table('password_reset_tokens')
                ->where('email', $email)
                ->update(['otp_attempts' => 0]);

            return true;
        }

        DB::table('password_reset_tokens')->where('email', $email)->increment('otp_attempts');
        DB::table('password_reset_tokens')
            ->where('email', $email)
            ->where('otp_attempts', '>=', self::OTP_MAX_ATTEMPTS)
            ->where(function ($query): void {
                $query->whereNull('locked_until')->orWhere('locked_until', '<=', now());
            })
            ->update(['locked_until' => now()->addMinutes(self::OTP_LOCK_MINUTES)]);

        return false;
    }

    private function isOtpLocked(string $email): bool
    {
        $lockedUntil = DB::table('password_reset_tokens')
            ->where('email', $email)
            ->value('locked_until');

        return $lockedUntil !== null && Carbon::parse($lockedUntil)->isFuture();
    }

    private function otpFailureResponse(string $email): JsonResponse
    {
        if ($this->isOtpLocked($email)) {
            return response()->json([
                'message' => 'Bạn đã nhập sai mã OTP quá nhiều lần. Vui lòng thử lại sau 15 phút.',
            ], Response::HTTP_TOO_MANY_REQUESTS);
        }

        return response()->json([
            'message' => 'Mã OTP không chính xác hoặc đã hết hạn.',
        ], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
}
