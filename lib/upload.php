<?php
declare(strict_types=1);
// Nhận ảnh từ người dùng qua "năm cửa" (C03):
// 1) Không lỗi upload + is_uploaded_file()
// 2) Không vượt quá dung lượng (<= 2 MB)
// 3) Kiểu MIME thật đọc bằng finfo nằm trong whitelist JPG/PNG/WEBP
// 4) Đặt tên file mới ngẫu nhiên bằng random_bytes(16) + đuôi từ whitelist
// 5) Di chuyển vào thư mục uploads/<folder> bằng move_uploaded_file()

const ALLOWED_IMAGE_TYPES = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];

/**
 * Kiểm tra trước 3 cửa đầu (không ghi file lên ổ đĩa) để báo lỗi form ngay lập tức
 * mà không tạo file mồ côi khi các trường văn bản khác bị lỗi.
 *
 * @return array{ok: bool, has_file: bool, ext: ?string, error: ?string}
 */
function validate_uploaded_image(?array $file, int $maxBytes, bool $required = false): array
{
    if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        if ($required) {
            return ['ok' => false, 'has_file' => false, 'ext' => null, 'error' => 'Vui lòng chọn ảnh món đồ.'];
        }
        return ['ok' => true, 'has_file' => false, 'ext' => null, 'error' => null];
    }

    // Cửa 1: lỗi upload từ PHP/server (kể cả vượt upload_max_filesize trong php.ini)
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        return ['ok' => false, 'has_file' => true, 'ext' => null, 'error' => 'Ảnh vượt quá giới hạn dung lượng của server.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string)$file['tmp_name'])) {
        return ['ok' => false, 'has_file' => true, 'ext' => null, 'error' => 'Upload thất bại (mã lỗi ' . (int)$file['error'] . ').'];
    }

    // Cửa 2: dung lượng do server đo
    if ((int)$file['size'] > $maxBytes) {
        $mb = round($maxBytes / 1024 / 1024, 1);
        return ['ok' => false, 'has_file' => true, 'ext' => null, 'error' => "Ảnh vượt quá {$mb} MB."];
    }

    // Cửa 3: kiểu THẬT của file đọc từ nội dung bằng finfo (không tin $_FILES['type'] hay tên gốc)
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file((string)$file['tmp_name']);
    if (!is_string($mime) || !isset(ALLOWED_IMAGE_TYPES[$mime])) {
        return ['ok' => false, 'has_file' => true, 'ext' => null, 'error' => 'Chỉ chấp nhận ảnh JPG, PNG hoặc WEBP.'];
    }

    return ['ok' => true, 'has_file' => true, 'ext' => ALLOWED_IMAGE_TYPES[$mime], 'error' => null];
}

/**
 * Lưu ảnh qua đầy đủ năm cửa.
 *
 * @return array{ok: bool, name: ?string, error: ?string}
 */
function save_uploaded_image(?array $file, string $folder, int $maxBytes, bool $required = false): array
{
    $check = validate_uploaded_image($file, $maxBytes, $required);
    if (!$check['ok']) {
        return ['ok' => false, 'name' => null, 'error' => $check['error']];
    }
    if (!$check['has_file']) {
        return ['ok' => true, 'name' => null, 'error' => null];
    }

    // Cửa 4: tên file mới ngẫu nhiên (32 ký tự hex) + đuôi từ whitelist
    $name = bin2hex(random_bytes(16)) . '.' . $check['ext'];

    // Cửa 5: di chuyển vào thư mục đích uploads/<folder>/
    $dir = __DIR__ . '/../uploads/' . $folder;
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        return ['ok' => false, 'name' => null, 'error' => 'Không tạo được thư mục lưu ảnh.'];
    }
    if (!move_uploaded_file((string)$file['tmp_name'], $dir . '/' . $name)) {
        return ['ok' => false, 'name' => null, 'error' => 'Không lưu được ảnh.'];
    }

    return ['ok' => true, 'name' => $name, 'error' => null];
}

/** Xoá ảnh cũ. basename() ngăn path traversal ra ngoài uploads/. */
function delete_upload(string $folder, ?string $name): void
{
    if ($name === null || $name === '') {
        return;
    }
    $path = __DIR__ . '/../uploads/' . $folder . '/' . basename($name);
    if (is_file($path)) {
        unlink($path);
    }
}

function upload_url(string $folder, ?string $name): ?string
{
    return $name ? 'uploads/' . $folder . '/' . rawurlencode(basename($name)) : null;
}
