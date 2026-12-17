<?php
require __DIR__ . '/lib/bootstrap.php';

$me   = current_user($pdo);
$item = find_item_or_404($pdo, $_GET['id'] ?? null, true);
$canManage = can_manage_item($me, $item);

$pageTitle = $item['title'];
require __DIR__ . '/partials/header.php';
?>
<a class="back-link" href="index.php">← Danh sách tin</a>

<section class="detail-grid">
  <div class="detail-photo">
    <img src="<?= e(upload_url('items', $item['photo'])) ?>" alt="<?= e($item['title']) ?>">
  </div>

  <div class="panel detail-info">
    <p class="cat-tag"><?= e(category_label($item['category'])) ?></p>
    <h1><?= e($item['title']) ?></h1>
    <span class="badge badge-<?= e($item['status']) ?>"><?= e(status_label($item['status'])) ?></span>

    <table class="meta-list">
      <tr>
        <th>Nơi nhặt được</th>
        <td><?= e($item['location']) ?></td>
      </tr>
      <tr>
        <th>Ngày nhặt được</th>
        <td><?= e(format_date_vn($item['found_date'])) ?></td>
      </tr>
      <tr>
        <th>Người đăng</th>
        <td><?= e($item['full_name']) ?> (@<?= e($item['username']) ?>)</td>
      </tr>
      <?php if ($me): ?>
        <tr>
          <th>Liên hệ</th>
          <td><?= e($item['email']) ?></td>
        </tr>
      <?php endif; ?>
    </table>

    <div class="desc-box"><?= e($item['description']) ?></div>

    <?php if (!$me): ?>
      <div class="login-hint">
        <a href="login.php">Đăng nhập</a> để xem email liên hệ của người nhặt được.
      </div>
    <?php endif; ?>

    <?php if ($canManage): ?>
      <div class="detail-actions">
        <a class="btn ghost" href="item_edit.php?id=<?= (int)$item['id'] ?>">Sửa</a>

        <form method="post" action="item_status.php" class="inline">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
          <?php if ($item['status'] === 'open'): ?>
            <button class="btn">✓ Đánh dấu đã trả</button>
          <?php else: ?>
            <button class="btn ghost">↺ Mở lại tin</button>
          <?php endif; ?>
        </form>

        <form method="post" action="item_delete.php" class="inline"
              onsubmit="return confirm('Bạn có chắc muốn xoá tin đăng này? File ảnh cũng sẽ bị xoá.');">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
          <button class="btn danger">Xoá</button>
        </form>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
