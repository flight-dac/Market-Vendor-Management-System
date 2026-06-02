<?php
/**
 * Payments Report
 * Market Vendor Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$pageTitle = 'Payments Report';

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';

$pdo = getDbConnection();

$month = isset($_GET['month']) ? $_GET['month'] : '';
$method = isset($_GET['method']) ? $_GET['method'] : '';

$conditions = []; $params = [];
if (!empty($month)) { $conditions[] = 'p.payment_month = :m'; $params[':m'] = $month; }
if (!empty($method)) { $conditions[] = 'p.payment_method = :met'; $params[':met'] = $method; }
$where = count($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

$stmt = $pdo->prepare("SELECT p.*, v.full_name as vendor_name, v.business_type, s.stall_number 
                        FROM payments p JOIN vendors v ON p.vendor_id = v.vendor_id 
                        LEFT JOIN allocations a ON p.allocation_id = a.allocation_id 
                        LEFT JOIN stalls s ON a.stall_id = s.stall_id 
                        $where ORDER BY p.payment_date DESC");
$stmt->execute($params);
$payments = $stmt->fetchAll();

$totalAmount = array_sum(array_column($payments, 'amount'));
$totalCount = count($payments);
$avgAmount = $totalCount > 0 ? $totalAmount / $totalCount : 0;

$months = $pdo->query("SELECT DISTINCT payment_month FROM payments ORDER BY payment_month DESC")->fetchAll();
$methods = $pdo->query("SELECT DISTINCT payment_method FROM payments")->fetchAll();
?>

<div class="container-fluid px-4 py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-0">Payments Report</h4>
        </div>
        <div class="d-flex gap-2">
            <a href="<?php echo BASE_URL; ?>/reports/export_excel.php?type=payments&month=<?php echo $month; ?>" class="btn btn-success btn-sm"><i class="bi bi-file-earmark-excel me-1"></i>Excel</a>
            <a href="<?php echo BASE_URL; ?>/reports/export_csv.php?type=payments&month=<?php echo $month; ?>" class="btn btn-info btn-sm"><i class="bi bi-filetype-csv me-1"></i>CSV</a>
            <a href="<?php echo BASE_URL; ?>/reports/export_pdf.php?type=payments&month=<?php echo $month; ?>" class="btn btn-danger btn-sm"><i class="bi bi-file-earmark-pdf me-1"></i>PDF</a>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-3">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Month</label>
                    <select class="form-select form-select-sm" name="month">
                        <option value="">All Months</option>
                        <?php foreach ($months as $m): ?>
                        <option value="<?php echo $m['payment_month']; ?>" <?php echo $month===$m['payment_month']?'selected':''; ?>><?php echo date('F Y', strtotime($m['payment_month'].'-01')); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Method</label>
                    <select class="form-select form-select-sm" name="method">
                        <option value="">All Methods</option>
                        <?php foreach ($methods as $mt): ?>
                        <option value="<?php echo $mt['payment_method']; ?>" <?php echo $method===$mt['payment_method']?'selected':''; ?>><?php echo htmlspecialchars($mt['payment_method']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1"></i>Generate</button>
                    <a href="<?php echo BASE_URL; ?>/reports/payments.php" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-2 mb-3">
        <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body py-2 text-center"><small class="text-muted">Total Payments</small><h5 class="fw-bold mb-0"><?php echo number_format($totalCount); ?></h5></div></div></div>
        <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body py-2 text-center"><small class="text-muted">Total Revenue</small><h5 class="fw-bold mb-0 text-success"><?php echo formatCurrency($totalAmount); ?></h5></div></div></div>
        <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body py-2 text-center"><small class="text-muted">Average Payment</small><h5 class="fw-bold mb-0 text-primary"><?php echo formatCurrency($avgAmount); ?></h5></div></div></div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-sm mb-0">
                    <thead class="table-light">
                        <tr><th class="small">#</th><th class="small">Receipt</th><th class="small">Vendor</th><th class="small">Business</th><th class="small">Stall</th><th class="small">Amount</th><th class="small">Month</th><th class="small">Method</th><th class="small">Date</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payments as $i => $p): ?>
                        <tr>
                            <td class="small text-muted"><?php echo $i+1; ?></td>
                            <td class="small font-monospace"><?php echo htmlspecialchars($p['receipt_number']); ?></td>
                            <td class="small fw-semibold"><?php echo htmlspecialchars($p['vendor_name']); ?></td>
                            <td class="small"><?php echo htmlspecialchars($p['business_type']); ?></td>
                            <td class="small"><?php echo htmlspecialchars($p['stall_number'] ?? '-'); ?></td>
                            <td class="fw-bold small"><?php echo formatCurrency($p['amount']); ?></td>
                            <td class="small"><?php echo date('M Y', strtotime($p['payment_month'].'-01')); ?></td>
                            <td><span class="badge bg-info"><?php echo htmlspecialchars($p['payment_method']); ?></span></td>
                            <td class="small text-muted"><?php echo formatDate($p['payment_date']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
