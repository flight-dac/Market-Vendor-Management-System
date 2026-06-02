<?php
/**
 * Record Payment Page
 * Market Vendor Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$pageTitle = 'Record Payment';

$pdo = getDbConnection();
$preselectedVendor = isset($_GET['vendor_id']) ? (int)$_GET['vendor_id'] : 0;
$preselectedAllocation = isset($_GET['allocation_id']) ? (int)$_GET['allocation_id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrfToken();
    $errors = [];
    $vendor_id = (int)($_POST['vendor_id'] ?? 0);
    $allocation_id = !empty($_POST['allocation_id']) ? (int)$_POST['allocation_id'] : null;
    $amount = (float)($_POST['amount'] ?? 0);
    $payment_date = sanitize($_POST['payment_date'] ?? date('Y-m-d'));
    $payment_month = sanitize($_POST['payment_month'] ?? date('Y-m'));
    $payment_method = sanitize($_POST['payment_method'] ?? 'Cash');
    $transaction_ref = sanitize($_POST['transaction_ref'] ?? '');
    $notes = sanitize($_POST['notes'] ?? '');

    if (!$vendor_id) $errors[] = 'Please select a vendor.';
    if ($amount <= 0) $errors[] = 'Amount must be greater than 0.';
    if (empty($payment_month)) $errors[] = 'Payment month is required.';

    if (empty($errors)) {
        try {
            $receipt = generateReceiptNumber();
            $stmt = $pdo->prepare("INSERT INTO payments (vendor_id, allocation_id, amount, payment_date, payment_month, payment_method, transaction_ref, receipt_number, notes, recorded_by) 
                                    VALUES (:vid, :aid, :amt, :pdate, :pmonth, :pmethod, :ref, :receipt, :notes, :by)");
            $stmt->execute([
                ':vid' => $vendor_id, ':aid' => $allocation_id, ':amt' => $amount,
                ':pdate' => $payment_date, ':pmonth' => $payment_month,
                ':pmethod' => $payment_method, ':ref' => $transaction_ref ?: null,
                ':receipt' => $receipt, ':notes' => $notes ?: null,
                ':by' => $_SESSION['user_id'],
            ]);
            $paymentId = $pdo->lastInsertId();

            // Get vendor name
            $stmt = $pdo->prepare("SELECT full_name FROM vendors WHERE vendor_id = :id");
            $stmt->execute([':id' => $vendor_id]);
            $vname = $stmt->fetch()['full_name'];

            logActivity('Create', 'Payments', $paymentId, "Recorded payment of $amount RWF from $vname");
            setFlashMessage("Payment recorded successfully! Receipt: $receipt", 'success');
            redirect('/payments/receipt.php?id=' . $paymentId);
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

// Get active vendors with allocations
$vendors = $pdo->query("SELECT DISTINCT v.vendor_id, v.full_name, v.business_type 
                        FROM vendors v 
                        JOIN allocations a ON v.vendor_id = a.vendor_id AND a.status = 'Active' 
                        WHERE v.status = 'Active' 
                        ORDER BY v.full_name")->fetchAll();

// If vendor preselected, get their active allocation
$selectedAllocations = [];
if ($preselectedVendor) {
    $stmt = $pdo->prepare("SELECT a.allocation_id, s.stall_number, s.monthly_fee 
                            FROM allocations a JOIN stalls s ON a.stall_id = s.stall_id 
                            WHERE a.vendor_id = :vid AND a.status = 'Active'");
    $stmt->execute([':vid' => $preselectedVendor]);
    $selectedAllocations = $stmt->fetchAll();
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="container-fluid px-4 py-3">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>/dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>/payments/index.php">Payments</a></li>
            <li class="breadcrumb-item active">Record Payment</li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 py-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-cash-plus me-2 text-primary"></i>Record Payment</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($errors)): foreach ($errors as $err): echo showAlert($err, 'danger'); endforeach; endif; ?>

                    <form method="POST" id="paymentForm">
                        <?php echo csrfField(); ?>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Vendor <span class="text-danger">*</span></label>
                                <select class="form-select" name="vendor_id" id="vendorSelect" required>
                                    <option value="">-- Select Vendor --</option>
                                    <?php foreach ($vendors as $v): ?>
                                    <option value="<?php echo $v['vendor_id']; ?>" <?php echo ((int)($_POST['vendor_id'] ?? $preselectedVendor) === $v['vendor_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($v['full_name'] . ' (' . $v['business_type'] . ')'); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Allocation</label>
                                <select class="form-select" name="allocation_id" id="allocationSelect">
                                    <option value="">-- Optional --</option>
                                    <?php foreach ($selectedAllocations as $sa): ?>
                                    <option value="<?php echo $sa['allocation_id']; ?>" <?php echo ($preselectedAllocation === $sa['allocation_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($sa['stall_number'] . ' - ' . formatCurrency($sa['monthly_fee'])); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Amount (RWF) <span class="text-danger">*</span></label>
                                <input type="number" step="100" min="100" class="form-control" name="amount" value="<?php echo htmlspecialchars($_POST['amount'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Payment Month <span class="text-danger">*</span></label>
                                <input type="month" class="form-control" name="payment_month" value="<?php echo htmlspecialchars($_POST['payment_month'] ?? date('Y-m')); ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Payment Date</label>
                                <input type="date" class="form-control" name="payment_date" value="<?php echo htmlspecialchars($_POST['payment_date'] ?? date('Y-m-d')); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Payment Method</label>
                                <select class="form-select" name="payment_method">
                                    <option value="Cash" <?php echo (($_POST['payment_method'] ?? 'Cash') === 'Cash') ? 'selected' : ''; ?>>Cash</option>
                                    <option value="Mobile Money" <?php echo (($_POST['payment_method'] ?? '') === 'Mobile Money') ? 'selected' : ''; ?>>Mobile Money</option>
                                    <option value="Bank Transfer" <?php echo (($_POST['payment_method'] ?? '') === 'Bank Transfer') ? 'selected' : ''; ?>>Bank Transfer</option>
                                    <option value="Cheque" <?php echo (($_POST['payment_method'] ?? '') === 'Cheque') ? 'selected' : ''; ?>>Cheque</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Transaction Reference</label>
                                <input type="text" class="form-control" name="transaction_ref" value="<?php echo htmlspecialchars($_POST['transaction_ref'] ?? ''); ?>" placeholder="MM ref, bank ref...">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Notes</label>
                                <textarea class="form-control" name="notes" rows="2"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        <div class="mt-4 d-flex gap-2">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Record Payment</button>
                            <a href="<?php echo BASE_URL; ?>/payments/index.php" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('vendorSelect')?.addEventListener('change', function() {
    const vendorId = this.value;
    const allocSelect = document.getElementById('allocationSelect');
    allocSelect.innerHTML = '<option value="">-- Optional --</option>';
    if (vendorId) {
        fetch('<?php echo BASE_URL; ?>/payments/get_allocations.php?vendor_id=' + vendorId)
            .then(r => r.json())
            .then(data => {
                data.forEach(a => {
                    const opt = document.createElement('option');
                    opt.value = a.allocation_id;
                    opt.textContent = a.stall_number + ' - ' + a.monthly_fee;
                    allocSelect.appendChild(opt);
                });
            });
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
