<?php
/**
 * Helper Functions
 * Market Vendor Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';

/**
 * Sanitize input data
 */
function sanitize($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Redirect to a URL
 */
function redirect($url) {
    header("Location: " . BASE_URL . $url);
    exit();
}

// ===== CSRF PROTECTION =====

/**
 * Generate and store a CSRF token in the session
 */
function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Get the current CSRF token
 */
function getCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        return generateCsrfToken();
    }
    return $_SESSION['csrf_token'];
}

/**
 * Render a hidden CSRF token input field
 */
function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' . getCsrfToken() . '">';
}

/**
 * Validate the submitted CSRF token against the session token
 */
function validateCsrfToken($token) {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Check CSRF token on POST requests. Call this at the top of form handlers.
 */
function checkCsrfToken() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (!validateCsrfToken($token)) {
            setFlashMessage('Invalid form submission. Please try again.', 'danger');
            // Redirect back to the referring page, or fall back to dashboard
            $referer = $_SERVER['HTTP_REFERER'] ?? '';
            if (!empty($referer) && strpos($referer, BASE_URL) !== false) {
                header('Location: ' . $referer);
                exit();
            }
            redirect('/dashboard.php');
        }
        // Regenerate CSRF token after successful validation to prevent reuse
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

/**
 * Display a formatted alert message
 */
function showAlert($message, $type = 'success') {
    $icons = [
        'success' => 'bi-check-circle-fill',
        'danger'  => 'bi-exclamation-triangle-fill',
        'warning' => 'bi-exclamation-circle-fill',
        'info'    => 'bi-info-circle-fill',
    ];
    $icon = $icons[$type] ?? 'bi-info-circle-fill';
    return '<div class="alert alert-' . $type . ' alert-dismissible fade show d-flex align-items-center" role="alert">
        <i class="bi ' . $icon . ' me-2"></i>
        <div>' . htmlspecialchars($message) . '</div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>';
}

/**
 * Display flash message from session
 */
function displayFlashMessage() {
    $output = '';
    if (isset($_SESSION['success_message'])) {
        $output .= showAlert($_SESSION['success_message'], 'success');
        unset($_SESSION['success_message']);
    }
    if (isset($_SESSION['error_message'])) {
        $output .= showAlert($_SESSION['error_message'], 'danger');
        unset($_SESSION['error_message']);
    }
    if (isset($_SESSION['warning_message'])) {
        $output .= showAlert($_SESSION['warning_message'], 'warning');
        unset($_SESSION['warning_message']);
    }
    if (isset($_SESSION['info_message'])) {
        $output .= showAlert($_SESSION['info_message'], 'info');
        unset($_SESSION['info_message']);
    }
    return $output;
}

/**
 * Set flash message
 */
function setFlashMessage($message, $type = 'success') {
    switch ($type) {
        case 'success': $_SESSION['success_message'] = $message; break;
        case 'error':
        case 'danger':  $_SESSION['error_message'] = $message; break;
        case 'warning': $_SESSION['warning_message'] = $message; break;
        case 'info':    $_SESSION['info_message'] = $message; break;
    }
}

/**
 * Format currency
 */
function formatCurrency($amount) {
    return number_format($amount, 0, '.', ',') . ' ' . MARKET_CURRENCY;
}

/**
 * Format date
 */
function formatDate($date) {
    if (!$date || $date === '0000-00-00') return '-';
    return date(DATE_FORMAT, strtotime($date));
}

/**
 * Format datetime
 */
function formatDatetime($datetime) {
    if (!$datetime) return '-';
    return date(DATETIME_FORMAT, strtotime($datetime));
}

/**
 * Get status badge HTML
 */
function getStatusBadge($status) {
    $class = 'bg-secondary';
    switch (strtolower($status)) {
        case 'active':   $class = 'bg-success'; break;
        case 'inactive': $class = 'bg-secondary'; break;
        case 'suspended': $class = 'bg-danger'; break;
        case 'occupied': $class = 'bg-warning text-dark'; break;
        case 'available': $class = 'bg-success'; break;
        case 'under maintenance': $class = 'bg-danger'; break;
        case 'reserved': $class = 'bg-info'; break;
        case 'transferred': $class = 'bg-primary'; break;
        case 'cancelled': $class = 'bg-danger'; break;
        case 'expired': $class = 'bg-secondary'; break;
        case 'pending': $class = 'bg-warning text-dark'; break;
        case 'paid': $class = 'bg-success'; break;
        case 'overdue': $class = 'bg-danger'; break;
        case 'admin': $class = 'bg-accent'; break;
        case 'officer': $class = 'bg-secondary'; break;
    }
    return '<span class="badge ' . $class . '">' . htmlspecialchars($status) . '</span>';
}

/**
 * Log activity to audit trail
 */
function logActivity($action, $module, $record_id = null, $description = '') {
    try {
        $pdo = getDbConnection();
        $stmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, module, record_id, description, ip_address, user_agent) 
                               VALUES (:user_id, :action, :module, :record_id, :description, :ip_address, :user_agent)");
        $stmt->execute([
            ':user_id'     => $_SESSION['user_id'] ?? null,
            ':action'      => $action,
            ':module'      => $module,
            ':record_id'   => $record_id,
            ':description' => $description,
            ':ip_address'  => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            ':user_agent'  => $_SERVER['HTTP_USER_AGENT'] ?? '',
        ]);
    } catch (PDOException $e) {
        // Silently fail - audit logging should not break the application
    }
}

/**
 * Generate a unique receipt number
 */
function generateReceiptNumber() {
    return 'RCPT-' . date('Y') . '-' . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

/**
 * Get total count from a table
 */
function getCount($table, $condition = '1=1', $params = []) {
    try {
        $pdo = getDbConnection();
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM {$table} WHERE {$condition}");
        $stmt->execute($params);
        return (int)$stmt->fetch()['count'];
    } catch (PDOException $e) {
        return 0;
    }
}

/**
 * Get sum from a table
 */
function getSum($table, $column, $condition = '1=1', $params = []) {
    try {
        $pdo = getDbConnection();
        $stmt = $pdo->prepare("SELECT COALESCE(SUM({$column}), 0) as total FROM {$table} WHERE {$condition}");
        $stmt->execute($params);
        return (float)$stmt->fetch()['total'];
    } catch (PDOException $e) {
        return 0;
    }
}

/**
 * Generate pagination links
 */
function paginate($currentPage, $totalPages, $url) {
    if ($totalPages <= 1) return '';

    $html = '<nav aria-label="Page navigation"><ul class="pagination justify-content-center pagination-sm">';

    // Previous
    $prevDisabled = ($currentPage <= 1) ? 'disabled' : '';
    $prevUrl = ($currentPage > 1) ? $url . '&page=' . ($currentPage - 1) : '#';
    $html .= '<li class="page-item ' . $prevDisabled . '">
        <a class="page-link" href="' . $prevUrl . '" ' . ($prevDisabled ? 'tabindex="-1"' : '') . '>
            <i class="bi bi-chevron-left"></i>
        </a>
    </li>';

    // Pages
    $start = max(1, $currentPage - 2);
    $end = min($totalPages, $currentPage + 2);

    if ($start > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $url . '&page=1">1</a></li>';
        if ($start > 2) $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
    }

    for ($i = $start; $i <= $end; $i++) {
        $active = ($i == $currentPage) ? 'active' : '';
        $html .= '<li class="page-item ' . $active . '">
            <a class="page-link" href="' . $url . '&page=' . $i . '">' . $i . '</a>
        </li>';
    }

    if ($end < $totalPages) {
        if ($end < $totalPages - 1) $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        $html .= '<li class="page-item"><a class="page-link" href="' . $url . '&page=' . $totalPages . '">' . $totalPages . '</a></li>';
    }

    // Next
    $nextDisabled = ($currentPage >= $totalPages) ? 'disabled' : '';
    $nextUrl = ($currentPage < $totalPages) ? $url . '&page=' . ($currentPage + 1) : '#';
    $html .= '<li class="page-item ' . $nextDisabled . '">
        <a class="page-link" href="' . $nextUrl . '" ' . ($nextDisabled ? 'tabindex="-1"' : '') . '>
            <i class="bi bi-chevron-right"></i>
        </a>
    </li>';

    $html .= '</ul></nav>';
    return $html;
}

/**
 * Check if user has a specific role
 */
function hasRole($role) {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
}

/**
 * Check if user is admin
 */
function isAdmin() {
    return hasRole('Admin');
}

/**
 * Create notification
 */
function createNotification($type, $title, $message, $module = null, $related_id = null) {
    try {
        $pdo = getDbConnection();
        $stmt = $pdo->prepare("INSERT INTO notifications (type, title, message, related_module, related_id) 
                               VALUES (:type, :title, :message, :module, :related_id)");
        $stmt->execute([
            ':type'       => $type,
            ':title'      => $title,
            ':message'    => $message,
            ':module'     => $module,
            ':related_id' => $related_id,
        ]);
    } catch (PDOException $e) {
        // Silently fail
    }
}

/**
 * Get unread notification count
 */
function getUnreadNotificationCount() {
    return getCount('notifications', 'is_read = 0');
}

/**
 * Auto-generate notifications for overdue payments, expiring allocations
 * Should be called on dashboard load
 */
function autoGenerateNotifications() {
    try {
        $pdo = getDbConnection();
        $currentMonth = date('Y-m');
        
        // 1. Overdue payments - vendors with active allocations who haven't paid this month
        $stmt = $pdo->prepare("SELECT v.vendor_id, v.full_name, s.stall_number, s.monthly_fee
            FROM vendors v 
            JOIN allocations a ON v.vendor_id = a.vendor_id AND a.status = 'Active'
            JOIN stalls s ON a.stall_id = s.stall_id
            WHERE v.vendor_id NOT IN (
                SELECT DISTINCT p.vendor_id FROM payments p 
                WHERE p.payment_month = :month
            )
            AND NOT EXISTS (
                SELECT 1 FROM notifications n 
                WHERE n.type = 'payment_overdue' 
                AND n.related_id = v.vendor_id 
                AND n.created_at >= datetime('now', 'start of month')
            )");
        $stmt->execute([':month' => $currentMonth]);
        while ($row = $stmt->fetch()) {
            createNotification(
                'payment_overdue',
                'Payment Overdue - ' . $row['full_name'],
                $row['full_name'] . ' has an overdue payment of ' . formatCurrency($row['monthly_fee']) . ' for stall ' . $row['stall_number'] . '.',
                'payments',
                $row['vendor_id']
            );
        }
        
        // 2. Expiring allocations - allocations ending within 30 days
        $stmt = $pdo->prepare("SELECT a.allocation_id, v.full_name, s.stall_number, a.end_date
            FROM allocations a
            JOIN vendors v ON a.vendor_id = v.vendor_id
            JOIN stalls s ON a.stall_id = s.stall_id
            WHERE a.status = 'Active'
            AND a.end_date IS NOT NULL
            AND a.end_date BETWEEN date('now') AND date('now', '+30 days')
            AND NOT EXISTS (
                SELECT 1 FROM notifications n 
                WHERE n.type = 'allocation_expiring' 
                AND n.related_id = a.allocation_id
                AND n.created_at >= datetime('now', '-7 days')
            )");
        $stmt->execute();
        while ($row = $stmt->fetch()) {
            $daysLeft = (new DateTime())->diff(new DateTime($row['end_date']))->days;
            createNotification(
                'allocation_expiring',
                'Allocation Expiring - ' . $row['full_name'],
                $row['full_name'] . '\'s stall ' . $row['stall_number'] . ' allocation expires in ' . $daysLeft . ' days (' . $row['end_date'] . ').',
                'allocations',
                $row['allocation_id']
            );
        }
        
        // 3. New vendors registered in the last 24 hours
        $stmt = $pdo->prepare("SELECT v.vendor_id, v.full_name, v.business_type
            FROM vendors v
            WHERE v.created_at >= datetime('now', '-24 hours')
            AND NOT EXISTS (
                SELECT 1 FROM notifications n 
                WHERE n.type = 'new_vendor' 
                AND n.related_id = v.vendor_id
            )");
        $stmt->execute();
        while ($row = $stmt->fetch()) {
            createNotification(
                'new_vendor',
                'New Vendor Registered',
                $row['full_name'] . ' has been registered as a new ' . $row['business_type'] . ' vendor.',
                'vendors',
                $row['vendor_id']
            );
        }
    } catch (PDOException $e) {
        // Silently fail
    }
}

/**
 * Time elapsed string
 */
function timeElapsed($datetime) {
    if (!$datetime) return '';
    $now = new DateTime();
    $then = new DateTime($datetime);
    $diff = $now->diff($then);

    if ($diff->y > 0) return $diff->y . ' year' . ($diff->y > 1 ? 's' : '') . ' ago';
    if ($diff->m > 0) return $diff->m . ' month' . ($diff->m > 1 ? 's' : '') . ' ago';
    if ($diff->d > 0) return $diff->d . ' day' . ($diff->d > 1 ? 's' : '') . ' ago';
    if ($diff->h > 0) return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
    if ($diff->i > 0) return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' ago';
    return 'just now';
}
