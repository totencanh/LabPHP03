<?php
// Trang kiểm tra nhanh kết nối PDO cho FoundIt (xoá hoặc hạn chế truy cập khi deploy thật).
require __DIR__ . '/lib/bootstrap.php';

$version = $pdo->query('SELECT VERSION()')->fetchColumn();
$items   = (int)$pdo->query('SELECT COUNT(*) FROM items')->fetchColumn();
$users   = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
?>
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<title>DB Test · FoundIt</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<main class="wrap">
  <section class="panel" style="max-width:560px;margin:40px auto">
    <h1>✅ Kết nối PDO thành công</h1>
    <table class="table">
      <tr><th>Driver</th><td><?= e($pdo->getAttribute(PDO::ATTR_DRIVER_NAME)) ?></td></tr>
      <tr><th>Server version</th><td><?= e($version) ?></td></tr>
      <tr><th>Database</th><td><?= e($config['db']['name']) ?></td></tr>
      <tr><th>Số tin đăng</th><td><?= $items ?></td></tr>
      <tr><th>Số người dùng</th><td><?= $users ?></td></tr>
    </table>
    <p style="margin-top:16px"><a class="btn" href="index.php">Mở trang FoundIt →</a></p>
  </section>
</main>
</body>
</html>
