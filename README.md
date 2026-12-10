# CodePass Backend (Laravel 12 + Sanctum + Judge0)

Hệ thống RESTful API cho ứng dụng nộp và chấm mã nguồn lập trình tự động **CodePass**.

---

## 1. Tài liệu API tự động (OpenAPI / Scramble)

Sau khi khởi động server Laravel, mở trình duyệt tại:

- **Giao diện tài liệu API:** http://127.0.0.1:8000/docs/api#/
- **File đặc tả OpenAPI JSON:** http://127.0.0.1:8000/docs/api.json

---

## 2. Yêu cầu môi trường

- **PHP** >= 8.2 (kèm Composer)
- **MySQL 8.0** (trên Windows là service `MySQL80`, cổng `3306`, database `codepass`)
- **Docker Desktop** (chạy **Judge0 Sandbox** ở cổng `2358` trong thư mục `../judge0-server`)

---

## 3. Cài đặt lần đầu

Mở PowerShell tại thư mục `CodePass-backend`:

```powershell
# 1. Cài dependencies PHP
composer install

# 2. Tạo file .env từ mẫu (nếu chưa có)
Copy-Item .env.example .env

# 3. Sinh APP_KEY
php artisan key:generate

# 4. Tạo liên kết storage (nếu dùng UPLOAD_DRIVER=local)
php artisan storage:link

# 5. Chạy migrations & thêm dữ liệu mẫu (roles, users, 10 bản ghi mỗi bảng nghiệp vụ)
php artisan migrate
php artisan db:seed
```

### Cấu hình biến môi trường quan trọng trong `.env`

```env
# Database MySQL
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=codepass
DB_USERNAME=root
DB_PASSWORD=

# Queue bất đồng bộ cho chấm bài Judge0
QUEUE_CONNECTION=database

# Judge0 Sandbox
JUDGE0_API_URL=http://localhost:2358
JUDGE0_API_KEY=

# Upload ảnh/file (local hoặc cloudinary)
UPLOAD_DRIVER=cloudinary
CLOUDINARY_CLOUD_NAME=
CLOUDINARY_API_KEY=
CLOUDINARY_API_SECRET=
CLOUDINARY_BASE_FOLDER=codepass

# CORS cho Frontend (React / Vue / Next.js)
CORS_ALLOWED_ORIGINS=http://localhost:3000,http://localhost:5173,http://127.0.0.1:3000,http://127.0.0.1:5173

# Gmail SMTP cho luồng Quên mật khẩu OTP (dùng App Password 16 ký tự)
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your_gmail@gmail.com
MAIL_PASSWORD=your_16_char_app_password
MAIL_FROM_ADDRESS="your_gmail@gmail.com"
MAIL_FROM_NAME="CodePass"
```

---

## 4. Các lệnh khởi động hệ thống (Chạy hàng ngày)

### Bước 1: Bật MySQL80 (Windows)
Mở PowerShell bằng quyền **Administrator** (hoặc bật trong `services.msc`):
```powershell
Start-Service MySQL80
```

### Bước 2: Bật Judge0 Docker (nếu cần chấm bài tự động)
Mở **Docker Desktop**, sau đó chạy tại thư mục `judge0-server`:
```powershell
cd "E:\Documents\CodePass Laravel\judge0-server"
docker compose up -d
```
Kiểm tra Judge0 đã sẵn sàng:
```powershell
curl.exe -s http://localhost:2358/about
```

### Bước 3: Chạy Laravel Server & Queue Worker (2 terminal song song)
Mở **2 terminal** tại `E:\Documents\CodePass Laravel\CodePass-backend`:

- **Terminal 1 (HTTP API Server):**
```powershell
php artisan serve
```
Server chạy tại `http://127.0.0.1:8000` (tài liệu API tại http://127.0.0.1:8000/docs/api#/).

- **Terminal 2 (Queue Worker chấm bài nền):**
```powershell
php artisan queue:work
```
*(Nếu chỉ muốn chấm hết các bài đang chờ rồi tự tắt: `php artisan queue:work --stop-when-empty`)*

---

## 5. Các lệnh hữu ích khác

```powershell
# Xóa cache cấu hình / route sau khi sửa .env
php artisan config:clear
php artisan cache:clear

# Xem danh sách toàn bộ API routes
php artisan route:list --path=api

# Chạy toàn bộ test PHPUnit (không cần Docker Judge0)
php artisan test tests/Feature/PasswordResetTest.php tests/Feature/CourseManagementExtensionTest.php tests/Feature/ListPaginationAndFilterTest.php tests/Feature/TransformResponseMiddlewareTest.php tests/Feature/ApiSecurityAndAuthorizationTest.php tests/Feature/AccountManagementTest.php tests/Feature/LeaderboardAndAdminSystemTest.php tests/Unit/ExampleTest.php tests/Feature/ExampleTest.php

# Chạy test chấm bài thực tế với Judge0 Docker (yêu cầu Docker Judge0 đang bật)
php artisan test tests/Feature/Judge0GradingTest.php
```

---

## 6. Tài khoản mẫu (sau khi chạy `php artisan db:seed`)

Mật khẩu mặc định cho tất cả tài khoản mẫu: **`123456`**

| Vai trò | Email | MSSV |
|---|---|---|
| **Admin** | `admin@codepass.vn` | — |
| **Lecturer** | `nguyenvanan@codepass.vn` | — |
| **Lecturer** | `tranthibinh@codepass.vn` | — |
| **Student** | `nam.lh@codepass.vn` | `SV2026001` |
| **Student** | `tuan.pm@codepass.vn` | `SV2026002` |
| **Student** | `mai.vt@codepass.vn` | `SV2026003` |
| **Student** | `huy.dq@codepass.vn` | `SV2026004` |
| **Student** | `linh.ht@codepass.vn` | `SV2026005` |
