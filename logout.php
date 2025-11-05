<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/config.php';
session_unset();
session_destroy();
session_start();
set_flash('auth', 'You have been logged out.', 'info');
redirect('login.php');
