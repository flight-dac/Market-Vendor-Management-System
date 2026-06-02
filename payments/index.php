<?php
/**
 * Payments Listing Page
 * Market Vendor Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$pageTitle = 'Payments';

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';

$pdo = getDbConnection();

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = ITEMS_PER_PAGE;
$offset = ($page - 1) * $perPage;

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$monthFilter = isset($_GET['month']) ? $_GET['month'] : '';

$conditions = [];
$params = [];
if (!empty($search)) {
    $conditions[] = "(v.full_name LIKE :search OR p.receipt_number LIKE :search2)";
    $params[':search'] = "%$search%";
    $params[':search2'] = "%$search%";
}
if (!empty($monthFilter)) {
    $conditions[] = "p.payment_month = :month";
    $params[':month'] = $monthFilter;
}
$where = count($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) as count FROM payments p JOIN vendors v ON p.vendor_id = v.vendor_id $where");
$countStmt->execute($params);
$total = (int)$countStmt->fetch()['count'];
$totalPages = max(1, ceil($total / $perPage));

$stmt = $pdo->prepare("SELECT p.*, v.full_name as vendor_name, v.phone as vendor_phone, u.full_name as recorded_by_name 
                        FROM payments p 
                        JOIN vendors v ON p.vendor_id = v.vendor_id 
                        LEFT JOIN users u ON p.recorded_by = u.user_id 
                        $where ORDER BY p.payment_date DESC LIMIT :limit OFFSET :offset");
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
foreach ($params as $k => $v) $stmt->bindValue($k, $v);
$stmt->execute();
$payments = $stmt->fetchAll();

// Get months for filter
$months = $pdo->query("SELECT DISTINCT payment_month FROM payments ORDER BY payment_month DESC")->fetchAll();
?>

<div class="container-fluid px-4 py-3">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-0">Payments</h4>
            <p class="text-muted small mb-0">Track and manage vendor payments</p>
        </div>
        <a href="<?php echo BASE_URL; ?>/payments/create.php" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i>Record Payment
        </a>
    </div>

    <?php echo displayFlashMessage(); ?>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-3">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Search</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" class="form-control" name="search" placeholder="Search vendor or receipt..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Month</label>
                    <select class="form-select form-select-sm" name="month">
                        <option value="">All Months</option>
                        <?php foreach ($months as $m): ?>
                        <option value="<?php echo $m['payment_month']; ?>" <?php echo $monthFilter === $m['payment_month'] ? 'selected' : ''; ?>>
                            <?php echo date('F Y', strtotime($m['payment_month'].'-01')); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-5">
                    <button type="submit" class="btn btn-primary btn-sm me-1"><i class="bi bi-funnel me-1"></i>Filter</button>
                    <a href="<?php echo BASE_URL; ?>/payments/index.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-circle me-1"></i>Clear</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="small">Receipt #</th>
                            <th class="small">Vendor</th>
                            <th class="small">Amount</th>
                            <th class="small">Month</th>
                            <th class="small">Method</th>
                            <th class="small">Reference</th>
                            <th class="small">Date</th>
                            <th class="small">Recorded By</th>
                            <th class="small text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($payments)): ?>
                        <tr><td colspan="9" class="text-center text-muted py-4">No payments found</td></tr>
                        <?php else: ?>
                        <?php foreach ($payments as $p): ?>
                        <tr>
                            <td class="small font-monospace fw-semibold"><?php echo htmlspecialchars($p['receipt_number']); ?></td>
                            <td><a href="<?php echo BASE_URL; ?>/vendors/view.php?id=<?php echo $p['vendor_id']; ?>" class="text-decoration-none small fw-semibold"><?php echo htmlspecialchars($p['vendor_name']); ?></a></td>
                            <td class="fw-bold small"><?php echo formatCurrency($p['amount']); ?></td>
                            <td class="small"><?php echo date('M Y', strtotime($p['payment_month'].'-01')); ?></td>
                            <td><span class="badge bg-info"><?php echo htmlspecialchars($p['payment_method']); ?></span></td>
                            <td class="small text-muted"><?php echo htmlspecialchars($p['transaction_ref'] ?? '-'); ?></td>
                            <td class="small text-muted"><?php echo formatDate($p['payment_date']); ?></td>
                            <td class="small text-muted"><?php echo htmlspecialchars($p['recorded_by_name'] ?? '-'); ?></td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?php echo BASE_URL; ?>/payments/receipt.php?id=<?php echo $p['payment_id']; ?>" class="btn btn-outline-info" title="View Receipt"><i class="bi bi-receipt"></i></a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php if ($totalPages > 1): ?>
        <div class="card-footer bg-white border-0 py-3">
            <div class="d-flex justify-content-between align-items-center">
                <small class="text-muted">Showing <?php echo min($total, $offset+1); ?>-<?php echo min($total, $offset+$perPage); ?> of <?php echo $total; ?></small>
                <?php echo paginate($page, $totalPages, BASE_URL . '/payments/index.php?' . http_build_query(array_filter(['search'=>$search,'month'=>$monthFilter]))); ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
