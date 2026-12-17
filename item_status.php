<?php
require __DIR__ . '/lib/bootstrap.php';

// O02: chỉ chấp nhận POST + CSRF
if (!is_post()) {
    http_response_code(405);
    header('Allow: POST');
    exit('405 — Method Not Allowed');
}
verify_csrf();

// O01: chỉ chủ tin hoặc admin mới được đổi trạng thái
['item' => $item] = require_item_manager($pdo, $_POST['id'] ?? null);

$newStatus = $item['status'] === 'open' ? 'returned' : 'open';

$stmt = $pdo->prepare('UPDATE items SET status = ? WHERE id = ?');
$stmt->execute([$newStatus, (int)$item['id']]);

if ($newStatus === 'returned') {
    flash('success', 'Đã đánh dấu tin là “Đã trả lại”.');
} else {
    flash('success', 'Đã chuyển lại trạng thái “Đang chờ chủ”.');
}
redirect_to('item.php?id=' . (int)$item['id']);
