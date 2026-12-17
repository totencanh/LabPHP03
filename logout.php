<?php
require __DIR__ . '/lib/bootstrap.php';

// A03: chỉ đăng xuất qua POST + CSRF
if (!is_post()) {
    http_response_code(405);
    header('Allow: POST');
    exit('405 — Method Not Allowed');
}
verify_csrf();

logout_user();
session_start();                 // mở phiên mới sạch chỉ để giữ flash message
session_regenerate_id(true);     // cấp PHPSESSID mới hoàn toàn
flash('success', 'Bạn đã đăng xuất.');
redirect_to('login.php');
