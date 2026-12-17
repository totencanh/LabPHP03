<?php
require __DIR__ . '/lib/bootstrap.php';

// Gác cửa O01: chưa login -> login.php; id sai/không có -> 404; không phải chủ tin hoặc admin -> 403
['user' => $me, 'item' => $item] = require_item_manager($pdo, $_GET['id'] ?? null);

$data = [
    'title'       => $item['title'],
    'description' => $item['description'],
    'category'    => $item['category'],
    'location'    => $item['location'],
    'found_date'  => $item['found_date'],
];
$errors = [];

if (is_post()) {
    verify_csrf();
    $result = validate_item($_POST);
    $errors = $result['errors'];
    $data   = $result['data'];

    // Thay ảnh là tuỳ chọn khi sửa tin ($required = false)
    $photoCheck = validate_uploaded_image($_FILES['photo'] ?? null, $config['upload_max_bytes'], false);
    if (!$photoCheck['ok']) {
        $errors['photo'] = $photoCheck['error'];
    }

    $photo    = $item['photo'];
    $newPhoto = null;
    if (!$errors && $photoCheck['has_file']) {
        $up = save_uploaded_image($_FILES['photo'] ?? null, 'items', $config['upload_max_bytes'], false);
        if (!$up['ok']) {
            $errors['photo'] = $up['error'];
        } elseif ($up['name'] !== null) {
            $newPhoto = $up['name'];
            $photo    = $newPhoto;
        }
    }

    if (!$errors) {
        try {
            // WHERE id = ? dùng chính $item['id'] đã qua hàm gác cửa
            $stmt = $pdo->prepare(
                'UPDATE items
                 SET title = ?, description = ?, category = ?, location = ?, found_date = ?, photo = ?
                 WHERE id = ?'
            );
            $stmt->execute([
                $data['title'],
                $data['description'],
                $data['category'],
                $data['location'],
                $data['found_date'],
                $photo,
                (int)$item['id'],
            ]);
            if ($newPhoto !== null) {
                delete_upload('items', $item['photo']); // O03: xoá ảnh cũ sau khi DB đã cập nhật
            }
            flash('success', 'Đã cập nhật tin đăng.');
            redirect_to('item.php?id=' . (int)$item['id']);
        } catch (PDOException $ex) {
            error_log('Update item failed: ' . $ex->getMessage());
            if ($newPhoto !== null) {
                delete_upload('items', $newPhoto); // DB lỗi -> dọn ảnh mới tránh file mồ côi
            }
            $errors['form'] = 'Không cập nhật được tin đăng. Vui lòng thử lại.';
        }
    }
}

$pageTitle     = 'Sửa tin đăng #' . (int)$item['id'];
$submitLabel   = 'Cập nhật';
$photoRequired = false;
$currentPhoto  = $item['photo'];
$cancelUrl     = 'item.php?id=' . (int)$item['id'];
require __DIR__ . '/partials/header.php';
?>
<section class="page-head"><h1>Sửa tin đăng #<?= (int)$item['id'] ?></h1></section>
<?php if (isset($errors['form'])): ?>
  <div class="alert alert-error"><?= e($errors['form']) ?></div>
<?php endif; ?>
<?php require __DIR__ . '/partials/item_form.php'; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
