<?php
declare(strict_types=1);
// Tạo biến $pdo dùng chung. Mọi trang cần database đều nạp thông qua lib/bootstrap.php.

$db  = $config['db'];
$dsn = "mysql:host={$db['host']};port={$db['port']};dbname={$db['name']};charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $db['user'], $db['pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // mọi lỗi SQL ném PDOException
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // trả về mảng kết hợp theo tên cột
        PDO::ATTR_EMULATE_PREPARES   => false,                  // prepare thật ở MySQL (PARAM_INT chuẩn)
    ]);
} catch (PDOException $ex) {
    error_log('FoundIt DB connection failed: ' . $ex->getMessage()); // chi tiết dành cho dev
    http_response_code(500);
    exit('Không kết nối được cơ sở dữ liệu. Vui lòng thử lại sau.'); // thông báo chung cho user
}
