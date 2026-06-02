<?php
/**
 * AJAX: Get Vendor Allocations
 * Market Vendor Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

$vendorId = isset($_GET['vendor_id']) ? (int)$_GET['vendor_id'] : 0;
if (!$vendorId) {
    echo json_encode([]);
    exit;
}

try {
    $pdo = getDbConnection();
    $stmt = $pdo->prepare("SELECT a.allocation_id, s.stall_number, CONCAT(FORMAT(s.monthly_fee, 0), ' RWF') as monthly_fee
                            FROM allocations a JOIN stalls s ON a.stall_id = s.stall_id 
                            WHERE a.vendor_id = :vid AND a.status = 'Active'");
    $stmt->execute([':vid' => $vendorId]);
    echo json_encode($stmt->fetchAll());
} catch (PDOException $e) {
    echo json_encode([]);
}
