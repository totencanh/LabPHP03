<?php
declare(strict_types=1);

/* ---------- Whitelist danh mục và trạng thái (FoundIt) ---------- */

const CATEGORIES = [
    'electronics' => 'Đồ điện tử',
    'documents'   => 'Giấy tờ / thẻ',
    'wallet'      => 'Ví / tiền',
    'clothing'    => 'Quần áo / balo',
    'other'       => 'Khác',
];

const STATUSES = [
    'open'     => 'Đang chờ chủ',
    'returned' => 'Đã trả lại',
];

const STATUS_FILTERS = [
    'open'     => 'Đang chờ chủ',
    'returned' => 'Đã trả lại',
    'all'      => 'Mọi trạng thái',
];

/** Escape mọi dữ liệu trước khi in ra HTML (S01 — chống XSS). */
function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Chuyển hướng 303 rồi dừng hẳn (Post/Redirect/Get). */
function redirect_to(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Gọi ở đầu mọi nhánh POST. Sai hoặc thiếu token -> 403 và dừng. */
function verify_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(403);
        exit('403 — CSRF token không hợp lệ. Hãy tải lại trang và thử lại.');
    }
}

/* ---------- Flash message (hiện 1 lần sau redirect) ---------- */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

/* ---------- Helpers hiển thị FoundIt ---------- */

function category_label(string $key): string
{
    return CATEGORIES[$key] ?? 'Khác';
}

function status_label(string $key): string
{
    return STATUSES[$key] ?? $key;
}

function format_date_vn(string $date): string
{
    $ts = strtotime($date);
    return $ts !== false ? date('d/m/Y', $ts) : $date;
}

/* ---------- Validation tin nhặt được đồ (dùng chung cho create & edit) ---------- */

/**
 * Kiểm tra dữ liệu tin đăng theo rule C01:
 * - title: 3–120 ký tự (mb_strlen)
 * - description: 10–1000 ký tự (mb_strlen)
 * - location: 2–100 ký tự (mb_strlen)
 * - category: nằm trong whitelist CATEGORIES
 * - found_date: đúng định dạng Y-m-d hợp lệ và không ở tương lai
 *
 * @return array{errors: array<string, string>, data: array<string, string>}
 */
function validate_item(array $input): array
{
    $errors      = [];
    $title       = trim((string)($input['title'] ?? ''));
    $description = trim((string)($input['description'] ?? ''));
    $category    = trim((string)($input['category'] ?? ''));
    $location    = trim((string)($input['location'] ?? ''));
    $foundDate   = trim((string)($input['found_date'] ?? ''));

    $titleLen = mb_strlen($title, 'UTF-8');
    if ($titleLen < 3 || $titleLen > 120) {
        $errors['title'] = 'Tiêu đề từ 3 đến 120 ký tự.';
    }

    if (!isset(CATEGORIES[$category])) {
        $errors['category'] = 'Vui lòng chọn danh mục hợp lệ.';
    }

    $locLen = mb_strlen($location, 'UTF-8');
    if ($locLen < 2 || $locLen > 100) {
        $errors['location'] = 'Nơi nhặt được từ 2 đến 100 ký tự.';
    }

    $descLen = mb_strlen($description, 'UTF-8');
    if ($descLen < 10 || $descLen > 1000) {
        $errors['description'] = 'Mô tả từ 10 đến 1000 ký tự.';
    }

    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $foundDate);
    if ($dt === false || $dt->format('Y-m-d') !== $foundDate) {
        $errors['found_date'] = 'Ngày nhặt được không hợp lệ (định dạng YYYY-MM-DD).';
    } elseif ($foundDate > date('Y-m-d')) {
        $errors['found_date'] = 'Ngày nhặt được không thể ở tương lai.';
    }

    return [
        'errors' => $errors,
        'data'   => [
            'title'       => $title,
            'description' => $description,
            'category'    => $category,
            'location'    => $location,
            'found_date'  => $foundDate,
        ],
    ];
}
