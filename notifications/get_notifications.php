<?php
/**
 * AJAX: Get Notifications
 * Market Vendor Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

try {
    $pdo = getDbConnection();
    
    $action = isset($_GET['action']) ? $_GET['action'] : 'list';
    
    if ($action === 'count') {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM notifications WHERE is_read = 0");
        echo json_encode(['count' => (int)$stmt->fetch()['count']]);
        exit;
    }
    
    if ($action === 'mark_read') {
        $pdo->exec("UPDATE notifications SET is_read = 1 WHERE is_read = 0");
        echo json_encode(['success' => true]);
        exit;
    }
    
    // Default: list recent notifications
    $stmt = $pdo->query("SELECT * FROM notifications ORDER BY created_at DESC LIMIT 10");
    $notifications = $stmt->fetchAll();
    
    $iconMap = [
        'payment_overdue' => 'bi-exclamation-triangle text-danger',
        'allocation_expiring' => 'bi-clock text-warning',
        'new_vendor' => 'bi-person-plus text-success',
        'system' => 'bi-gear text-info',
    ];
    
    $result = [];
    foreach ($notifications as $n) {
        $n['icon'] = $iconMap[$n['type']] ?? 'bi-bell text-secondary';
        $n['time_ago'] = timeElapsed($n['created_at']);
        $result[] = $n;
    }
    
    echo json_encode($result);
} catch (PDOException $e) {
    echo json_encode(['error' => 'Database error']);
}
