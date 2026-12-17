<?php
declare(strict_types=1);
// Authentication (bạn là ai?) và Authorization hai lớp: RBAC (role) + Ownership (chủ tin đăng).

/** Ghi người dùng vào session sau khi password_verify thành công. */
function login_user(array $user): void
{
    session_regenerate_id(true);              // cấp mã PHPSESSID mới: chống session fixation
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['role']    = $user['role'];
}

/** Xoá phiên ở cả hai đầu: dữ liệu trên server và cookie trên trình duyệt. */
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 3600,
            $p['path'],
            $p['domain'],
            $p['secure'],
            $p['httponly']
        );
    }
    session_destroy();
}

/**
 * Đọc lại người dùng đang đăng nhập từ DB mỗi request (có static cache trong 1 request).
 * Nhờ đọc lại DB, khi admin hạ quyền hoặc xoá tài khoản, thay đổi có hiệu lực ngay lập tức.
 */
function current_user(PDO $pdo): ?array
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    if (empty($_SESSION['user_id'])) {
        return $cache = null;
    }
    $stmt = $pdo->prepare('SELECT id, username, email, full_name, role, avatar FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        logout_user();
        return $cache = null;
    }
    $_SESSION['role'] = $user['role'];
    return $cache = $user;
}

/** Hiển thị trang lỗi HTTP chuẩn (403 / 404) rồi dừng thực thi. */
function render_error_page(PDO $pdo, int $code, string $heading, string $message): never
{
    http_response_code($code);
    $pageTitle = $heading;
    require __DIR__ . '/../partials/header.php';
    echo '<section class="panel center error-box">'
        . '<h1>' . e($heading) . '</h1>'
        . '<p>' . e($message) . '</p>'
        . '<p><a class="btn" href="index.php">Về danh sách</a></p>'
        . '</section>';
    require __DIR__ . '/../partials/footer.php';
    exit;
}

/** Gác cửa Authentication: chưa đăng nhập -> chuyển về login.php (303). */
function require_login(PDO $pdo): array
{
    $user = current_user($pdo);
    if ($user === null) {
        flash('error', 'Vui lòng đăng nhập để tiếp tục.');
        redirect_to('login.php');
    }
    return $user;
}

/** Gác cửa RBAC: đã đăng nhập nhưng sai vai trò -> HTTP 403 Forbidden. */
function require_role(PDO $pdo, string $role): array
{
    $user = require_login($pdo);
    if ($user['role'] !== $role) {
        render_error_page(
            $pdo,
            403,
            '403',
            'Bạn không có quyền truy cập trang quản trị này.'
        );
    }
    return $user;
}

function is_admin(?array $user): bool
{
    return $user !== null && $user['role'] === 'admin';
}

/**
 * Kiểm tra quyền quản lý một tin đăng (O01):
 * - Admin được quản lý mọi tin
 * - Người dùng thường chỉ được quản lý tin do chính mình đăng (user_id khớp)
 */
function can_manage_item(?array $user, array $item): bool
{
    if ($user === null) {
        return false;
    }
    if ($user['role'] === 'admin') {
        return true;
    }
    return (int)$item['user_id'] === (int)$user['id'];
}

/**
 * Tìm một tin đăng theo id; id không hợp lệ hoặc không tồn tại -> HTTP 404 (D01).
 */
function find_item_or_404(PDO $pdo, mixed $rawId, bool $withOwner = false): array
{
    $id = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $item = false;
    if ($id !== false) {
        $sql = $withOwner
            ? 'SELECT i.*, u.username, u.full_name, u.email, u.avatar
               FROM items i
               JOIN users u ON u.id = i.user_id
               WHERE i.id = ?'
            : 'SELECT * FROM items WHERE id = ?';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id]);
        $item = $stmt->fetch();
    }
    if (!$item) {
        render_error_page($pdo, 404, '404', 'Tin đăng không tồn tại hoặc đã bị xoá.');
    }
    return $item;
}

/**
 * Hàm gác cửa tổng hợp cho sửa / đổi trạng thái / xoá tin (O01):
 * 1) Chưa đăng nhập -> chuyển login.php
 * 2) id không hợp lệ hoặc không có trong DB -> HTTP 404
 * 3) Không phải chủ tin và không phải admin -> HTTP 403
 *
 * @return array{user: array, item: array}
 */
function require_item_manager(PDO $pdo, mixed $rawId): array
{
    $user = require_login($pdo);
    $item = find_item_or_404($pdo, $rawId);
    if (!can_manage_item($user, $item)) {
        render_error_page(
            $pdo,
            403,
            '403',
            'Bạn chỉ được sửa hoặc xoá tin đăng của chính mình.'
        );
    }
    return ['user' => $user, 'item' => $item];
}
