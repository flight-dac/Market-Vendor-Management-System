<?php
/**
 * Delete Stall Handler
 * Market Vendor Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$stallId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$stallId) { setFlashMessage('Invalid stall ID.', 'danger'); redirect('/stalls/index.php'); }
if (!isAdmin()) { setFlashMessage('Permission denied.', 'danger'); redirect('/stalls/index.php'); }

// Validate CSRF token
$token = $_GET['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
    setFlashMessage('Invalid security token. Please try again.', 'danger');
    redirect('/stalls/index.php');
}
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$pdo = getDbConnection();
$stmt = $pdo->prepare("SELECT stall_number FROM stalls WHERE stall_id = :id");
$stmt->execute([':id' => $stallId]);
$stall = $stmt->fetch();

if (!$stall) { setFlashMessage('Stall not found.', 'danger'); redirect('/stalls/index.php'); }

try {
    $stmt = $pdo->prepare("DELETE FROM stalls WHERE stall_id = :id");
    $stmt->execute([':id' => $stallId]);
    logActivity('Delete', 'Stalls', $stallId, "Deleted stall: {$stall['stall_number']}");
    setFlashMessage("Stall '{$stall['stall_number']}' has been deleted.", 'success');
} catch (PDOException $e) {
    setFlashMessage('Cannot delete stall. It may have active records.', 'danger');
}
redirect('/stalls/index.php');
