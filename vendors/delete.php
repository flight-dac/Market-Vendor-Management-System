<?php
/**
 * Delete Vendor Handler
 * Market Vendor Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$vendorId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$vendorId) {
    setFlashMessage('Invalid vendor ID.', 'danger');
    redirect('/vendors/index.php');
}

// Only Admin can delete vendors
if (!isAdmin()) {
    setFlashMessage('You do not have permission to delete vendors.', 'danger');
    redirect('/vendors/index.php');
}

// Validate CSRF token from query string
$token = $_GET['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
    setFlashMessage('Invalid security token. Please try again.', 'danger');
    redirect('/vendors/index.php');
}

// Regenerate token after use (optional)
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$pdo = getDbConnection();

// Get vendor info for logging
$stmt = $pdo->prepare("SELECT full_name FROM vendors WHERE vendor_id = :id");
$stmt->execute([':id' => $vendorId]);
$vendor = $stmt->fetch();

if (!$vendor) {
    setFlashMessage('Vendor not found.', 'danger');
    redirect('/vendors/index.php');
}

try {
    // Delete vendor (allocations and payments will cascade due to FK)
    $stmt = $pdo->prepare("DELETE FROM vendors WHERE vendor_id = :id");
    $stmt->execute([':id' => $vendorId]);

    logActivity('Delete', 'Vendors', $vendorId, "Deleted vendor: {$vendor['full_name']}");
    setFlashMessage("Vendor '{$vendor['full_name']}' has been deleted successfully.", 'success');
} catch (PDOException $e) {
    setFlashMessage('Could not delete vendor. They may have active records.', 'danger');
}

redirect('/vendors/index.php');
