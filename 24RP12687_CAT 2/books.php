<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/db.php';

$search = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');

$sql = 'SELECT * FROM books WHERE 1';
$params = [];
$types = '';
if ($search !== '') {
  $sql .= ' AND (title LIKE ? OR author LIKE ?)';
  $like = '%'.$search.'%';
  $params[] = &$like; $params[] = &$like; $types .= 'ss';
}
if ($category !== '') {
  $sql .= ' AND category = ?';
  $params[] = &$category; $types .= 's';
}
$sql .= ' ORDER BY created_at DESC';

$stmt = $mysqli->prepare($sql);
if ($types !== '') {
  $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
?>
<h3 class="mb-3">Books</h3>
<form class="row g-2 mb-3" method="get">
  <div class="col-md-5"><input class="form-control" type="text" name="q" placeholder="Search title or author" value="<?= htmlspecialchars($search) ?>"></div>
  <div class="col-md-4"><input class="form-control" type="text" name="category" placeholder="Category" value="<?= htmlspecialchars($category) ?>"></div>
  <div class="col-md-3 d-grid d-md-block"><button class="btn btn-primary" type="submit">Search</button></div>
</form>
<div class="table-responsive">
<table class="table table-bordered align-middle">
  <thead><tr><th>#</th><th>Title</th><th>Author</th><th>Category</th><th>Availability</th><th>Action</th></tr></thead>
  <tbody>
  <?php while ($row = $result->fetch_assoc()): ?>
    <tr>
      <td><?= (int)$row['book_id'] ?></td>
      <td><?= htmlspecialchars($row['title']) ?></td>
      <td><?= htmlspecialchars($row['author']) ?></td>
      <td><?= htmlspecialchars($row['category']) ?></td>
      <td><?= $row['available'] ? '<span class="badge bg-success">Available</span>' : '<span class="badge bg-secondary">Borrowed</span>' ?></td>
      <td>
        <?php if (is_logged_in() && $row['available']): ?>
        <form method="post" action="borrow.php" class="d-inline">
          <input type="hidden" name="book_id" value="<?= (int)$row['book_id'] ?>">
          <button class="btn btn-sm btn-primary" type="submit">Borrow</button>
        </form>
        <?php else: ?>
        <button class="btn btn-sm btn-outline-secondary" disabled>Borrow</button>
        <?php endif; ?>
      </td>
    </tr>
  <?php endwhile; $stmt->close(); ?>
  </tbody>
</table>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
