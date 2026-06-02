<?php
/**
 * Logout Handler
 * Market Vendor Management System
 */

require_once __DIR__ . '/../config/app.php';

// Log the logout activity if user was logged in
if (isset($_SESSION['user_id'])) {
    require_once __DIR__ . '/../includes/functions.php';
    logActivity('Logout', 'Auth', $_SESSION['user_id'], 'User ' . ($_SESSION['username'] ?? '') . ' logged out');
}

// Destroy all session data
$_SESSION = [];

// Delete session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Redirect to login page
header("Location: " . BASE_URL . "/auth/login.php?loggedout=1");
exit();
