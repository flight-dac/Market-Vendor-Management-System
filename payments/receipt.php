<?php
/**
 * Payment Receipt Page
 * Market Vendor Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$pageTitle = 'Payment Receipt';
$paymentId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$paymentId) { setFlashMessage('Invalid payment ID.', 'danger'); redirect('/payments/index.php'); }

$pdo = getDbConnection();
$stmt = $pdo->prepare("SELECT p.*, v.full_name as vendor_name, v.phone as vendor_phone, v.business_name, v.national_id,
                        u.full_name as recorded_by_name, s.stall_number, s.location
                        FROM payments p 
                        JOIN vendors v ON p.vendor_id = v.vendor_id 
                        LEFT JOIN users u ON p.recorded_by = u.user_id 
                        LEFT JOIN allocations a ON p.allocation_id = a.allocation_id 
                        LEFT JOIN stalls s ON a.stall_id = s.stall_id 
                        WHERE p.payment_id = :id");
$stmt->execute([':id' => $paymentId]);
$payment = $stmt->fetch();

if (!$payment) { setFlashMessage('Payment not found.', 'danger'); redirect('/payments/index.php'); }

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="container-fluid px-4 py-3">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>/dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>/payments/index.php">Payments</a></li>
            <li class="breadcrumb-item active">Receipt</li>
        </ol>
    </nav>

    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm" id="receipt">
                <div class="card-body p-4">
                    <!-- Receipt Header -->
                    <div class="text-center border-bottom pb-3 mb-4">
                        <h4 class="fw-bold mb-1"><?php echo MARKET_NAME; ?></h4>
                        <p class="text-muted small mb-2"><?php echo MARKET_LOCATION; ?></p>
                        <h5 class="fw-bold text-primary mb-0">PAYMENT RECEIPT</h5>
                    </div>

                    <!-- Receipt Info -->
                    <div class="d-flex justify-content-between mb-4">
                        <div>
                            <h6 class="fw-bold">Receipt #: <span class="text-primary"><?php echo htmlspecialchars($payment['receipt_number']); ?></span></h6>
                            <p class="small text-muted mb-0">Date: <?php echo formatDate($payment['payment_date']); ?></p>
                        </div>
                        <div class="text-end">
                            <p class="small mb-0"><strong>Payment Month:</strong> <?php echo date('F Y', strtotime($payment['payment_month'].'-01')); ?></p>
                            <p class="small mb-0"><strong>Status:</strong> <span class="badge bg-success">Paid</span></p>
                        </div>
                    </div>

                    <!-- Vendor Details -->
                    <div class="mb-4">
                        <h6 class="fw-bold border-bottom pb-2">Vendor Details</h6>
                        <div class="row small">
                            <div class="col-md-6 mb-1"><strong>Name:</strong> <?php echo htmlspecialchars($payment['vendor_name']); ?></div>
                            <div class="col-md-6 mb-1"><strong>Phone:</strong> <?php echo htmlspecialchars($payment['vendor_phone']); ?></div>
                            <div class="col-md-6 mb-1"><strong>Business:</strong> <?php echo htmlspecialchars($payment['business_name'] ?? '-'); ?></div>
                            <div class="col-md-6 mb-1"><strong>National ID:</strong> <?php echo htmlspecialchars($payment['national_id']); ?></div>
                            <?php if ($payment['stall_number']): ?>
                            <div class="col-12 mb-1"><strong>Stall:</strong> <?php echo htmlspecialchars($payment['stall_number'] . ' - ' . $payment['location']); ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Payment Details -->
                    <div class="mb-4">
                        <h6 class="fw-bold border-bottom pb-2">Payment Details</h6>
                        <table class="table table-bordered small">
                            <thead class="table-light">
                                <tr>
                                    <th>Description</th>
                                    <th class="text-end">Amount (RWF)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Stall Fee - <?php echo date('F Y', strtotime($payment['payment_month'].'-01')); ?></td>
                                    <td class="text-end fw-bold"><?php echo number_format($payment['amount'], 0, '.', ','); ?></td>
                                </tr>
                                <tr class="table-active">
                                    <td class="fw-bold">Total Paid</td>
                                    <td class="text-end fw-bold fs-5 text-primary"><?php echo number_format($payment['amount'], 0, '.', ','); ?> RWF</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Payment Method -->
                    <div class="mb-4">
                        <div class="row small">
                            <div class="col-md-4 mb-1"><strong>Payment Method:</strong> <?php echo htmlspecialchars($payment['payment_method']); ?></div>
                            <div class="col-md-4 mb-1"><strong>Transaction Ref:</strong> <?php echo htmlspecialchars($payment['transaction_ref'] ?? '-'); ?></div>
                            <div class="col-md-4 mb-1"><strong>Recorded By:</strong> <?php echo htmlspecialchars($payment['recorded_by_name'] ?? '-'); ?></div>
                        </div>
                    </div>

                    <!-- Notes -->
                    <?php if ($payment['notes']): ?>
                    <div class="mb-4">
                        <h6 class="fw-bold border-bottom pb-2">Notes</h6>
                        <p class="small"><?php echo nl2br(htmlspecialchars($payment['notes'])); ?></p>
                    </div>
                    <?php endif; ?>

                    <!-- Footer -->
                    <div class="text-center border-top pt-3 mt-3">
                        <p class="small text-muted mb-0">Thank you for your payment!</p>
                        <p class="small text-muted">This is a system-generated receipt from <?php echo APP_NAME; ?></p>
                    </div>
                </div>
            </div>

            <div class="text-center mt-3">
                <button class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i> Print Receipt</button>
                <a href="<?php echo BASE_URL; ?>/payments/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Back to Payments</a>
            </div>
        </div>
    </div>
</div>

<style media="print">
    body { background: white !important; }
    .sidebar, .top-navbar, .breadcrumb, .btn, .navbar, .sidebar-overlay { display: none !important; }
    #page-content-wrapper { margin-left: 0 !important; padding: 0 !important; }
    .card { box-shadow: none !important; border: 1px solid #ddd !important; }
    #receipt { margin: 0 !important; }
    @page { margin: 20mm; }
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>
