<?php
require_once __DIR__ . '/config.php';

// Attempt connection to the target DB
$mysqli = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($mysqli->connect_errno) {
    // If unknown database, bootstrap it
    if ($mysqli->connect_errno === 1049) { // Unknown database
        $bootstrap = @new mysqli(DB_HOST, DB_USER, DB_PASS);
        if ($bootstrap->connect_errno) {
            http_response_code(500);
            die('Database bootstrap failed: ' . $bootstrap->connect_error);
        }
        // Create DB
        if (!$bootstrap->query("CREATE DATABASE IF NOT EXISTS `" . $bootstrap->real_escape_string(DB_NAME) . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")) {
            http_response_code(500);
            die('Failed to create database: ' . $bootstrap->error);
        }
        $bootstrap->close();
        // Reconnect to the created DB
        $mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($mysqli->connect_errno) {
            http_response_code(500);
            die('Database connection failed after create: ' . $mysqli->connect_error);
        }
    } else {
        http_response_code(500);
        die('Database connection failed: ' . $mysqli->connect_error);
    }
}

// Ensure charset
if (!$mysqli->set_charset('utf8mb4')) {
    http_response_code(500);
    die('Failed to set charset: ' . $mysqli->error);
}

// Ensure required tables exist (idempotent)
$schemaSql = [];
$schemaSql[] = "CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `student_id` VARCHAR(50) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('student','admin') NOT NULL DEFAULT 'student',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_email` (`email`),
  UNIQUE KEY `uniq_username` (`username`),
  UNIQUE KEY `uniq_student` (`student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

$schemaSql[] = "CREATE TABLE IF NOT EXISTS `books` (
  `book_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(200) NOT NULL,
  `author` VARCHAR(150) NOT NULL,
  `category` VARCHAR(100) NOT NULL,
  `available` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`book_id`),
  KEY `idx_category` (`category`),
  KEY `idx_title` (`title`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

$schemaSql[] = "CREATE TABLE IF NOT EXISTS `borrowed_books` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NOT NULL,
  `book_id` INT UNSIGNED NOT NULL,
  `borrow_date` DATE NOT NULL,
  `return_date` DATE DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_student` (`student_id`),
  KEY `idx_book` (`book_id`),
  CONSTRAINT `fk_borrow_user` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_borrow_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`book_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

foreach ($schemaSql as $sql) {
    if (!$mysqli->query($sql)) {
        http_response_code(500);
        die('Schema init error: ' . $mysqli->error);
    }
}

// Seed sample books once if table is empty
$cntRes = $mysqli->query('SELECT COUNT(*) AS c FROM books');
if ($cntRes) {
    $row = $cntRes->fetch_assoc();
    if ((int)$row['c'] === 0) {
        $samples = [
            ['The Great Journey', 'A. Writer', 'Novels', 1],
            ['Shadows of Time', 'B. Storyteller', 'Novels', 1],
            ['Hearts Entwined', 'C. Romance', 'Love Story', 1],
            ['Forever and Always', 'D. Author', 'Love Story', 1],
            ['Introduction to Biology', 'E. Biologist', 'Biology', 1],
            ['Genetics Made Easy', 'F. Researcher', 'Biology', 1],
            ['Basic Chemistry', 'G. Chemist', 'Chemistry', 1],
            ['Organic Reactions', 'H. Scientist', 'Chemistry', 1],
            ['Algebra Essentials', 'I. Mathematician', 'Mathematics', 1],
            ['Calculus Fundamentals', 'J. Analyst', 'Mathematics', 1],
            ['The Scientific Method', 'K. Scholar', 'Scientific', 1],
            ['Discovering Physics', 'L. Physicist', 'Scientific', 1],
        ];
        $stmt = $mysqli->prepare('INSERT INTO books (title, author, category, available) VALUES (?,?,?,?)');
        foreach ($samples as $s) {
            $stmt->bind_param('sssi', $s[0], $s[1], $s[2], $s[3]);
            $stmt->execute();
        }
        $stmt->close();
    }
}
