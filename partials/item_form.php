<?php
// Form dùng chung cho Đăng tin mới và Sửa tin.
// Cần có sẵn: $data, $errors, $submitLabel, $cancelUrl; tuỳ chọn: $currentPhoto, $photoRequired.
$photoRequired = $photoRequired ?? true;
$cancelUrl     = $cancelUrl ?? 'index.php';
?>
<form class="panel form" method="post" enctype="multipart/form-data" novalidate>
  <?= csrf_field() ?>

  <label>Tiêu đề
    <input name="title" value="<?= e($data['title']) ?>" placeholder="VD: Tai nghe không dây màu trắng" required maxlength="120">
  </label>
  <?php if (isset($errors['title'])): ?><p class="err"><?= e($errors['title']) ?></p><?php endif; ?>

  <div class="row2">
    <div>
      <label>Danh mục
        <select name="category" required>
          <option value="">— Chọn —</option>
          <?php foreach (CATEGORIES as $k => $label): ?>
            <option value="<?= e($k) ?>" <?= $data['category'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <?php if (isset($errors['category'])): ?><p class="err"><?= e($errors['category']) ?></p><?php endif; ?>
    </div>
    <div>
      <label>Ngày nhặt được
        <input name="found_date" type="date" value="<?= e($data['found_date']) ?>" max="<?= e(date('Y-m-d')) ?>" required>
      </label>
      <?php if (isset($errors['found_date'])): ?><p class="err"><?= e($errors['found_date']) ?></p><?php endif; ?>
    </div>
  </div>

  <label>Nơi nhặt được
    <input name="location" value="<?= e($data['location']) ?>" placeholder="VD: Thư viện tầng 2" required maxlength="100">
  </label>
  <?php if (isset($errors['location'])): ?><p class="err"><?= e($errors['location']) ?></p><?php endif; ?>

  <label>Mô tả (đặc điểm nhận dạng, cách liên hệ nhận lại)
    <textarea name="description" rows="4" maxlength="1000" required placeholder="Mô tả chi tiết món đồ (10–1000 ký tự)..."><?= e($data['description']) ?></textarea>
  </label>
  <?php if (isset($errors['description'])): ?><p class="err"><?= e($errors['description']) ?></p><?php endif; ?>

  <label>
    <?= $photoRequired ? 'Ảnh món đồ (bắt buộc) — JPG/PNG/WEBP, tối đa 2 MB' : 'Thay ảnh món đồ (tuỳ chọn) — JPG/PNG/WEBP, tối đa 2 MB' ?>
    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" <?= $photoRequired ? 'required' : '' ?>>
  </label>
  <?php if (isset($errors['photo'])): ?><p class="err"><?= e($errors['photo']) ?></p><?php endif; ?>

  <?php if (!empty($currentPhoto)): ?>
    <div class="current-image">
      <img src="<?= e(upload_url('items', $currentPhoto)) ?>" alt="Ảnh hiện tại">
      <span class="muted small">Ảnh hiện tại (giữ nguyên nếu không chọn ảnh mới)</span>
    </div>
  <?php endif; ?>

  <div class="actions">
    <button class="btn"><?= e($submitLabel) ?></button>
    <a class="btn ghost" href="<?= e($cancelUrl) ?>">Huỷ</a>
  </div>
</form>
