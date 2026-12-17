<?php
require __DIR__ . '/lib/bootstrap.php';
if (current_user($pdo)) {
    redirect_to('index.php');
}

$username = '';
$error    = '';

if (is_post()) {
    verify_csrf();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    // 1) Tìm tài khoản theo username bằng prepared statement
    $stmt = $pdo->prepare('SELECT id, username, password_hash, role FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    // 2) So khớp bằng password_verify() (A02) và gọi session_regenerate_id(true) (A03)
    if ($user && password_verify($password, $user['password_hash'])) {
        login_user($user);
        flash('success', 'Xin chào ' . $user['username'] . '!');
        redirect_to('index.php');
    }

    // Thông báo chung để không tiết lộ username nào tồn tại (chống user enumeration)
    $error = 'Sai username hoặc mật khẩu.';
}

$pageTitle = 'Đăng nhập';
require __DIR__ . '/partials/header.php';
?>
<section class="auth-box panel">
  <h1>Đăng nhập</h1>
  <?php if ($error !== ''): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
  <?php endif; ?>
  <form method="post" class="form">
    <?= csrf_field() ?>
    <label>Username
      <input name="username" value="<?= e($username) ?>" autocomplete="username" required>
    </label>
    <label>Mật khẩu
      <input name="password" type="password" autocomplete="current-password" required>
    </label>
    <div class="actions">
      <button class="btn block">Đăng nhập</button>
    </div>
  </form>
  <p class="muted center" style="margin-top:16px">Chưa có tài khoản? <a href="register.php">Đăng ký</a></p>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
