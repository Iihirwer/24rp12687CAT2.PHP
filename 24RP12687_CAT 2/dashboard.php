<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/db.php';
require_login();

$user = current_user();

$stmt = $mysqli->prepare('SELECT b.id as borrow_id, bk.book_id, bk.title, bk.author, bk.category, b.borrow_date, b.return_date
  FROM borrowed_books b
  JOIN books bk ON bk.book_id=b.book_id
  WHERE b.student_id=?
  ORDER BY b.borrow_date DESC');
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$result = $stmt->get_result();
?>
<h3 class="mb-3">Welcome, <?= htmlspecialchars($user['username']) ?></h3>
<div class="mb-3">
  <?php if ($f = get_flash('borrow')): ?><div class="alert alert-<?= $f['type'] ?>"><?= htmlspecialchars($f['msg']) ?></div><?php endif; ?>
  <?php if ($f = get_flash('ret')): ?><div class="alert alert-<?= $f['type'] ?>"><?= htmlspecialchars($f['msg']) ?></div><?php endif; ?>
</div>
<?php $stmt->close(); ?>
<?php if (is_admin()): ?>
<div class="card mt-4">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span>All Students</span>
  </div>
  <div class="card-body p-0">
    <?php
      $stmt2 = $mysqli->prepare('SELECT id, username, email, student_id, created_at FROM users WHERE role = "student" ORDER BY created_at DESC');
      $stmt2->execute();
      $students = $stmt2->get_result();
    ?>
    <div class="table-responsive">
      <table class="table mb-0 align-middle">
        <thead><tr><th>#</th><th>Username</th><th>Email</th><th>Student ID</th><th>Registered</th></tr></thead>
        <tbody>
          <?php while ($s = $students->fetch_assoc()): ?>
            <tr>
              <td><?= (int)$s['id'] ?></td>
              <td><?= htmlspecialchars($s['username']) ?></td>
              <td><?= htmlspecialchars($s['email']) ?></td>
              <td><?= htmlspecialchars($s['student_id']) ?></td>
              <td><?= htmlspecialchars($s['created_at']) ?></td>
            </tr>
          <?php endwhile; $stmt2->close(); ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
