<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Mã OTP đặt lại mật khẩu - CodePass</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; background-color: #f4f6f8; margin: 0; padding: 24px; color: #1f2937;">
    <div style="max-width: 520px; margin: 0 auto; background-color: #ffffff; border-radius: 10px; padding: 28px; border: 1px solid #e5e7eb;">
        <h2 style="margin-top: 0; color: #1d4ed8;">CodePass — Đặt lại mật khẩu</h2>
        <p>Xin chào <strong>{{ $userName }}</strong>,</p>
        <p>Bạn vừa yêu cầu đặt lại mật khẩu cho tài khoản CodePass. Vui lòng sử dụng mã OTP dưới đây để xác thực:</p>

        <div style="text-align: center; margin: 24px 0;">
            <span style="display: inline-block; font-size: 32px; font-weight: bold; letter-spacing: 8px; padding: 14px 28px; background-color: #eff6ff; color: #1d4ed8; border: 1px dashed #93c5fd; border-radius: 8px;">
                {{ $otp }}
            </span>
        </div>

        <p style="font-size: 14px; color: #4b5563;">
            Mã OTP này có hiệu lực trong vòng <strong>{{ $expiresInMinutes }} phút</strong>.
            Tuyệt đối không chia sẻ mã này cho bất kỳ ai.
        </p>
        <p style="font-size: 13px; color: #6b7280; margin-bottom: 0;">
            Nếu bạn không thực hiện yêu cầu này, vui lòng bỏ qua email này.
        </p>
    </div>
</body>
</html>
