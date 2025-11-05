<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

// Define the admins to seed (email, username, student_id, plain password)
$admins = [
  ['email' => 'ihirweraissa@gmail.com', 'username' => 'Admin',   'student_id' => 'ADMIN-001', 'password' => 'admin123'],
  ['email' => 'imenadarcin@gmail.com',  'username' => 'Admin2',  'student_id' => 'ADMIN-002', 'password' => '123456'],
];

foreach ($admins as $a) {
  $email = $a['email'];
  $username = $a['username'];
  $student_id = $a['student_id'];
  $pass = $a['password'];
  $hash = password_hash($pass, PASSWORD_DEFAULT);
  $role = 'admin';

  $stmt = $mysqli->prepare('SELECT id FROM users WHERE email=? LIMIT 1');
  $stmt->bind_param('s', $email);
  $stmt->execute();
  $stmt->store_result();
  if ($stmt->num_rows > 0) {
    // Update existing admin
    $stmt->close();
    $stmt = $mysqli->prepare('UPDATE users SET username=?, password_hash=?, role=? WHERE email=?');
    $stmt->bind_param('ssss', $username, $hash, $role, $email);
    if ($stmt->execute()) {
      echo 'Admin updated: ' . htmlspecialchars($email) . ' / ' . htmlspecialchars($pass) . "\n";
    } else {
      echo 'Failed to update admin: ' . htmlspecialchars($email) . "\n";
    }
    $stmt->close();
  } else {
    $stmt->close();
    // Insert new admin
    $stmt = $mysqli->prepare('INSERT INTO users (username, email, student_id, password_hash, role) VALUES (?,?,?,?,?)');
    $stmt->bind_param('sssss', $username, $email, $student_id, $hash, $role);
    if ($stmt->execute()) {
      echo 'Admin created: ' . htmlspecialchars($email) . ' / ' . htmlspecialchars($pass) . "\n";
    } else {
      echo 'Failed to create admin: ' . htmlspecialchars($email) . "\n";
    }
    $stmt->close();
  }
}

echo "Done. You can now log in with the above credentials. Delete admin_seed.php afterwards.";
