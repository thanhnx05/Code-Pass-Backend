<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CodePass RESTful API — Swagger UI</title>
    <link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5/swagger-ui.css">
    <style>
        html, body {
            margin: 0;
            padding: 0;
            background: #1b1f23;
            color: #e6edf3;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        }

        /* Ẩn thanh topbar mặc định của Swagger UI */
        .swagger-ui .topbar {
            display: none;
        }

        /* Dark Mode chuẩn Swagger UI 1 cột */
        .swagger-ui {
            background: #1b1f23;
            color: #e6edf3;
        }

        .swagger-ui .wrapper {
            max-width: 1200px;
            padding: 0 20px;
        }

        /* Info & Markdown */
        .swagger-ui .info {
            margin: 28px 0 18px 0;
        }

        .swagger-ui .info .title {
            color: #f0f6fc;
        }

        .swagger-ui .info .title small.version-stamp {
            background: #238636;
        }

        .swagger-ui .info .base-url,
        .swagger-ui .info p,
        .swagger-ui .info li,
        .swagger-ui .info h1,
        .swagger-ui .info h2,
        .swagger-ui .info h3,
        .swagger-ui .info h4 {
            color: #c9d1d9;
        }

        .swagger-ui .info a {
            color: #58a6ff;
        }

        .swagger-ui .markdown code,
        .swagger-ui .renderedMarkdown code {
            background: #2d333b;
            color: #79c0ff;
            padding: 2px 6px;
            border-radius: 4px;
        }

        .swagger-ui .markdown pre,
        .swagger-ui .renderedMarkdown pre {
            background: #0d1117;
            color: #e6edf3;
            border: 1px solid #30363d;
            border-radius: 6px;
        }

        .swagger-ui .markdown table,
        .swagger-ui .renderedMarkdown table {
            border-collapse: collapse;
            width: 100%;
            margin: 10px 0 16px 0;
        }

        .swagger-ui .markdown table th,
        .swagger-ui .markdown table td,
        .swagger-ui .renderedMarkdown table th,
        .swagger-ui .renderedMarkdown table td {
            border: 1px solid #30363d;
            padding: 8px 12px;
            color: #c9d1d9;
            text-align: left;
        }

        .swagger-ui .markdown table th,
        .swagger-ui .renderedMarkdown table th {
            background: #22272e;
            color: #f0f6fc;
            font-weight: 600;
        }

        .swagger-ui .markdown blockquote,
        .swagger-ui .renderedMarkdown blockquote {
            border-left: 3px solid #388bfd;
            background: #22272e;
            padding: 8px 14px;
            margin: 10px 0;
            color: #c9d1d9;
        }

        /* Servers & Authorize Bar */
        .swagger-ui .scheme-container {
            background: #22272e;
            box-shadow: none;
            border-top: 1px solid #30363d;
            border-bottom: 1px solid #30363d;
            padding: 18px 0;
        }

        .swagger-ui .servers-title,
        .swagger-ui .servers > label {
            color: #e6edf3;
        }

        .swagger-ui .btn.authorize {
            color: #3fb950;
            border-color: #3fb950;
            background: transparent;
        }

        .swagger-ui .btn.authorize svg {
            fill: #3fb950;
        }

        /* Filter by tag */
        .swagger-ui .filter-container {
            background: #1b1f23;
            margin: 14px 0 6px 0;
        }

        .swagger-ui .filter .operation-filter-input {
            background: #0d1117;
            color: #e6edf3;
            border: 1px solid #30363d;
            border-radius: 6px;
        }

        .swagger-ui .filter .operation-filter-input::placeholder {
            color: #8b949e;
        }

        /* Tags */
        .swagger-ui .opblock-tag {
            color: #f0f6fc;
            border-bottom: 1px solid #30363d;
        }

        .swagger-ui .opblock-tag:hover {
            background: rgba(255, 255, 255, 0.03);
        }

        .swagger-ui .opblock-tag small {
            color: #8b949e;
        }

        .swagger-ui svg.arrow,
        .swagger-ui .expand-operation svg {
            fill: #c9d1d9;
        }

        /* Operations */
        .swagger-ui .opblock {
            border-radius: 6px;
            box-shadow: none;
        }

        .swagger-ui .opblock.opblock-get {
            background: rgba(56, 139, 253, 0.08);
            border-color: rgba(56, 139, 253, 0.45);
        }

        .swagger-ui .opblock.opblock-post {
            background: rgba(63, 185, 80, 0.08);
            border-color: rgba(63, 185, 80, 0.45);
        }

        .swagger-ui .opblock.opblock-put {
            background: rgba(210, 153, 34, 0.08);
            border-color: rgba(210, 153, 34, 0.45);
        }

        .swagger-ui .opblock.opblock-patch {
            background: rgba(45, 212, 191, 0.08);
            border-color: rgba(45, 212, 191, 0.45);
        }

        .swagger-ui .opblock.opblock-delete {
            background: rgba(248, 81, 73, 0.08);
            border-color: rgba(248, 81, 73, 0.45);
        }

        .swagger-ui .opblock .opblock-summary-path,
        .swagger-ui .opblock .opblock-summary-path__deprecated {
            color: #f0f6fc;
        }

        .swagger-ui .opblock .opblock-summary-description {
            color: #c9d1d9;
        }

        .swagger-ui .opblock .opblock-section-header {
            background: #22272e;
            box-shadow: none;
            border-top: 1px solid #30363d;
            border-bottom: 1px solid #30363d;
        }

        .swagger-ui .opblock .opblock-section-header h4,
        .swagger-ui .opblock-description-wrapper p,
        .swagger-ui .opblock-title_normal p,
        .swagger-ui .tab li,
        .swagger-ui .response-col_status,
        .swagger-ui .response-col_description,
        .swagger-ui .parameter__name,
        .swagger-ui .parameter__type,
        .swagger-ui .parameter__in,
        .swagger-ui table thead tr th,
        .swagger-ui table thead tr td,
        .swagger-ui .responses-inner h4,
        .swagger-ui .responses-inner h5 {
            color: #e6edf3;
        }

        .swagger-ui .opblock-body pre.microlight,
        .swagger-ui .highlight-code pre.microlight {
            background: #0d1117 !important;
            color: #e6edf3 !important;
            border: 1px solid #30363d;
        }

        .swagger-ui input[type="text"],
        .swagger-ui input[type="password"],
        .swagger-ui input[type="email"],
        .swagger-ui input[type="file"],
        .swagger-ui textarea,
        .swagger-ui select {
            background: #0d1117;
            color: #e6edf3;
            border: 1px solid #30363d;
        }

        .swagger-ui .btn {
            color: #e6edf3;
            border-color: #484f58;
        }

        .swagger-ui .btn.cancel {
            color: #f85149;
            border-color: #f85149;
        }

        .swagger-ui .authorization__btn svg {
            fill: #c9d1d9;
        }

        .swagger-ui .authorization__btn.locked svg {
            fill: #3fb950;
        }

        /* Models & Schemas */
        .swagger-ui section.models {
            border: 1px solid #30363d;
            background: #22272e;
            margin-bottom: 40px;
        }

        .swagger-ui section.models h4,
        .swagger-ui section.models .model-container,
        .swagger-ui .model-title,
        .swagger-ui .model {
            color: #e6edf3;
        }

        .swagger-ui .model-box {
            background: #1b1f23;
        }

        .swagger-ui .prop-type {
            color: #79c0ff;
        }

        /* Authorize Modal */
        .swagger-ui .dialog-ux .modal-ux {
            background: #22272e;
            border: 1px solid #30363d;
            color: #e6edf3;
        }

        .swagger-ui .dialog-ux .modal-ux-header {
            border-bottom: 1px solid #30363d;
        }

        .swagger-ui .dialog-ux .modal-ux-header h3,
        .swagger-ui .dialog-ux .modal-ux-content h4,
        .swagger-ui .dialog-ux .modal-ux-content p,
        .swagger-ui .dialog-ux .modal-ux-content label {
            color: #e6edf3;
        }

        .swagger-ui .dialog-ux .modal-ux-header .close-modal svg {
            fill: #c9d1d9;
        }

        .cp-loading {
            max-width: 1200px;
            margin: 48px auto;
            padding: 0 20px;
            color: #8b949e;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div id="swagger-ui">
        <div class="cp-loading">Đang tải tài liệu OpenAPI từ <code>/docs/api.json</code>...</div>
    </div>

    <script src="https://unpkg.com/swagger-ui-dist@5/swagger-ui-bundle.js"></script>
    <script>
        (function () {
            const TAG_DEFINITIONS = [
                {
                    name: '1. Auth',
                    description: 'Đăng ký, đăng nhập & quên mật khẩu OTP 3 bước (Public — không cần đăng nhập)',
                },
                {
                    name: '2. Common - Account',
                    description: 'Hồ sơ cá nhân, đổi mật khẩu, đăng xuất (Tất cả vai trò đã đăng nhập)',
                },
                {
                    name: '2. Common - Upload',
                    description: 'Upload tập tin 2 bước (Tất cả vai trò đã đăng nhập)',
                },
                {
                    name: '2. Common - Judge0',
                    description: 'Danh sách ngôn ngữ & trạng thái chấm Judge0 (Tất cả vai trò đã đăng nhập)',
                },
                {
                    name: '3. Student - Courses',
                    description: 'Xem khóa học, tham gia bằng mã mời, danh sách sinh viên & BXH lớp',
                },
                {
                    name: '3. Student - Assignments',
                    description: 'Xem danh sách, chi tiết bài tập (test case mẫu) & BXH bài tập',
                },
                {
                    name: '3. Student - Submissions',
                    description: 'Nộp mã nguồn, lịch sử bài nộp, chi tiết & trạng thái chấm',
                },
                {
                    name: '4. Lecturer - Courses',
                    description: 'Quản lý khóa học (CRUD, gỡ sinh viên, mã mời, thùng rác & khôi phục)',
                },
                {
                    name: '4. Lecturer - Assignments',
                    description: 'Quản lý bài tập (CRUD, thùng rác & khôi phục)',
                },
                {
                    name: '4. Lecturer - Test Cases',
                    description: 'Quản lý bộ kiểm thử của bài tập (Lecturer / Admin)',
                },
                {
                    name: '5. Admin - Users',
                    description: 'Quản lý tài khoản, đổi vai trò, khóa/mở khóa (Admin)',
                },
                {
                    name: '5. Admin - Stats',
                    description: 'Thống kê tổng quan & báo cáo theo ngày (Admin)',
                },
                {
                    name: '5. Admin - Judge0 System',
                    description: 'Giám sát & cấu hình hệ thống Judge0 (Admin)',
                },
            ];

            const INFO_DESCRIPTION = [
                'Tài liệu API chính thức cho hệ thống nộp và chấm mã nguồn tự động **CodePass** (tải trực tiếp từ `/docs/api.json`, nhóm theo **Phân quyền → Module → API**).',
                '',
                '### Phân quyền (Authorization)',
                '',
                '| Nhóm Tag | Vai trò được phép | Mô tả |',
                '| :--- | :--- | :--- |',
                '| `1. Auth` | Public (Không cần đăng nhập) | Đăng ký, đăng nhập và quy trình quên mật khẩu OTP 3 bước. |',
                '| `2. Common - ...` | Tất cả vai trò đã đăng nhập | Hồ sơ cá nhân, upload tập tin và metadata Judge0 (`student`, `lecturer`, `admin`). |',
                '| `3. Student - ...` | Luồng Sinh viên (`student` + xem/nộp) | Tham gia lớp bằng mã mời chỉ dành cho `student`; các API đọc/nộp bài hỗ trợ thêm Lecturer/Admin xem & test. |',
                '| `4. Lecturer - ...` | Giảng viên & Admin | Quản lý khóa học, mã mời, bài tập, thùng rác/khôi phục và bộ test case. |',
                '| `5. Admin - ...` | Quản trị viên (`admin`) | Quản lý người dùng, thống kê hệ thống và giám sát/cấu hình Judge0. |',
                '',
                '### Xác thực (Authentication)',
                '',
                '1. Mở mục **`1. Auth`** → chạy **`POST /auth/login`** để lấy `access_token` (nằm trong `data.access_token`).',
                '2. Bấm nút **`Authorize 🔒`** ở góc phải phía trên thanh **Servers**.',
                '3. Dán giá trị `access_token` vào ô **Value** *(không cần nhập tiền tố `Bearer `)* rồi bấm **Authorize**.',
                '4. Đóng hộp thoại và thử trực tiếp (**Try it out**) các API có biểu tượng ổ khóa 🔒 (`2.` → `5.`).',
                '',
                '### Ghi chú',
                '',
                '- **Tài khoản mẫu (mật khẩu chung `123456`)**:',
                '  - Admin: `admin@codepass.vn`',
                '  - Giảng viên: `nguyenvanan@codepass.vn`',
                '  - Sinh viên: `nam.lh@codepass.vn` (MSSV: `SV2026001`)',
                '- **Trường bắt buộc & Enum**: `role` (`student` | `lecturer` | `admin`), `status` bài tập (`draft` | `published` | `closed`), đăng ký & đặt lại mật khẩu yêu cầu `confirmpassword` khớp với `password`.',
                '- Mọi API `/api/*` trả về envelope chuẩn `{ success, statusCode, message, data, meta?, timestamp }`.',
            ].join('\n');

            // Ánh xạ 53/53 endpoints -> { tag, roleLabel, isPublic }
            const ROUTE_RULES = [
                // 1. Auth (Public)
                { method: 'POST', path: '/auth/register', tag: '1. Auth', role: 'PUBLIC', isPublic: true },
                { method: 'POST', path: '/auth/login', tag: '1. Auth', role: 'PUBLIC', isPublic: true },
                { method: 'POST', path: '/auth/forgot-password', tag: '1. Auth', role: 'PUBLIC', isPublic: true },
                { method: 'POST', path: '/auth/verify-otp', tag: '1. Auth', role: 'PUBLIC', isPublic: true },
                { method: 'POST', path: '/auth/reset-password', tag: '1. Auth', role: 'PUBLIC', isPublic: true },

                // 2. Common - Account
                { method: 'GET', path: '/auth/me', tag: '2. Common - Account', role: 'ALL AUTH' },
                { method: 'PUT', path: '/auth/me', tag: '2. Common - Account', role: 'ALL AUTH' },
                { method: 'PATCH', path: '/auth/me', tag: '2. Common - Account', role: 'ALL AUTH' },
                { method: 'PUT', path: '/auth/password', tag: '2. Common - Account', role: 'ALL AUTH' },
                { method: 'POST', path: '/auth/logout', tag: '2. Common - Account', role: 'ALL AUTH' },

                // 2. Common - Upload
                { method: 'POST', path: '/uploads/single', tag: '2. Common - Upload', role: 'ALL AUTH' },
                { method: 'POST', path: '/uploads/multiple', tag: '2. Common - Upload', role: 'ALL AUTH' },

                // 2. Common - Judge0
                { method: 'GET', path: '/judge0/languages', tag: '2. Common - Judge0', role: 'ALL AUTH' },
                { method: 'GET', path: '/judge0/statuses', tag: '2. Common - Judge0', role: 'ALL AUTH' },

                // 3. Student - Courses
                { method: 'GET', path: '/courses', tag: '3. Student - Courses', role: 'ALL AUTH' },
                { method: 'GET', path: '/courses/{course}', tag: '3. Student - Courses', role: 'ALL AUTH' },
                { method: 'POST', path: '/courses/join', tag: '3. Student - Courses', role: 'STUDENT' },
                { method: 'GET', path: '/courses/{course}/students', tag: '3. Student - Courses', role: 'ALL AUTH' },
                { method: 'GET', path: '/courses/{course}/leaderboard', tag: '3. Student - Courses', role: 'ALL AUTH' },

                // 3. Student - Assignments
                { method: 'GET', path: '/assignments', tag: '3. Student - Assignments', role: 'ALL AUTH' },
                { method: 'GET', path: '/assignments/{assignment}', tag: '3. Student - Assignments', role: 'ALL AUTH' },
                { method: 'GET', path: '/assignments/{assignment}/leaderboard', tag: '3. Student - Assignments', role: 'ALL AUTH' },

                // 3. Student - Submissions
                { method: 'POST', path: '/assignments/{assignment}/submit', tag: '3. Student - Submissions', role: 'ALL AUTH' },
                { method: 'GET', path: '/submissions', tag: '3. Student - Submissions', role: 'ALL AUTH' },
                { method: 'GET', path: '/submissions/{submission}', tag: '3. Student - Submissions', role: 'ALL AUTH' },
                { method: 'GET', path: '/submissions/{submission}/status', tag: '3. Student - Submissions', role: 'ALL AUTH' },

                // 4. Lecturer - Courses
                { method: 'POST', path: '/courses', tag: '4. Lecturer - Courses', role: 'LECTURER/ADMIN' },
                { method: 'PUT', path: '/courses/{course}', tag: '4. Lecturer - Courses', role: 'LECTURER/ADMIN' },
                { method: 'DELETE', path: '/courses/{course}', tag: '4. Lecturer - Courses', role: 'LECTURER/ADMIN' },
                { method: 'DELETE', path: '/courses/{course}/students/{user}', tag: '4. Lecturer - Courses', role: 'LECTURER/ADMIN' },
                { method: 'GET', path: '/courses/{course}/invitations', tag: '4. Lecturer - Courses', role: 'LECTURER/ADMIN' },
                { method: 'POST', path: '/courses/{course}/invitations', tag: '4. Lecturer - Courses', role: 'LECTURER/ADMIN' },
                { method: 'PATCH', path: '/courses/{course}/invitations/{invitation}/deactivate', tag: '4. Lecturer - Courses', role: 'LECTURER/ADMIN' },
                { method: 'GET', path: '/courses/trashed', tag: '4. Lecturer - Courses', role: 'LECTURER/ADMIN' },
                { method: 'POST', path: '/courses/{id}/restore', tag: '4. Lecturer - Courses', role: 'LECTURER/ADMIN' },

                // 4. Lecturer - Assignments
                { method: 'POST', path: '/assignments', tag: '4. Lecturer - Assignments', role: 'LECTURER/ADMIN' },
                { method: 'PUT', path: '/assignments/{assignment}', tag: '4. Lecturer - Assignments', role: 'LECTURER/ADMIN' },
                { method: 'DELETE', path: '/assignments/{assignment}', tag: '4. Lecturer - Assignments', role: 'LECTURER/ADMIN' },
                { method: 'GET', path: '/assignments/trashed', tag: '4. Lecturer - Assignments', role: 'LECTURER/ADMIN' },
                { method: 'POST', path: '/assignments/{id}/restore', tag: '4. Lecturer - Assignments', role: 'LECTURER/ADMIN' },

                // 4. Lecturer - Test Cases
                { method: 'GET', path: '/assignments/{assignment}/test-cases', tag: '4. Lecturer - Test Cases', role: 'LECTURER/ADMIN' },
                { method: 'POST', path: '/assignments/{assignment}/test-cases', tag: '4. Lecturer - Test Cases', role: 'LECTURER/ADMIN' },
                { method: 'GET', path: '/test-cases/{testCase}', tag: '4. Lecturer - Test Cases', role: 'LECTURER/ADMIN' },
                { method: 'PUT', path: '/test-cases/{testCase}', tag: '4. Lecturer - Test Cases', role: 'LECTURER/ADMIN' },
                { method: 'PATCH', path: '/test-cases/{testCase}', tag: '4. Lecturer - Test Cases', role: 'LECTURER/ADMIN' },
                { method: 'DELETE', path: '/test-cases/{testCase}', tag: '4. Lecturer - Test Cases', role: 'LECTURER/ADMIN' },

                // 5. Admin - Users
                { method: 'GET', path: '/admin/users', tag: '5. Admin - Users', role: 'ADMIN' },
                { method: 'PATCH', path: '/admin/users/{user}/role', tag: '5. Admin - Users', role: 'ADMIN' },
                { method: 'PATCH', path: '/admin/users/{user}/lock', tag: '5. Admin - Users', role: 'ADMIN' },
                { method: 'PATCH', path: '/admin/users/{user}/unlock', tag: '5. Admin - Users', role: 'ADMIN' },

                // 5. Admin - Stats
                { method: 'GET', path: '/admin/stats', tag: '5. Admin - Stats', role: 'ADMIN' },
                { method: 'GET', path: '/admin/stats/daily', tag: '5. Admin - Stats', role: 'ADMIN' },

                // 5. Admin - Judge0 System
                { method: 'GET', path: '/admin/judge0/monitor', tag: '5. Admin - Judge0 System', role: 'ADMIN' },
                { method: 'GET', path: '/admin/judge0/config', tag: '5. Admin - Judge0 System', role: 'ADMIN' },
                { method: 'PUT', path: '/admin/judge0/config', tag: '5. Admin - Judge0 System', role: 'ADMIN' },
            ];

            const ruleMap = new Map();
            ROUTE_RULES.forEach((r) => {
                ruleMap.set(r.method + ' ' + r.path, r);
            });

            function transformSpec(rawSpec) {
                const spec = JSON.parse(JSON.stringify(rawSpec));

                spec.info = spec.info || {};
                spec.info.title = 'CodePass RESTful API';
                spec.info.description = INFO_DESCRIPTION;

                spec.servers = [
                    {
                        url: window.location.origin + '/api',
                        description: 'Local Development',
                    },
                ];

                spec.components = spec.components || {};
                spec.components.securitySchemes = {
                    ...(spec.components.securitySchemes || {}),
                    bearerAuth: {
                        type: 'http',
                        scheme: 'bearer',
                        bearerFormat: 'Sanctum Token',
                        description: 'Dán access_token từ POST /auth/login (không cần tiền tố Bearer).',
                    },
                };

                spec.tags = TAG_DEFINITIONS.map((t) => ({ ...t }));

                const httpMethods = ['get', 'post', 'put', 'patch', 'delete', 'options', 'head'];
                Object.entries(spec.paths || {}).forEach(([path, pathItem]) => {
                    if (!pathItem || typeof pathItem !== 'object') return;

                    httpMethods.forEach((method) => {
                        const op = pathItem[method];
                        if (!op) return;

                        const rule = ruleMap.get(method.toUpperCase() + ' ' + path);
                        if (rule) {
                            op.tags = [rule.tag];
                            op.security = rule.isPublic ? [] : [{ bearerAuth: [] }];
                            const rawSummary = (op.summary || '').trim();
                            if (rawSummary && !rawSummary.startsWith('[')) {
                                op.summary = '[' + rule.role + '] ' + rawSummary;
                            }
                        } else {
                            op.security = [{ bearerAuth: [] }];
                        }
                    });
                });

                return spec;
            }

            async function initSwagger() {
                try {
                    const res = await fetch('/docs/api.json', {
                        headers: { 'Accept': 'application/json' },
                    });
                    if (!res.ok) {
                        throw new Error('HTTP ' + res.status);
                    }

                    const rawSpec = await res.json();
                    const spec = transformSpec(rawSpec);

                    SwaggerUIBundle({
                        spec,
                        dom_id: '#swagger-ui',
                        deepLinking: true,
                        docExpansion: 'none',
                        filter: true,
                        persistAuthorization: true,
                        displayRequestDuration: true,
                        defaultModelsExpandDepth: 1,
                        defaultModelExpandDepth: 2,
                        presets: [
                            SwaggerUIBundle.presets.apis,
                        ],
                        layout: 'BaseLayout',
                        requestInterceptor: (req) => {
                            if (req.url && req.url.startsWith('http://localhost/api')) {
                                req.url = window.location.origin + '/api' + req.url.slice('http://localhost/api'.length);
                            }
                            if (req.headers && !req.headers['Accept'] && !req.headers['accept']) {
                                req.headers['Accept'] = 'application/json';
                            }
                            return req;
                        },
                    });
                } catch (err) {
                    document.getElementById('swagger-ui').innerHTML =
                        '<div class="cp-loading" style="color:#f85149;">Không thể tải OpenAPI spec từ <code>/docs/api.json</code>: ' +
                        String(err.message || err) + '</div>';
                }
            }

            initSwagger();
        })();
    </script>
</body>
</html>
