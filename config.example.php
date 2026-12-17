<?php
// Thông số cấu hình mẫu cho FoundIt.
// Copy file này thành config.php và sửa phần 'db' cho đúng máy của bạn.
// Không bao giờ commit config.php chứa mật khẩu thật lên GitHub.
return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'foundit',
        'user' => 'root',
        'pass' => '',          // XAMPP mặc định: root, mật khẩu rỗng
    ],
    'upload_max_bytes' => 2 * 1024 * 1024,   // 2 MB
    'per_page'         => 8,                 // 8 tin mỗi trang (L03)
];
