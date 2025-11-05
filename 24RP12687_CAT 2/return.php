<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/db.php';
require_login();

$borrow_id = (int)($_POST['borrow_id'] ?? 0);
$book_id = (int)($_POST['book_id'] ?? 0);
if ($borrow_id <= 0 || $book_id <= 0) { set_flash('ret', 'Invalid return.', 'danger'); redirect('dashboard.php'); }

$mysqli->begin_transaction();
try {
  // Verify ownership and not returned
  $sid = (int)$_SESSION['user']['id'];
  $stmt = $mysqli->prepare('SELECT id FROM borrowed_books WHERE id=? AND student_id=? AND return_date IS NULL FOR UPDATE');
  $stmt->bind_param('ii', $borrow_id, $sid);
  $stmt->execute();
  $res = $stmt->get_result();
  if (!$res->fetch_assoc()) { throw new Exception('Borrow record not found or already returned.'); }
  $stmt->close();

  $today = date('Y-m-d');
  $stmt = $mysqli->prepare('UPDATE borrowed_books SET return_date=? WHERE id=?');
  $stmt->bind_param('si', $today, $borrow_id);
  $stmt->execute();
  $stmt->close();

  $stmt = $mysqli->prepare('UPDATE books SET available=1 WHERE book_id=?');
  $stmt->bind_param('i', $book_id);
  $stmt->execute();
  $stmt->close();

  $mysqli->commit();
  set_flash('ret', 'Book returned. Thank you!', 'success');
} catch (Throwable $e) {
  $mysqli->rollback();
  set_flash('ret', $e->getMessage(), 'danger');
}
redirect('dashboard.php');
