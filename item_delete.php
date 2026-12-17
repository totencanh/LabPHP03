<?php
require __DIR__ . '/lib/bootstrap.php';

// O02: chỉ chấp nhận POST + CSRF
if (!is_post()) {
    http_response_code(405);
    header('Allow: POST');
    exit('405 — Method Not Allowed');
}
verify_csrf();

// O01: chỉ chủ tin hoặc admin mới được xoá
['item' => $item] = require_item_manager($pdo, $_POST['id'] ?? null);

$stmt = $pdo->prepare('DELETE FROM items WHERE id = ?');
$stmt->execute([(int)$item['id']]);

if ($stmt->rowCount() === 1) {
    delete_upload('items', $item['photo']); // O03: xoá file ảnh khỏi uploads/items/
    flash('success', 'Đã xoá tin đăng #' . (int)$item['id'] . '.');
} else {
    flash('error', 'Không tìm thấy tin đăng cần xoá.');
}
redirect_to('index.php');
