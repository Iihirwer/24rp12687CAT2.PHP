<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/db.php';

$username = $email = $student_id = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = trim($_POST['username'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $student_id = trim($_POST['student_id'] ?? '');
  $password = $_POST['password'] ?? '';
  $confirm = $_POST['confirm_password'] ?? '';

  if ($username === '' || strlen($username) < 3) $errors['username'] = 'Username must be at least 3 characters.';
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Valid email required.';
  if ($student_id === '') $errors['student_id'] = 'Student ID required.';
  if (strlen($password) < 6) $errors['password'] = 'Password must be at least 6 characters.';
  if ($password !== $confirm) $errors['confirm'] = 'Passwords do not match.';

  if (!$errors) {
    // Check duplicates
    $stmt = $mysqli->prepare('SELECT id FROM users WHERE username=? OR email=? OR student_id=? LIMIT 1');
    $stmt->bind_param('sss', $username, $email, $student_id);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
      $errors['exists'] = 'Username/Email/Student ID already registered.';
    }
    $stmt->close();

    if (!$errors) {
      $hash = password_hash($password, PASSWORD_DEFAULT);
      $role = 'student';
      $stmt = $mysqli->prepare('INSERT INTO users (username, email, student_id, password_hash, role) VALUES (?,?,?,?,?)');
      $stmt->bind_param('sssss', $username, $email, $student_id, $hash, $role);
      if ($stmt->execute()) {
        set_flash('auth', 'Registration successful. Please log in.', 'success');
        redirect('login.php');
      } else {
        $errors['db'] = 'Registration failed. Try again.';
      }
      $stmt->close();
    }
  }
}
?>
<div class="row justify-content-center">
  <div class="col-md-6">
    <h3 class="mb-3">Student Registration</h3>
    <?php if ($flash = get_flash('auth')): ?>
      <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>"><?= htmlspecialchars($flash['msg']) ?></div>
    <?php endif; ?>
    <?php if ($errors): ?>
      <div class="alert alert-danger">Please fix the errors below.</div>
    <?php endif; ?>
    <form method="post" novalidate class="needs-validation">
      <div class="mb-3">
        <label class="form-label">Username</label>
        <input type="text" name="username" class="form-control <?= isset($errors['username']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($username) ?>" required>
        <div class="invalid-feedback"><?= $errors['username'] ?? '' ?></div>
      </div>
      <div class="mb-3">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($email) ?>" required>
        <div class="invalid-feedback"><?= $errors['email'] ?? '' ?></div>
      </div>
      <div class="mb-3">
        <label class="form-label">Student ID</label>
        <input type="text" name="student_id" class="form-control <?= isset($errors['student_id']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($student_id) ?>" required>
        <div class="invalid-feedback"><?= $errors['student_id'] ?? '' ?></div>
      </div>
      <div class="mb-3">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" required>
        <div class="invalid-feedback"><?= $errors['password'] ?? '' ?></div>
      </div>
      <div class="mb-3">
        <label class="form-label">Confirm Password</label>
        <input type="password" name="confirm_password" class="form-control <?= isset($errors['confirm']) ? 'is-invalid' : '' ?>" required>
        <div class="invalid-feedback"><?= $errors['confirm'] ?? '' ?></div>
      </div>
      <?php if (isset($errors['exists'])): ?><div class="alert alert-warning"><?= htmlspecialchars($errors['exists']) ?></div><?php endif; ?>
      <?php if (isset($errors['db'])): ?><div class="alert alert-danger"><?= htmlspecialchars($errors['db']) ?></div><?php endif; ?>
      <button class="btn btn-primary" type="submit">Register</button>
    </form>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
