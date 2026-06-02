<?php
/**
 * Cancel Allocation Handler
 * Market Vendor Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/allocations/index.php');
}

checkCsrfToken();

$allocationId = (int)($_POST['allocation_id'] ?? 0);
$reason = sanitize($_POST['reason'] ?? '');

if (!$allocationId || empty($reason)) {
    setFlashMessage('Invalid request.', 'danger');
    redirect('/allocations/index.php');
}

$pdo = getDbConnection();

// Get allocation info
$stmt = $pdo->prepare("SELECT a.*, v.full_name as vendor_name, s.stall_id FROM allocations a 
                        JOIN vendors v ON a.vendor_id = v.vendor_id 
                        JOIN stalls s ON a.stall_id = s.stall_id 
                        WHERE a.allocation_id = :id AND a.status = 'Active'");
$stmt->execute([':id' => $allocationId]);
$allocation = $stmt->fetch();

if (!$allocation) {
    setFlashMessage('Active allocation not found.', 'danger');
    redirect('/allocations/index.php');
}

try {
    $pdo->beginTransaction();

    // Update allocation status
    $stmt = $pdo->prepare("UPDATE allocations SET status = 'Cancelled', cancellation_reason = :reason WHERE allocation_id = :id");
    $stmt->execute([':reason' => $reason, ':id' => $allocationId]);

    // Make stall available
    $stmt = $pdo->prepare("UPDATE stalls SET status = 'Available' WHERE stall_id = :sid");
    $stmt->execute([':sid' => $allocation['stall_id']]);

    // Record in history
    $stmt = $pdo->prepare("INSERT INTO allocation_history (allocation_id, vendor_id, stall_id, action, reason, performed_by) 
                            VALUES (:aid, :vid, :sid, 'Cancelled', :reason, :by)");
    $stmt->execute([
        ':aid' => $allocationId, ':vid' => $allocation['vendor_id'],
        ':sid' => $allocation['stall_id'], ':reason' => $reason, ':by' => $_SESSION['user_id'],
    ]);

    $pdo->commit();

    logActivity('Cancel', 'Allocations', $allocationId, "Cancelled allocation for {$allocation['vendor_name']}: $reason");
    setFlashMessage('Allocation cancelled successfully.', 'success');
} catch (PDOException $e) {
    $pdo->rollBack();
    setFlashMessage('Error cancelling allocation.', 'danger');
}

redirect('/allocations/index.php');
