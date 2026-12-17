<?php
require __DIR__ . '/lib/bootstrap.php';

// 1) Đọc tham số lọc từ GET
$q        = trim((string)($_GET['q'] ?? ''));
$category = trim((string)($_GET['category'] ?? ''));
$status   = trim((string)($_GET['status'] ?? 'open'));
$page     = max(1, (int)($_GET['page'] ?? 1));

// 2) Kiểm tra whitelist cho category và status (L02): giá trị lạ bị bỏ qua / về mặc định
if ($category !== '' && !isset(CATEGORIES[$category])) {
    $category = '';
}
if (!isset(STATUS_FILTERS[$status])) {
    $status = 'open';
}

// 3) Ghép điều kiện WHERE động, mọi giá trị đi qua placeholder (chống SQL Injection)
$conditions = [];
$params     = [];

if ($status !== 'all') {
    $conditions[]      = 'i.status = :status';
    $params[':status'] = $status;
}
if ($category !== '') {
    $conditions[]        = 'i.category = :category';
    $params[':category'] = $category;
}
if ($q !== '') {
    // Với ATTR_EMULATE_PREPARES = false, mỗi vị trí cần một tên placeholder riêng
    $conditions[]       = '(i.title LIKE :q_title OR i.location LIKE :q_loc)';
    $params[':q_title'] = '%' . $q . '%';
    $params[':q_loc']   = '%' . $q . '%';
}

$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

// 4) Đếm tổng số dòng phù hợp để tính phân trang (L03)
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM items i $where");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();

$perPage = (int)$config['per_page'];
$pages   = max(1, (int)ceil($total / $perPage));
$page    = min($page, $pages);
$offset  = ($page - 1) * $perPage;

// 5) Lấy 1 trang dữ liệu, sắp xếp theo found_date mới nhất (L01), bind LIMIT/OFFSET kiểu PARAM_INT
$sql = "SELECT i.id, i.title, i.category, i.location, i.found_date, i.status, i.photo,
               u.username
        FROM items i
        JOIN users u ON u.id = i.user_id
        $where
        ORDER BY i.found_date DESC, i.id DESC
        LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$items = $stmt->fetchAll();

$hasFilter = ($q !== '' || $category !== '' || $status !== 'open');

$pageTitle = 'Đồ thất lạc trong campus';
require __DIR__ . '/partials/header.php';
?>
<section class="page-head">
  <div>
    <h1>Đồ thất lạc trong campus</h1>
    <p class="muted">
      <?= $total ?> tin đăng<?= $q !== '' ? ' khớp với “' . e($q) . '”' : '' ?>
    </p>
  </div>
  <?php if ($me): ?>
    <a class="btn" href="item_create.php">+ Đăng tin</a>
  <?php endif; ?>
</section>

<form class="panel toolbar" method="get" action="index.php">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Tìm theo tên món đồ hoặc nơi nhặt...">
  <select name="category" aria-label="Lọc theo danh mục">
    <option value="">Tất cả danh mục</option>
    <?php foreach (CATEGORIES as $k => $label): ?>
      <option value="<?= e($k) ?>" <?= $category === $k ? 'selected' : '' ?>><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="status" aria-label="Lọc theo trạng thái">
    <?php foreach (STATUS_FILTERS as $k => $label): ?>
      <option value="<?= e($k) ?>" <?= $status === $k ? 'selected' : '' ?>><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn">Lọc</button>
  <?php if ($hasFilter): ?>
    <a class="btn ghost" href="index.php">Xoá lọc</a>
  <?php endif; ?>
</form>

<?php if (!$items): ?>
  <div class="panel empty">Không tìm thấy tin đăng nào phù hợp.</div>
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
            <span>· đăng bởi <?= e($it['username']) ?></span>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </section>

  <?php if ($pages > 1): ?>
    <nav class="pager" aria-label="Phân trang">
      <?php for ($i = 1; $i <= $pages; $i++): ?>
        <?php
        $query = array_filter(
            ['q' => $q, 'category' => $category, 'status' => $status, 'page' => $i],
            static fn ($v) => $v !== ''
        );
        $url = 'index.php?' . http_build_query($query);
        ?>
        <a class="<?= $i === $page ? 'current' : '' ?>" href="<?= e($url) ?>"><?= $i ?></a>
      <?php endfor; ?>
    </nav>
  <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
