<?php
/**
 * View Allocation Detail Page
 * Market Vendor Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$pageTitle = 'Allocation Details';
$allocationId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$allocationId) { setFlashMessage('Invalid allocation ID.', 'danger'); redirect('/allocations/index.php'); }

$pdo = getDbConnection();
$stmt = $pdo->prepare("SELECT a.*, v.full_name as vendor_name, v.phone as vendor_phone, v.business_type, v.national_id,
                        s.stall_number, s.location, s.section, s.size_sqm, s.monthly_fee,
                        u.full_name as assigned_by_name
                        FROM allocations a 
                        JOIN vendors v ON a.vendor_id = v.vendor_id 
                        JOIN stalls s ON a.stall_id = s.stall_id 
                        LEFT JOIN users u ON a.assigned_by = u.user_id 
                        WHERE a.allocation_id = :id");
$stmt->execute([':id' => $allocationId]);
$allocation = $stmt->fetch();
if (!$allocation) { setFlashMessage('Allocation not found.', 'danger'); redirect('/allocations/index.php'); }

// Get history
$stmt = $pdo->prepare("SELECT h.*, u.full_name as performed_by_name FROM allocation_history h LEFT JOIN users u ON h.performed_by = u.user_id WHERE h.allocation_id = :aid ORDER BY h.action_date ASC");
$stmt->execute([':aid' => $allocationId]);
$history = $stmt->fetchAll();

// Get payments
$stmt = $pdo->prepare("SELECT p.* FROM payments p WHERE p.allocation_id = :aid ORDER BY p.payment_date DESC");
$stmt->execute([':aid' => $allocationId]);
$payments = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="container-fluid px-4 py-3">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>/dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>/allocations/index.php">Allocations</a></li>
            <li class="breadcrumb-item active">#<?php echo $allocationId; ?></li>
        </ol>
    </nav>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="fw-bold mb-3"><i class="bi bi-info-circle me-2 text-primary"></i>Allocation Info</h6>
                    <div class="small">
                        <div class="mb-2"><span class="text-muted">Status:</span><br><?php echo getStatusBadge($allocation['status']); ?></div>
                        <div class="mb-2"><span class="text-muted">Start Date:</span><br><?php echo formatDate($allocation['start_date']); ?></div>
                        <div class="mb-2"><span class="text-muted">End Date:</span><br><?php echo formatDate($allocation['end_date']) ?: 'Indefinite'; ?></div>
                        <div class="mb-2"><span class="text-muted">Assigned By:</span><br><?php echo htmlspecialchars($allocation['assigned_by_name'] ?? '-'); ?></div>
                        <div class="mb-2"><span class="text-muted">Created:</span><br><?php echo formatDatetime($allocation['created_at']); ?></div>
                    </div>
                    <hr>
                    <h6 class="fw-bold mb-3"><i class="bi bi-building me-2 text-warning"></i>Stall Details</h6>
                    <div class="small">
                        <div class="mb-1"><strong><?php echo htmlspecialchars($allocation['stall_number']); ?></strong></div>
                        <div class="mb-1"><?php echo htmlspecialchars($allocation['location']); ?></div>
                        <div class="mb-1"><?php echo htmlspecialchars($allocation['section'] ?? ''); ?></div>
                        <div class="mb-1"><?php echo number_format($allocation['size_sqm'], 1); ?> sqm</div>
                        <div class="fw-bold text-primary"><?php echo formatCurrency($allocation['monthly_fee']); ?>/month</div>
                    </div>
                </div>
                <div class="card-footer bg-white border-0">
                    <?php if ($allocation['status'] === 'Active'): ?>
                    <a href="<?php echo BASE_URL; ?>/allocations/transfer.php?id=<?php echo $allocationId; ?>" class="btn btn-primary btn-sm w-100"><i class="bi bi-arrow-left-right me-1"></i>Transfer Stall</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <!-- Vendor Info -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white border-0 py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-person me-2 text-primary"></i>Vendor Information</h6>
                </div>
                <div class="card-body">
                    <div class="row g-2 small">
                        <div class="col-md-6"><span class="text-muted">Name:</span> <strong><?php echo htmlspecialchars($allocation['vendor_name']); ?></strong></div>
                        <div class="col-md-6"><span class="text-muted">Phone:</span> <?php echo htmlspecialchars($allocation['vendor_phone']); ?></div>
                        <div class="col-md-6"><span class="text-muted">Business Type:</span> <?php echo htmlspecialchars($allocation['business_type']); ?></div>
                        <div class="col-md-6"><span class="text-muted">National ID:</span> <?php echo htmlspecialchars($allocation['national_id']); ?></div>
                    </div>
                </div>
            </div>

            <!-- History -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white border-0 py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-clock-history me-2 text-primary"></i>Allocation History</h6>
                </div>
                <div class="card-body p-0">
                    <ul class="timeline list-unstyled px-3 py-2">
                        <?php foreach ($history as $h): ?>
                        <li class="timeline-item pb-3">
                            <div class="d-flex">
                                <div class="timeline-dot me-3 mt-1">
                                    <span class="badge bg-<?php echo $h['action'] === 'Created' ? 'success' : ($h['action'] === 'Transferred' ? 'warning' : 'danger'); ?> rounded-pill" style="width:10px;height:10px;display:block;padding:0;"></span>
                                </div>
                                <div>
                                    <strong class="small"><?php echo htmlspecialchars($h['action']); ?></strong>
                                    <p class="mb-0 small text-muted"><?php echo htmlspecialchars($h['reason'] ?? 'No reason provided'); ?></p>
                                    <small class="text-muted"><?php echo htmlspecialchars($h['performed_by_name'] ?? 'System'); ?> - <?php echo timeElapsed($h['action_date']); ?></small>
                                </div>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>

            <!-- Payments -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0"><i class="bi bi-cash-coin me-2 text-primary"></i>Payments</h6>
                    <a href="<?php echo BASE_URL; ?>/payments/create.php?vendor_id=<?php echo $allocation['vendor_id']; ?>&allocation_id=<?php echo $allocationId; ?>" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg"></i> Record Payment</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light"><tr><th class="small">Receipt</th><th class="small">Amount</th><th class="small">Month</th><th class="small">Method</th><th class="small">Date</th></tr></thead>
                            <tbody>
                                <?php if (empty($payments)): ?>
                                <tr><td colspan="5" class="text-center text-muted py-3">No payments</td></tr>
                                <?php else: ?>
                                <?php foreach ($payments as $p): ?>
                                <tr>
                                    <td class="small font-monospace"><?php echo htmlspecialchars($p['receipt_number']); ?></td>
                                    <td class="fw-semibold small"><?php echo formatCurrency($p['amount']); ?></td>
                                    <td class="small"><?php echo date('M Y', strtotime($p['payment_month'].'-01')); ?></td>
                                    <td class="small"><?php echo htmlspecialchars($p['payment_method']); ?></td>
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
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
