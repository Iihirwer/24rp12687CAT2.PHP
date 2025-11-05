<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/db.php';

$identifier = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $identifier = trim($_POST['identifier'] ?? '');
  $password = $_POST['password'] ?? '';

  if ($identifier === '' || $password === '') {
    $error = 'Invalid credentials.';
  } else {
    // Try matching by email, username, or student_id
    $stmt = $mysqli->prepare('SELECT id, username, email, password_hash, role FROM users WHERE email=? OR username=? OR student_id=? LIMIT 1');
    $stmt->bind_param('sss', $identifier, $identifier, $identifier);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
      if (password_verify($password, $row['password_hash'])) {
        $_SESSION['user'] = [
          'id' => (int)$row['id'],
          'username' => $row['username'],
          'email' => $row['email'],
          'role' => $row['role']
        ];
        redirect('dashboard.php');
      }
    }
    $error = 'Wrong username/email or password.';
  }
}
?>
<div class="row justify-content-center">
  <div class="col-md-5">
    <h3 class="mb-3">Login</h3>
    <?php if ($flash = get_flash('auth')): ?>
      <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>"><?= htmlspecialchars($flash['msg']) ?></div>
    <?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="post" novalidate class="needs-validation">
      <div class="mb-3">
        <label class="form-label">Username or Email</label>
        <input type="text" name="identifier" class="form-control" value="<?= htmlspecialchars($identifier) ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" required>
      </div>
      <button class="btn btn-primary" type="submit">Login</button>
    </form>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
