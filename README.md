# CodePass Backend (Laravel 12 + Sanctum + Judge0)

Hệ thống RESTful API cho ứng dụng nộp và chấm mã nguồn lập trình tự động **CodePass**.

---

## 1. Tài liệu API & Swagger UI

Sau khi khởi động server (qua Docker Compose hoặc PHP local), mở trình duyệt tại:

- **Swagger UI (giao diện Dark Mode, chia theo Phân quyền → Module → API):** http://127.0.0.1:8000/swagger
  - Cách test nhanh trên Swagger UI: mở mục **`1. Auth`** → chạy **`POST /auth/login`** để lấy `access_token` → bấm nút **`Authorize 🔒`** góc trên bên phải thanh `Servers` → dán token (không cần chữ `Bearer`) để thử toàn bộ các API có phân quyền (`2. Common`, `3. Student`, `4. Lecturer`, `5. Admin`).
- **Tài liệu Scramble mặc định:** http://127.0.0.1:8000/docs/api#/
- **File đặc tả OpenAPI JSON:** http://127.0.0.1:8000/docs/api.json

---

## 2. Yêu cầu môi trường

- **Nếu chạy bằng Docker Compose (Khuyên dùng cho cả nhóm):** chỉ cần cài **Docker Desktop** (để chạy cả `codepass-backend` ở cổng `8000` và **Judge0 Sandbox** ở cổng `2358` trong thư mục `../judge0-server`).
- **Nếu chạy PHP trực tiếp trên máy:** **PHP** >= 8.2 (bật `pdo_mysql`, `openssl`) + **Composer**.
- **Database:** Dùng chung **TiDB Cloud Starter** (MySQL 8 + TLS) hoặc MySQL 8.0 local (service `MySQL80` trên Windows).

---

## 3. Cài đặt lần đầu & Cấu hình `.env`

Mở PowerShell tại thư mục `CodePass-backend`:

```powershell
# 1. Tạo file .env từ mẫu (nếu chưa có)
Copy-Item .env.example .env

# 2. Nếu chạy PHP trực tiếp (không cần nếu chỉ dùng Docker Compose):
composer install
php artisan key:generate
php artisan storage:link
```

> Lưu ý: Nếu nhóm đang dùng chung Database Online **TiDB Cloud Starter** (dữ liệu bảng và dữ liệu mẫu đã được migrate & seed sẵn), thành viên mới **không cần** chạy lại `php artisan migrate --seed`. Chỉ chạy khi tự khởi tạo một database trống mới.

### Cấu hình biến môi trường trong `.env` (dùng chung Database Online TiDB Cloud)

```env
APP_KEY=base64:... # Chạy php artisan key:generate để sinh nếu chưa có

# Database Online - TiDB Cloud Starter (MySQL 8 + TLS)
DB_CONNECTION=mysql
DB_HOST=gateway01.ap-southeast-1.prod.aws.tidbcloud.com
DB_PORT=4000
DB_DATABASE=codepass
DB_USERNAME=4XWgExTU4TXZyAS.root
DB_PASSWORD=<lien_he_nhom_de_lay_mat_khau>
MYSQL_ATTR_SSL_CA=certs/isrgrootx1.pem

# Dùng sync khi cả nhóm dev nối chung 1 DB online (tránh tranh job Judge0 giữa các máy)
QUEUE_CONNECTION=sync

# Judge0 Sandbox (Docker Compose tự override thành http://host.docker.internal:2358 trong container)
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

## 4. Hướng dẫn kết nối DBeaver tới Database Online (TiDB Cloud)

Để xem bảng, dữ liệu và truy vấn trực tiếp trên **DBeaver**:

1. Mở **DBeaver** → bấm **New Database Connection** (biểu tượng ổ cắm có dấu `+`, hoặc `Ctrl + N`).
2. Chọn **MySQL** (hoặc **TiDB** nếu bản DBeaver của bạn có sẵn) → bấm **Next**. *(Nếu DBeaver hỏi tải driver `mysql-connector-j`, bấm **Download**.)*
3. Tại tab **Main**, điền các thông số sau:
   - **Connect by:** `Host`
   - **Server Host:** `gateway01.ap-southeast-1.prod.aws.tidbcloud.com`
   - **Port:** `4000`
   - **Database:** `codepass`
   - **Username:** `4XWgExTU4TXZyAS.root`
   - **Password:** *nhập mật khẩu DB nhóm gửi riêng* (tích **Save password** nếu muốn lưu)
4. Chuyển sang tab **SSL**:
   - Tích chọn **Use SSL**.
   - Chọn **SSL mode:** `VERIFY_CA` (hoặc `REQUIRED`).
   - Tại **CA Certificate** (hoặc **Root certificate**), bấm **Browse...** và trỏ tới file chứng chỉ có sẵn trong repo:
     `CodePass-backend/certs/isrgrootx1.pem`
5. *(Nếu báo lỗi `Public Key Retrieval is not allowed` khi test)*: chuyển sang tab **Driver properties**, tìm dòng **`allowPublicKeyRetrieval`** và đổi giá trị thành **`true`** (đồng thời đảm bảo **`useSSL`** là **`true`**).
6. Bấm **Test Connection...** ở góc dưới trái → thấy báo **Connected** là thành công → bấm **Finish**.

---

## 5. Khởi động hệ thống

### Bước 1: Bật Judge0 Docker (nếu cần test chấm bài tự động)
Mở **Docker Desktop**, sau đó chạy tại thư mục `judge0-server`:
```powershell
cd "E:\Documents\CodePass Laravel\judge0-server"
docker compose up -d
```
Kiểm tra Judge0 đã sẵn sàng:
```powershell
curl.exe -s http://localhost:2358/about
```

### Bước 2: Chạy CodePass Backend (chọn 1 trong 2 cách)

#### Cách 1: Chạy bằng Docker Compose (Khuyên dùng)
Tại thư mục `CodePass-backend`:
```powershell
# Build image và chạy ngầm ở cổng http://127.0.0.1:8000
docker compose up -d --build

# Kiểm tra trạng thái container (healthy) & xem log
docker compose ps
docker compose logs -f app

# Dừng container
docker compose down
```
*(Nếu chuyển `QUEUE_CONNECTION=database` và muốn bật thêm worker xử lý hàng đợi trong Docker, chạy: `docker compose --profile queue up -d`.)*

#### Cách 2: Chạy trực tiếp bằng PHP trên máy (không dùng container app)
```powershell
# Terminal 1: HTTP API Server (http://127.0.0.1:8000)
php artisan serve

# Terminal 2 (chỉ cần nếu đặt QUEUE_CONNECTION=database):
php artisan queue:work
```
*(Sau khi khởi động bằng một trong hai cách trên, truy cập Swagger UI tại http://127.0.0.1:8000/swagger.)*

---

## 6. Các lệnh hữu ích khác

```powershell
# Xóa cache cấu hình / route sau khi sửa .env
php artisan config:clear
php artisan cache:clear

# Xem danh sách toàn bộ API routes
php artisan route:list --path=api

# Chạy toàn bộ test PHPUnit (không cần Docker Judge0)
php artisan test tests/Unit/ExampleTest.php tests/Feature/ExampleTest.php tests/Feature/PasswordResetTest.php tests/Feature/CourseManagementExtensionTest.php tests/Feature/AccountManagementTest.php tests/Feature/ApiSecurityAndAuthorizationTest.php tests/Feature/LeaderboardAndAdminSystemTest.php tests/Feature/ListPaginationAndFilterTest.php tests/Feature/TransformResponseMiddlewareTest.php tests/Feature/SwaggerUiTest.php

# Chạy test chấm bài thực tế với Judge0 Docker (yêu cầu Docker Judge0 đang bật)
php artisan test tests/Feature/Judge0GradingTest.php
```

---

## 7. Tài khoản mẫu (mặc định khi chạy `php artisan db:seed`)

Mật khẩu mặc định cho tất cả tài khoản mẫu: **`123456`**

| Vai trò | Email mặc định trong `UserSeeder` | MSSV |
|---|---|---|
| **Admin** | `admin@codepass.vn` | — |
| **Lecturer** | `nguyenvanan@codepass.vn` | — |
| **Lecturer** | `tranthibinh@codepass.vn` | — |
| **Student** | `nam.lh@codepass.vn` | `SV2026001` |
| **Student** | `tuan.pm@codepass.vn` | `SV2026002` |
| **Student** | `mai.vt@codepass.vn` | `SV2026003` |
| **Student** | `huy.dq@codepass.vn` | `SV2026004` |
| **Student** | `linh.ht@codepass.vn` | `SV2026005` |

> Ghi chú: Nếu nhóm dùng chung DB online TiDB Cloud, email đăng nhập có thể đã được cập nhật trực tiếp trên DB (ví dụ `admin@gmail.com`, `gv01@gmail.com`, `test01@gmail.com` — giữ nguyên mật khẩu `123456`).
