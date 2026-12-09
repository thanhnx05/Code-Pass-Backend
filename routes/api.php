<?php

/*
|--------------------------------------------------------------------------
| API Routes - CodePass
|--------------------------------------------------------------------------
|
| Hệ thống RESTful API cho ứng dụng nộp và chấm mã nguồn tự động CodePass.
| Các nhóm route được tách theo từng phân hệ trong routes/api/*.php để
| 5 thành viên phát triển và merge PR vào nhánh develop không bị xung đột.
|
*/

foreach ([
    __DIR__ . '/api/auth.php',
    __DIR__ . '/api/courses.php',
    __DIR__ . '/api/assignments.php',
    __DIR__ . '/api/submissions.php',
    __DIR__ . '/api/admin.php',
] as $moduleRouteFile) {
    if (file_exists($moduleRouteFile)) {
        require $moduleRouteFile;
    }
}
