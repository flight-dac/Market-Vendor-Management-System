<?php
/**
 * Delete User Handler (Admin Only)
 * Market Vendor Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

if (!isAdmin()) { setFlashMessage('Access denied.', 'danger'); redirect('/users/index.php'); }

$userId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$userId) { setFlashMessage('Invalid user ID.', 'danger'); redirect('/users/index.php'); }

// Prevent deleting self
if ($userId === (int)$_SESSION['user_id']) {
    setFlashMessage('You cannot delete your own account.', 'danger');
    redirect('/users/index.php');
}

// Validate CSRF token
$token = $_GET['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
    setFlashMessage('Invalid security token. Please try again.', 'danger');
    redirect('/users/index.php');
}
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$pdo = getDbConnection();
$stmt = $pdo->prepare("SELECT full_name FROM users WHERE user_id = :id");
$stmt->execute([':id' => $userId]);
$user = $stmt->fetch();

if (!$user) { setFlashMessage('User not found.', 'danger'); redirect('/users/index.php'); }

try {
    $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = :id");
    $stmt->execute([':id' => $userId]);
    logActivity('Delete', 'Users', $userId, "Deleted user: {$user['full_name']}");
    setFlashMessage("User '{$user['full_name']}' deleted.", 'success');
} catch (PDOException $e) {
    setFlashMessage('Cannot delete user. They may have related records.', 'danger');
}
redirect('/users/index.php');
