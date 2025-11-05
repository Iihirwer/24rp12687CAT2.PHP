<?php
function redirect($path) {
    global $BASE_URL;
    header('Location: ' . $BASE_URL . ltrim($path, '/'));
    exit;
}

function set_flash($key, $message, $type = 'info') {
    $_SESSION['flash'][$key] = ['msg' => $message, 'type' => $type];
}

function get_flash($key) {
    if (!empty($_SESSION['flash'][$key])) {
        $data = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $data;
    }
    return null;
}

function is_logged_in() {
    return !empty($_SESSION['user']);
}

function current_user() {
    return $_SESSION['user'] ?? null;
}

function require_login() {
    if (!is_logged_in()) {
        set_flash('auth', 'Please log in to continue.', 'warning');
        redirect('login.php');
    }
}

function is_admin() {
    return is_logged_in() && (($_SESSION['user']['role'] ?? 'student') === 'admin');
}
