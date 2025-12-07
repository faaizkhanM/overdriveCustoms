<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/db.php';

// Check if admin is logged in (Unified with main user table)
function isAdminLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// Redirect if not logged in as admin
function requireAdmin() {
    if (!isAdminLoggedIn()) {
        // Redirect to main login, not a separate admin login
        header("Location: " . BASE_URL . "auth/login.php?redirect=admin");
        exit;
    }
}

// Logout function (Global)
function logout() {
    session_unset();
    session_destroy();
    header("Location: " . BASE_URL);
    exit;
}
?>
