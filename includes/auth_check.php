<?php
// Check if user is logged in
// Include this file at the top of protected pages

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// redirect to login if not logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// session timeout - 30 minutes
$session_timeout = 1800;

if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $session_timeout) {
    session_unset();
    session_destroy();
    header("Location: login.php?timeout=1");
    exit();
}

$_SESSION['last_activity'] = time();

// regenerate session id every hour for security
if (!isset($_SESSION['created'])) {
    $_SESSION['created'] = time();
} else if (time() - $_SESSION['created'] > 3600) {
    session_regenerate_id(true);
    $_SESSION['created'] = time();
}

// helper function to check admin
function is_admin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// require admin access
function require_admin() {
    if (!is_admin()) {
        header("Location: dashboard.php");
        exit();
    }
}
