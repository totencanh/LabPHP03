<?php
declare(strict_types=1);
// Mọi trang require file này ở DÒNG ĐẦU, trước khi in bất kỳ HTML nào.

date_default_timezone_set('Asia/Ho_Chi_Minh');

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
]);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$configPath = __DIR__ . '/../config.php';
if (!is_file($configPath)) {
    http_response_code(500);
    exit('Thiếu file config.php. Hãy copy config.example.php thành config.php và cấu hình DB.');
}
$config = require $configPath;

require_once __DIR__ . '/functions.php';
require __DIR__ . '/db.php';            // tạo $pdo
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/upload.php';
