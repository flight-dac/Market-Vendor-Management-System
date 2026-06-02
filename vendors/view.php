<?php
/**
 * View Vendor Detail Page
 * Market Vendor Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$pageTitle = 'Vendor Details';
$vendorId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$vendorId) {
    setFlashMessage('Invalid vendor ID.', 'danger');
    redirect('/vendors/index.php');
}

$pdo = getDbConnection();

// Get vendor
$stmt = $pdo->prepare("SELECT * FROM vendors WHERE vendor_id = :id");
$stmt->execute([':id' => $vendorId]);
$vendor = $stmt->fetch();

if (!$vendor) {
    setFlashMessage('Vendor not found.', 'danger');
    redirect('/vendors/index.php');
}

// Get allocations
$stmt = $pdo->prepare("SELECT a.*, s.stall_number, s.location, s.section, s.monthly_fee 
                        FROM allocations a JOIN stalls s ON a.stall_id = s.stall_id 
                        WHERE a.vendor_id = :vid ORDER BY a.created_at DESC");
$stmt->execute([':vid' => $vendorId]);
$allocations = $stmt->fetchAll();

// Get payments
$stmt = $pdo->prepare("SELECT p.*, u.full_name as recorded_by_name 
                        FROM payments p LEFT JOIN users u ON p.recorded_by = u.user_id 
                        WHERE p.vendor_id = :vid ORDER BY p.payment_date DESC LIMIT 10");
$stmt->execute([':vid' => $vendorId]);
$payments = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="container-fluid px-4 py-3">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>/dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>/vendors/index.php">Vendors</a></li>
            <li class="breadcrumb-item active"><?php echo htmlspecialchars($vendor['full_name']); ?></li>
        </ol>
    </nav>

    <div class="row g-3">
        <!-- Vendor Info -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-4">
                    <div class="avatar-lg bg-primary-soft text-primary rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" style="width:80px;height:80px;font-size:32px;font-weight:700;">
                        <?php echo strtoupper(substr($vendor['full_name'], 0, 1)); ?>
                    </div>
                    <h5 class="fw-bold mb-1"><?php echo htmlspecialchars($vendor['full_name']); ?></h5>
                    <div class="mb-2"><?php echo getStatusBadge($vendor['status']); ?></div>
                    <p class="text-muted small mb-3">
                        <i class="bi bi-briefcase me-1"></i><?php echo htmlspecialchars($vendor['business_type']); ?>
                        <?php if ($vendor['business_name']): ?> | <?php echo htmlspecialchars($vendor['business_name']); ?><?php endif; ?>
                    </p>
                    <hr>
                    <div class="text-start small">
                        <div class="mb-2"><i class="bi bi-telephone me-2 text-muted"></i><?php echo htmlspecialchars($vendor['phone']); ?></div>
                        <div class="mb-2"><i class="bi bi-envelope me-2 text-muted"></i><?php echo htmlspecialchars($vendor['email'] ?? '-'); ?></div>
                        <div class="mb-2"><i class="bi bi-card-text me-2 text-muted"></i><?php echo htmlspecialchars($vendor['national_id']); ?></div>
                        <div class="mb-2"><i class="bi bi-geo-alt me-2 text-muted"></i><?php echo htmlspecialchars($vendor['address'] ?? '-'); ?></div>
                        <div class="mb-2"><i class="bi bi-calendar me-2 text-muted"></i>Registered: <?php echo formatDate($vendor['registration_date']); ?></div>
                    </div>
                    <hr>
                    <div class="d-grid gap-2">
                        <a href="<?php echo BASE_URL; ?>/vendors/edit.php?id=<?php echo $vendor['vendor_id']; ?>" class="btn btn-warning btn-sm">
                            <i class="bi bi-pencil me-1"></i>Edit Vendor
                        </a>
                        <a href="<?php echo BASE_URL; ?>/allocations/create.php?vendor_id=<?php echo $vendor['vendor_id']; ?>" class="btn btn-primary btn-sm">
                            <i class="bi bi-diagram-3 me-1"></i>Assign Stall
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <!-- Allocations -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white border-0 py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-diagram-3 me-2 text-primary"></i>Stall Allocations</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr><th class="small">Stall</th><th class="small">Location</th><th class="small">Fee</th><th class="small">Start</th><th class="small">End</th><th class="small">Status</th></tr>
                            </thead>
                            <tbody>
                                <?php if (empty($allocations)): ?>
                                <tr><td colspan="6" class="text-center text-muted py-3">No allocations</td></tr>
                                <?php else: ?>
                                <?php foreach ($allocations as $a): ?>
                                <tr>
                                    <td class="fw-semibold small"><?php echo htmlspecialchars($a['stall_number']); ?></td>
                                    <td class="small"><?php echo htmlspecialchars($a['location']); ?></td>
                                    <td class="small"><?php echo formatCurrency($a['monthly_fee']); ?></td>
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

            <!-- Payments -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0"><i class="bi bi-cash-coin me-2 text-primary"></i>Payment History</h6>
                    <a href="<?php echo BASE_URL; ?>/payments/create.php?vendor_id=<?php echo $vendor['vendor_id']; ?>" class="btn btn-sm btn-primary">
                        <i class="bi bi-plus-lg"></i> Record Payment
                    </a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr><th class="small">Receipt</th><th class="small">Amount</th><th class="small">Month</th><th class="small">Method</th><th class="small">Date</th><th class="small">By</th></tr>
                            </thead>
                            <tbody>
                                <?php if (empty($payments)): ?>
                                <tr><td colspan="6" class="text-center text-muted py-3">No payments recorded</td></tr>
                                <?php else: ?>
                                <?php foreach ($payments as $p): ?>
                                <tr>
                                    <td class="small font-monospace"><?php echo htmlspecialchars($p['receipt_number']); ?></td>
                                    <td class="fw-semibold small"><?php echo formatCurrency($p['amount']); ?></td>
                                    <td class="small"><?php echo htmlspecialchars(date('M Y', strtotime($p['payment_month'] . '-01'))); ?></td>
                                    <td class="small"><?php echo htmlspecialchars($p['payment_method']); ?></td>
                                    <td class="small text-muted"><?php echo formatDate($p['payment_date']); ?></td>
                                    <td class="small text-muted"><?php echo htmlspecialchars($p['recorded_by_name'] ?? '-'); ?></td>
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

<?php
include __DIR__ . '/../includes/footer.php';
?>
