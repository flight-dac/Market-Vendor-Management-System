<?php
/**
 * Authentication Check
 * Verifies user is logged in and session is valid
 */

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: " . BASE_URL . "/auth/login.php");
    exit();
}

// Check session timeout
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT) {
    // Session expired
    session_unset();
    session_destroy();
    header("Location: " . BASE_URL . "/auth/login.php?timeout=1");
    exit();
}

// Update last activity
$_SESSION['last_activity'] = time();
