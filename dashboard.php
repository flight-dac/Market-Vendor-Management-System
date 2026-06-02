<?php
/**
 * Admin Dashboard
 * Market Vendor Management System
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_check.php';

$pageTitle = 'Dashboard';
$useCharts = true;

// Auto-generate notifications on dashboard load (check every 5 minutes)
$notificationCheckInterval = 300; // 5 minutes
$lastCheck = $_SESSION['last_notification_check'] ?? 0;
if ((time() - $lastCheck) > $notificationCheckInterval) {
    require_once __DIR__ . '/includes/functions.php';
    autoGenerateNotifications();
    $_SESSION['last_notification_check'] = time();
}

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';

// Get statistics
try {
    $pdo = getDbConnection();

    // Total vendors
    $totalVendors = getCount('vendors');
    $activeVendors = getCount('vendors', "status = 'Active'");

    // Total stalls
    $totalStalls = getCount('stalls');
    $availableStalls = getCount('stalls', "status = 'Available'");
    $occupiedStalls = getCount('stalls', "status = 'Occupied'");

    // Monthly payments current month
    $currentMonth = date('Y-m');
    $monthlyPayments = getSum('payments', 'amount', "payment_month = :month", [':month' => $currentMonth]);

    // Total payments all time
    $totalPayments = getSum('payments', 'amount');

    // Recent allocations
    $stmt = $pdo->query("SELECT a.*, v.full_name as vendor_name, v.business_name, s.stall_number, s.location 
                          FROM allocations a 
                          JOIN vendors v ON a.vendor_id = v.vendor_id 
                          JOIN stalls s ON a.stall_id = s.stall_id 
                          ORDER BY a.created_at DESC LIMIT 5");
    $recentAllocations = $stmt->fetchAll();

    // Recent payments
    $stmt = $pdo->query("SELECT p.*, v.full_name as vendor_name 
                          FROM payments p 
                          JOIN vendors v ON p.vendor_id = v.vendor_id 
                          ORDER BY p.created_at DESC LIMIT 5");
    $recentPayments = $stmt->fetchAll();

    // Recent activities (audit logs)
    $stmt = $pdo->query("SELECT a.*, u.full_name as user_name 
                          FROM audit_logs a 
                          LEFT JOIN users u ON a.user_id = u.user_id 
                          ORDER BY a.created_at DESC LIMIT 7");
    $recentActivities = $stmt->fetchAll();

    // Payment trends for chart (last 6 months)
    $stmt = $pdo->query("SELECT payment_month, SUM(amount) as total 
                          FROM payments 
                          WHERE payment_date >= date('now', '-6 months') 
                          GROUP BY payment_month 
                          ORDER BY payment_month ASC");
    $paymentTrends = $stmt->fetchAll();

    // Vendor registration trends
    $stmt = $pdo->query("SELECT strftime('%Y-%m', registration_date) as month, COUNT(*) as total 
                          FROM vendors 
                          WHERE registration_date >= date('now', '-6 months') 
                          GROUP BY strftime('%Y-%m', registration_date) 
                          ORDER BY month ASC");
    $vendorTrends = $stmt->fetchAll();

    // Stall status distribution
    $stmt = $pdo->query("SELECT status, COUNT(*) as total FROM stalls GROUP BY status");
    $stallDistribution = $stmt->fetchAll();

    // Overdue payments - using prepared statement
    $stmt = $pdo->prepare("SELECT v.vendor_id, v.full_name, v.phone, s.stall_number, s.monthly_fee, a.allocation_id
                          FROM vendors v 
                          JOIN allocations a ON v.vendor_id = a.vendor_id AND a.status = 'Active'
                          JOIN stalls s ON a.stall_id = s.stall_id
                          WHERE v.vendor_id NOT IN (
                              SELECT DISTINCT p.vendor_id FROM payments p 
                              WHERE p.payment_month = :current_month
                          )");
    $stmt->execute([':current_month' => $currentMonth]);
    $overdueVendors = $stmt->fetchAll();

    // Active allocations count
    $activeAllocations = getCount('allocations', "status = 'Active'");

} catch (PDOException $e) {
    $totalVendors = 0;
    $activeVendors = 0;
    $totalStalls = 0;
    $availableStalls = 0;
    $occupiedStalls = 0;
    $monthlyPayments = 0;
    $totalPayments = 0;
    $recentAllocations = [];
    $recentPayments = [];
    $recentActivities = [];
    $paymentTrends = [];
    $vendorTrends = [];
    $stallDistribution = [];
    $overdueVendors = [];
    $activeAllocations = 0;
}
?>

<div class="container-fluid px-4 py-3">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0">Dashboard</h4>
            <p class="text-muted small mb-0">Welcome back, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?>!</p>
        </div>
        <div>
            <span class="text-muted small"><i class="bi bi-calendar3 me-1"></i><?php echo date('l, d F Y'); ?></span>
        </div>
    </div>

    <?php echo displayFlashMessage(); ?>

    <!-- Stat Cards -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card stat-card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="stat-label mb-1">Total Vendors</p>
                            <h3 class="stat-value mb-0"><?php echo number_format($totalVendors); ?></h3>
                            <small class="text-success"><i class="bi bi-arrow-up me-1"></i><?php echo $activeVendors; ?> active</small>
                        </div>
                        <div class="stat-icon bg-primary-soft">
                            <i class="bi bi-people text-primary"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card stat-card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="stat-label mb-1">Total Stalls</p>
                            <h3 class="stat-value mb-0"><?php echo number_format($totalStalls); ?></h3>
                            <small class="text-success"><i class="bi bi-check-circle me-1"></i><?php echo $availableStalls; ?> available</small>
                        </div>
                        <div class="stat-icon bg-success-soft">
                            <i class="bi bi-building text-success"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card stat-card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="stat-label mb-1">Active Allocations</p>
                            <h3 class="stat-value mb-0"><?php echo number_format($activeAllocations); ?></h3>
                            <small class="text-warning"><i class="bi bi-diagram-3 me-1"></i><?php echo $occupiedStalls; ?> stalls occupied</small>
                        </div>
                        <div class="stat-icon bg-warning-soft">
                            <i class="bi bi-diagram-3 text-warning"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card stat-card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="stat-label mb-1">Monthly Payments</p>
                            <h3 class="stat-value mb-0"><?php echo formatCurrency($monthlyPayments); ?></h3>
                            <small class="text-info"><i class="bi bi-cash-stack me-1"></i>Total: <?php echo formatCurrency($totalPayments); ?></small>
                        </div>
                        <div class="stat-icon bg-accent-soft">
                            <i class="bi bi-cash-coin text-accent"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row g-3 mb-4">
        <div class="col-xl-8 col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-bar-chart-line me-2 text-primary"></i>Payment & Vendor Trends</h6>
                </div>
                <div class="card-body">
                    <canvas id="trendsChart" height="280"></canvas>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-pie-chart me-2 text-primary"></i>Stall Status</h6>
                </div>
                <div class="card-body">
                    <canvas id="stallPieChart" height="280"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Tables Row -->
    <div class="row g-3 mb-4">
        <!-- Recent Allocations -->
        <div class="col-xl-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0"><i class="bi bi-diagram-3 me-2 text-primary"></i>Recent Allocations</h6>
                    <a href="<?php echo BASE_URL; ?>/allocations/index.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="small">Vendor</th>
                                    <th class="small">Stall</th>
                                    <th class="small">Status</th>
                                    <th class="small">Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recentAllocations)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-3">No allocations yet</td></tr>
                                <?php else: ?>
                                <?php foreach ($recentAllocations as $a): ?>
                                <tr>
                                    <td><span class="fw-semibold small"><?php echo htmlspecialchars($a['vendor_name']); ?></span></td>
                                    <td><span class="small"><?php echo htmlspecialchars($a['stall_number']); ?></span></td>
                                    <td><?php echo getStatusBadge($a['status']); ?></td>
                                    <td class="small text-muted"><?php echo formatDate($a['allocation_date']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <!-- Recent Payments -->
        <div class="col-xl-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0"><i class="bi bi-cash-coin me-2 text-primary"></i>Recent Payments</h6>
                    <a href="<?php echo BASE_URL; ?>/payments/index.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="small">Vendor</th>
                                    <th class="small">Amount</th>
                                    <th class="small">Method</th>
                                    <th class="small">Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recentPayments)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-3">No payments yet</td></tr>
                                <?php else: ?>
                                <?php foreach ($recentPayments as $p): ?>
                                <tr>
                                    <td><span class="fw-semibold small"><?php echo htmlspecialchars($p['vendor_name']); ?></span></td>
                                    <td><span class="small"><?php echo formatCurrency($p['amount']); ?></span></td>
                                    <td><span class="small"><?php echo htmlspecialchars($p['payment_method']); ?></span></td>
                                    <td class="small text-muted"><?php echo formatDate($p['payment_date']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <!-- Overdue Payments Alert -->
        <?php if (!empty($overdueVendors)): ?>
        <div class="col-xl-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-danger text-white py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-exclamation-triangle me-2"></i>Overdue Payments - <?php echo date('F Y'); ?></h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="small">Vendor</th>
                                    <th class="small">Phone</th>
                                    <th class="small">Stall</th>
                                    <th class="small">Amount Due</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($overdueVendors as $ov): ?>
                                <tr>
                                    <td class="fw-semibold small"><?php echo htmlspecialchars($ov['full_name']); ?></td>
                                    <td class="small"><?php echo htmlspecialchars($ov['phone']); ?></td>
                                    <td class="small"><?php echo htmlspecialchars($ov['stall_number']); ?></td>
                                    <td class="small text-danger fw-bold"><?php echo formatCurrency($ov['monthly_fee']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Recent Activities -->
        <div class="col-xl-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-activity me-2 text-primary"></i>Recent Activities</h6>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        <?php if (empty($recentActivities)): ?>
                        <div class="list-group-item text-muted text-center py-3 small">No activities recorded yet</div>
                        <?php else: ?>
                        <?php foreach ($recentActivities as $act): ?>
                        <div class="list-group-item py-2 px-3">
                            <div class="d-flex align-items-center">
                                <div class="activity-dot me-2 <?php
                                    switch ($act['action']) {
                                        case 'Login': echo 'bg-success'; break;
                                        case 'Logout': echo 'bg-secondary'; break;
                                        case 'Create': echo 'bg-primary'; break;
                                        case 'Update': echo 'bg-warning'; break;
                                        case 'Delete': echo 'bg-danger'; break;
                                        default: echo 'bg-info';
                                    }
                                ?>"></div>
                                <div class="flex-grow-1">
                                    <span class="fw-semibold small"><?php echo htmlspecialchars($act['action']); ?></span>
                                    <span class="text-muted small"> - <?php echo htmlspecialchars($act['description'] ?? $act['module']); ?></span>
                                </div>
                                <small class="text-muted ms-2" style="white-space:nowrap;font-size:10px;">
                                    <?php echo timeElapsed($act['created_at']); ?>
                                </small>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Pass chart data to JavaScript
$chartData = [
    'paymentTrends' => [
        'labels' => array_map(function($t) { return date('M Y', strtotime($t['payment_month'] . '-01')); }, $paymentTrends),
        'data' => array_map(function($t) { return (float)$t['total']; }, $paymentTrends),
    ],
    'vendorTrends' => [
        'labels' => array_map(function($t) { return date('M Y', strtotime($t['month'] . '-01')); }, $vendorTrends),
        'data' => array_map(function($t) { return (int)$t['total']; }, $vendorTrends),
    ],
    'stallDistribution' => [
        'labels' => array_map(function($s) { return $s['status']; }, $stallDistribution),
        'data' => array_map(function($s) { return (int)$s['total']; }, $stallDistribution),
        'colors' => [
            'Available' => '#2E7D32',
            'Occupied' => '#FF9800',
            'Under Maintenance' => '#F44336',
            'Reserved' => '#6A1B9A',
        ],
    ],
];
echo '<script>window.chartData = ' . json_encode($chartData) . ';</script>';
?>

<?php
include __DIR__ . '/includes/footer.php';
?>
