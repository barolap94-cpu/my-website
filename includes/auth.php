<?php
if (session_status() === PHP_SESSION_NONE) session_start();

function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . getBaseUrl() . 'index.php');
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if ($_SESSION['role'] !== 'admin') {
        header('Location: ' . getBaseUrl() . 'pages/pos.php');
        exit;
    }
}

function requireStaff() {
    requireLogin();
    if ($_SESSION['role'] !== 'staff') {
        header('Location: ' . getBaseUrl() . 'index.php');
        exit;
    }
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function isStaff() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'staff';
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getBaseUrl() {
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
    $parts = explode('/', trim($script, '/'));
    // Find project root (chimeworks_creamery folder)
    $rootIdx = array_search('chimeworks_creamery', $parts);
    if ($rootIdx !== false) {
        return '/' . implode('/', array_slice($parts, 0, $rootIdx + 1)) . '/';
    }
    return '/chimeworks_creamery/';
}

function formatCurrency($amount) {
    return '₱' . number_format($amount, 2);
}

function timeAgo($datetime) {
    $now = new DateTime();
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);
    if ($diff->d > 0) return $diff->d . 'd ago';
    if ($diff->h > 0) return $diff->h . 'h ago';
    if ($diff->i > 0) return $diff->i . 'm ago';
    return 'Just now';
}
?>