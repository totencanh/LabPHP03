<?php
require __DIR__ . '/lib/bootstrap.php';
$me = require_login($pdo);

// Chỉ lấy tin của chính user đang đăng nhập (user_id từ session)
$stmt = $pdo->prepare(
    'SELECT id, title, category, location, found_date, status, photo
     FROM items
     WHERE user_id = ?
     ORDER BY found_date DESC, id DESC'
);
$stmt->execute([(int)$me['id']]);
$items = $stmt->fetchAll();

$totalCount    = count($items);
$openCount     = 0;
$returnedCount = 0;
foreach ($items as $it) {
    if ($it['status'] === 'returned') {
        $returnedCount++;
    } else {
        $openCount++;
    }
}

$pageTitle = 'Tin của tôi';
require __DIR__ . '/partials/header.php';
?>
<section class="page-head">
  <div>
    <h1>Tin của tôi</h1>
    <p class="muted">
      <?= $totalCount ?> tin · <?= $openCount ?> đang chờ chủ · <?= $returnedCount ?> đã trả lại
    </p>
  </div>
  <a class="btn" href="item_create.php">+ Đăng tin</a>
</section>

<?php if (!$items): ?>
  <div class="panel empty">
    <p>Bạn chưa đăng tin nào.</p>
    <p><a class="btn" href="item_create.php">+ Đăng tin đầu tiên</a></p>
  </div>
<?php else: ?>
  <section class="grid">
    <?php foreach ($items as $it): ?>
      <article class="card">
        <a class="thumb" href="item.php?id=<?= (int)$it['id'] ?>">
          <img src="<?= e(upload_url('items', $it['photo'])) ?>" alt="<?= e($it['title']) ?>">
        </a>
        <div class="card-body">
          <p class="cat-tag"><?= e(category_label($it['category'])) ?></p>
          <h3 class="card-title">
            <a href="item.php?id=<?= (int)$it['id'] ?>"><?= e($it['title']) ?></a>
          </h3>
          <p class="card-meta">📍 <?= e($it['location']) ?> · <?= e(format_date_vn($it['found_date'])) ?></p>
          <div class="card-foot">
            <span class="badge badge-<?= e($it['status']) ?>"><?= e(status_label($it['status'])) ?></span>
            <span>· đăng bởi <?= e($me['username']) ?></span>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </section>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
