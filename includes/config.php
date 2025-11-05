<?php
// Database configuration for XAMPP default setup
// Update DB_NAME if you choose a different database name

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'library_db');

// Base URL (optional). Adjust if using a subfolder or virtual host.
// Compute the app root as the first path segment under '/'
$script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');
$parts = explode('/', trim($script, '/'));
$root = isset($parts[0]) ? $parts[0] : '';
$BASE_URL = '/' . $root . '/';

// Application settings
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start session after ini settings are applied
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
