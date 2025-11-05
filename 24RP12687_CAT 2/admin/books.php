<?php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/db.php';
if (!is_admin()) { set_flash('auth', 'Admin access required.', 'danger'); redirect('../login.php'); }

$errors = [];
$mode = $_GET['mode'] ?? 'list';

// Handle POST create/update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $title = trim($_POST['title'] ?? '');
  $author = trim($_POST['author'] ?? '');
  $category = trim($_POST['category'] ?? '');
  $available = isset($_POST['available']) ? 1 : 0;
  if ($title === '') $errors['title'] = 'Title required';
  if ($author === '') $errors['author'] = 'Author required';
  if ($category === '') $errors['category'] = 'Category required';

  if (!$errors) {
    if (isset($_POST['book_id']) && (int)$_POST['book_id'] > 0) {
      $book_id = (int)$_POST['book_id'];
      $stmt = $mysqli->prepare('UPDATE books SET title=?, author=?, category=?, available=? WHERE book_id=?');
      $stmt->bind_param('sssii', $title, $author, $category, $available, $book_id);
      $stmt->execute();
      $stmt->close();
      set_flash('admin', 'Book updated.', 'success');
      redirect('books.php');
    } else {
      $stmt = $mysqli->prepare('INSERT INTO books (title, author, category, available) VALUES (?,?,?,?)');
      $stmt->bind_param('sssi', $title, $author, $category, $available);
      $stmt->execute();
      $stmt->close();
      set_flash('admin', 'Book added.', 'success');
      redirect('books.php');
    }
  }
}

// Handle delete
if ($mode === 'delete' && isset($_GET['id'])) {
  $id = (int)$_GET['id'];
  if ($id > 0) {
    $stmt = $mysqli->prepare('DELETE FROM books WHERE book_id=?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
    set_flash('admin', 'Book deleted.', 'info');
    redirect('books.php');
  }
}

// Edit fetch
$edit = null;
if ($mode === 'edit' && isset($_GET['id'])) {
  $id = (int)$_GET['id'];
  $stmt = $mysqli->prepare('SELECT * FROM books WHERE book_id=?');
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $res = $stmt->get_result();
  $edit = $res->fetch_assoc();
  $stmt->close();
}

// List
$stmt = $mysqli->prepare('SELECT * FROM books ORDER BY created_at DESC');
$stmt->execute();
$list = $stmt->get_result();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h3>Admin - Books</h3>
  <a href="books.php" class="btn btn-outline-secondary">Reset</a>
</div>
<?php if ($f = get_flash('admin')): ?><div class="alert alert-<?= $f['type'] ?>"><?= htmlspecialchars($f['msg']) ?></div><?php endif; ?>
<div class="row g-3">
  <div class="col-md-5">
    <div class="card">
      <div class="card-header"><?= $edit ? 'Edit Book' : 'Add Book' ?></div>
      <div class="card-body">
        <?php if ($errors): ?><div class="alert alert-danger">Fix the errors below.</div><?php endif; ?>
        <form method="post">
          <?php if ($edit): ?><input type="hidden" name="book_id" value="<?= (int)$edit['book_id'] ?>"><?php endif; ?>
          <div class="mb-3">
            <label class="form-label">Title</label>
            <input type="text" name="title" class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($edit['title'] ?? '') ?>">
            <div class="invalid-feedback"><?= $errors['title'] ?? '' ?></div>
          </div>
          <div class="mb-3">
            <label class="form-label">Author</label>
            <input type="text" name="author" class="form-control <?= isset($errors['author']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($edit['author'] ?? '') ?>">
            <div class="invalid-feedback"><?= $errors['author'] ?? '' ?></div>
          </div>
          <div class="mb-3">
            <label class="form-label">Category</label>
            <input type="text" name="category" class="form-control <?= isset($errors['category']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($edit['category'] ?? '') ?>">
            <div class="invalid-feedback"><?= $errors['category'] ?? '' ?></div>
          </div>
          <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" name="available" id="available" <?= !isset($edit) || (isset($edit['available']) && (int)$edit['available'] === 1) ? 'checked' : '' ?>>
            <label class="form-check-label" for="available">Available</label>
          </div>
          <button class="btn btn-primary" type="submit"><?= $edit ? 'Update' : 'Add' ?></button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-7">
    <div class="card">
      <div class="card-header">All Books</div>
      <div class="card-body p-0">
        <div class="table-responsive">
        <table class="table mb-0 align-middle">
          <thead><tr><th>#</th><th>Title</th><th>Author</th><th>Category</th><th>Avail</th><th>Actions</th></tr></thead>
          <tbody>
            <?php while ($b = $list->fetch_assoc()): ?>
              <tr>
                <td><?= (int)$b['book_id'] ?></td>
                <td><?= htmlspecialchars($b['title']) ?></td>
                <td><?= htmlspecialchars($b['author']) ?></td>
                <td><?= htmlspecialchars($b['category']) ?></td>
                <td><?= (int)$b['available'] ? 'Yes' : 'No' ?></td>
                <td>
                  <a class="btn btn-sm btn-outline-primary" href="books.php?mode=edit&id=<?= (int)$b['book_id'] ?>">Edit</a>
                  <a class="btn btn-sm btn-outline-danger" href="books.php?mode=delete&id=<?= (int)$b['book_id'] ?>" onclick="return confirm('Delete this book?')">Delete</a>
                </td>
              </tr>
            <?php endwhile; $stmt->close(); ?>
          </tbody>
        </table>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
