<?php
/**
 * Payment History by Vendor Page
 * Market Vendor Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$pageTitle = 'Payment History';
$vendorId = isset($_GET['vendor_id']) ? (int)$_GET['vendor_id'] : 0;

$pdo = getDbConnection();

if ($vendorId) {
    $stmt = $pdo->prepare("SELECT * FROM vendors WHERE vendor_id = :id");
    $stmt->execute([':id' => $vendorId]);
    $vendor = $stmt->fetch();
    if (!$vendor) { setFlashMessage('Vendor not found.', 'danger'); redirect('/payments/index.php'); }
    $pageTitle = 'Payment History - ' . $vendor['full_name'];
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';

$stmt = $vendorId 
    ? $pdo->prepare("SELECT p.*, v.full_name as vendor_name, s.stall_number FROM payments p JOIN vendors v ON p.vendor_id = v.vendor_id LEFT JOIN allocations a ON p.allocation_id = a.allocation_id LEFT JOIN stalls s ON a.stall_id = s.stall_id WHERE p.vendor_id = :vid ORDER BY p.payment_date DESC")
    : $pdo->query("SELECT p.*, v.full_name as vendor_name, s.stall_number FROM payments p JOIN vendors v ON p.vendor_id = v.vendor_id LEFT JOIN allocations a ON p.allocation_id = a.allocation_id LEFT JOIN stalls s ON a.stall_id = s.stall_id ORDER BY p.payment_date DESC LIMIT 50");

if ($vendorId) $stmt->execute([':vid' => $vendorId]);
$payments = $stmt->fetchAll();

// Calculate totals
$totalPaid = array_sum(array_column($payments, 'amount'));
$totalMonths = count(array_unique(array_column($payments, 'payment_month')));
?>

<div class="container-fluid px-4 py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-0">Payment History</h4>
            <?php if ($vendorId): ?>
            <p class="text-muted small mb-0"><?php echo htmlspecialchars($vendor['full_name']); ?> - <?php echo htmlspecialchars($vendor['business_type']); ?></p>
            <?php endif; ?>
        </div>
        <?php if ($vendorId): ?>
        <a href="<?php echo BASE_URL; ?>/payments/create.php?vendor_id=<?php echo $vendorId; ?>" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Record Payment</a>
        <?php endif; ?>
    </div>

    <?php if ($vendorId): ?>
    <div class="row g-2 mb-3">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body py-2 text-center">
                    <small class="text-muted">Total Paid</small>
                    <h5 class="fw-bold mb-0 text-success"><?php echo formatCurrency($totalPaid); ?></h5>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body py-2 text-center">
                    <small class="text-muted">Months Covered</small>
                    <h5 class="fw-bold mb-0 text-primary"><?php echo $totalMonths; ?></h5>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body py-2 text-center">
                    <small class="text-muted">Total Payments</small>
                    <h5 class="fw-bold mb-0 text-warning"><?php echo count($payments); ?></h5>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr><th class="small">#</th><th class="small">Receipt</th><th class="small">Vendor</th><th class="small">Amount</th><th class="small">Month</th><th class="small">Method</th><th class="small">Stall</th><th class="small">Date</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($payments)): ?>
                        <tr><td colspan="8" class="text-center py-4 text-muted">No payments found</td></tr>
                        <?php else: ?>
                        <?php foreach ($payments as $i => $p): ?>
                        <tr>
                            <td class="small text-muted"><?php echo $i+1; ?></td>
                            <td class="small font-monospace"><a href="<?php echo BASE_URL; ?>/payments/receipt.php?id=<?php echo $p['payment_id']; ?>"><?php echo htmlspecialchars($p['receipt_number']); ?></a></td>
                            <td class="small fw-semibold"><?php echo htmlspecialchars($p['vendor_name']); ?></td>
                            <td class="fw-bold small text-success"><?php echo formatCurrency($p['amount']); ?></td>
                            <td class="small"><?php echo date('M Y', strtotime($p['payment_month'].'-01')); ?></td>
                            <td class="small"><?php echo htmlspecialchars($p['payment_method']); ?></td>
                            <td class="small"><?php echo htmlspecialchars($p['stall_number'] ?? '-'); ?></td>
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

<?php include __DIR__ . '/../includes/footer.php'; ?>
