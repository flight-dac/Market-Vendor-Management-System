<?php
/**
 * View Stall Detail Page
 * Market Vendor Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$pageTitle = 'Stall Details';
$stallId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$stallId) { setFlashMessage('Invalid stall ID.', 'danger'); redirect('/stalls/index.php'); }

$pdo = getDbConnection();
$stmt = $pdo->prepare("SELECT * FROM stalls WHERE stall_id = :id");
$stmt->execute([':id' => $stallId]);
$stall = $stmt->fetch();

if (!$stall) { setFlashMessage('Stall not found.', 'danger'); redirect('/stalls/index.php'); }

// Get current/vendor allocations
$stmt = $pdo->prepare("SELECT a.*, v.full_name as vendor_name, v.phone as vendor_phone, v.business_type 
                        FROM allocations a JOIN vendors v ON a.vendor_id = v.vendor_id 
                        WHERE a.stall_id = :sid ORDER BY a.created_at DESC");
$stmt->execute([':sid' => $stallId]);
$allocations = $stmt->fetchAll();

// Payment history for this stall
$stmt = $pdo->prepare("SELECT p.*, v.full_name as vendor_name FROM payments p 
                        JOIN vendors v ON p.vendor_id = v.vendor_id 
                        WHERE p.allocation_id IN (SELECT allocation_id FROM allocations WHERE stall_id = :sid) 
                        ORDER BY p.payment_date DESC LIMIT 5");
$stmt->execute([':sid' => $stallId]);
$payments = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="container-fluid px-4 py-3">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>/dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>/stalls/index.php">Stalls</a></li>
            <li class="breadcrumb-item active"><?php echo htmlspecialchars($stall['stall_number']); ?></li>
        </ol>
    </nav>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-4">
                    <div class="avatar-lg bg-success-soft text-success rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" style="width:80px;height:80px;font-size:32px;font-weight:700;">
                        <i class="bi bi-building"></i>
                    </div>
                    <h5 class="fw-bold mb-1">Stall <?php echo htmlspecialchars($stall['stall_number']); ?></h5>
                    <div class="mb-2"><?php echo getStatusBadge($stall['status']); ?></div>
                    <hr>
                    <div class="text-start small">
                        <div class="mb-2"><i class="bi bi-geo-alt me-2 text-muted"></i><?php echo htmlspecialchars($stall['location']); ?></div>
                        <div class="mb-2"><i class="bi bi-layers me-2 text-muted"></i><?php echo htmlspecialchars($stall['section'] ?? '-'); ?></div>
                        <div class="mb-2"><i class="bi bi-arrows-angle-expand me-2 text-muted"></i><?php echo number_format($stall['size_sqm'], 1); ?> sqm</div>
                        <div class="mb-2"><i class="bi bi-cash me-2 text-muted"></i><strong><?php echo formatCurrency($stall['monthly_fee']); ?>/month</strong></div>
                    </div>
                    <hr>
                    <div class="d-grid gap-2">
                        <a href="<?php echo BASE_URL; ?>/stalls/edit.php?id=<?php echo $stall['stall_id']; ?>" class="btn btn-warning btn-sm"><i class="bi bi-pencil me-1"></i>Edit Stall</a>
                        <?php if ($stall['status'] === 'Available'): ?>
                        <a href="<?php echo BASE_URL; ?>/allocations/create.php?stall_id=<?php echo $stall['stall_id']; ?>" class="btn btn-primary btn-sm"><i class="bi bi-diagram-3 me-1"></i>Assign Vendor</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white border-0 py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-diagram-3 me-2 text-primary"></i>Allocation History</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr><th class="small">Vendor</th><th class="small">Business</th><th class="small">Start</th><th class="small">End</th><th class="small">Status</th></tr>
                            </thead>
                            <tbody>
                                <?php if (empty($allocations)): ?>
                                <tr><td colspan="5" class="text-center text-muted py-3">No allocation history</td></tr>
                                <?php else: ?>
                                <?php foreach ($allocations as $a): ?>
                                <tr>
                                    <td class="fw-semibold small"><?php echo htmlspecialchars($a['vendor_name']); ?></td>
                                    <td class="small"><?php echo htmlspecialchars($a['business_type']); ?></td>
                                    <td class="small"><?php echo formatDate($a['start_date']); ?></td>
                                    <td class="small"><?php echo formatDate($a['end_date']); ?></td>
                                    <td><?php echo getStatusBadge($a['status']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-cash-coin me-2 text-primary"></i>Payment History</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr><th class="small">Vendor</th><th class="small">Receipt</th><th class="small">Amount</th><th class="small">Date</th><th class="small">Method</th></tr>
                            </thead>
                            <tbody>
                                <?php if (empty($payments)): ?>
                                <tr><td colspan="5" class="text-center text-muted py-3">No payments</td></tr>
                                <?php else: ?>
                                <?php foreach ($payments as $p): ?>
                                <tr>
                                    <td class="small"><?php echo htmlspecialchars($p['vendor_name']); ?></td>
                                    <td class="small font-monospace"><?php echo htmlspecialchars($p['receipt_number']); ?></td>
                                    <td class="fw-semibold small"><?php echo formatCurrency($p['amount']); ?></td>
                                    <td class="small text-muted"><?php echo formatDate($p['payment_date']); ?></td>
                                    <td class="small"><?php echo htmlspecialchars($p['payment_method']); ?></td>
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
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
