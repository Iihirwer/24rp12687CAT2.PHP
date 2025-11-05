<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/db.php';
require_login();

$book_id = (int)($_POST['book_id'] ?? 0);
if ($book_id <= 0) { set_flash('borrow', 'Invalid book selection.', 'danger'); redirect('books.php'); }

$mysqli->begin_transaction();
try {
  // Check availability
  $stmt = $mysqli->prepare('SELECT available FROM books WHERE book_id=? FOR UPDATE');
  $stmt->bind_param('i', $book_id);
  $stmt->execute();
  $res = $stmt->get_result();
  $book = $res->fetch_assoc();
  $stmt->close();
  if (!$book) { throw new Exception('Book not found.'); }
  if ((int)$book['available'] !== 1) { throw new Exception('Book is not available.'); }

  // Create borrow record
  $today = date('Y-m-d');
  $sid = (int)$_SESSION['user']['id'];
  $stmt = $mysqli->prepare('INSERT INTO borrowed_books (student_id, book_id, borrow_date) VALUES (?,?,?)');
  $stmt->bind_param('iis', $sid, $book_id, $today);
  $stmt->execute();
  $stmt->close();

  // Update availability
  $stmt = $mysqli->prepare('UPDATE books SET available=0 WHERE book_id=?');
  $stmt->bind_param('i', $book_id);
  $stmt->execute();
  $stmt->close();

  $mysqli->commit();
  set_flash('borrow', 'Book borrowed successfully.', 'success');
} catch (Throwable $e) {
  $mysqli->rollback();
  set_flash('borrow', $e->getMessage(), 'danger');
}
redirect('books.php');
