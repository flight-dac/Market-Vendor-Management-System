<?php
/**
 * Vendors Report
 * Market Vendor Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$pageTitle = 'Vendors Report';

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';

$pdo = getDbConnection();

// Filters
$status = isset($_GET['status']) ? $_GET['status'] : '';
$businessType = isset($_GET['business_type']) ? $_GET['business_type'] : '';

$conditions = []; $params = [];
if (!empty($status)) { $conditions[] = 'v.status = :s'; $params[':s'] = $status; }
if (!empty($businessType)) { $conditions[] = 'v.business_type = :bt'; $params[':bt'] = $businessType; }
$where = count($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

$stmt = $pdo->prepare("SELECT v.*, 
    (SELECT COUNT(*) FROM allocations a WHERE a.vendor_id = v.vendor_id) as total_allocations,
    (SELECT COUNT(*) FROM payments p WHERE p.vendor_id = v.vendor_id) as total_payments,
    (SELECT COALESCE(SUM(p.amount), 0) FROM payments p WHERE p.vendor_id = v.vendor_id) as total_paid
    FROM vendors v $where ORDER BY v.full_name ASC");
$stmt->execute($params);
$vendors = $stmt->fetchAll();

$totalPaidSum = array_sum(array_column($vendors, 'total_paid'));

$businessTypes = $pdo->query("SELECT DISTINCT business_type FROM vendors ORDER BY business_type")->fetchAll();
?>

<div class="container-fluid px-4 py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-0">Vendors Report</h4>
            <p class="text-muted small mb-0">Comprehensive vendor data with payment summaries</p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?php echo BASE_URL; ?>/reports/export_excel.php?type=vendors&status=<?php echo $status; ?>&business_type=<?php echo $businessType; ?>" class="btn btn-success btn-sm"><i class="bi bi-file-earmark-excel me-1"></i>Excel</a>
            <a href="<?php echo BASE_URL; ?>/reports/export_csv.php?type=vendors&status=<?php echo $status; ?>&business_type=<?php echo $businessType; ?>" class="btn btn-info btn-sm"><i class="bi bi-filetype-csv me-1"></i>CSV</a>
            <a href="<?php echo BASE_URL; ?>/reports/export_pdf.php?type=vendors&status=<?php echo $status; ?>&business_type=<?php echo $businessType; ?>" class="btn btn-danger btn-sm"><i class="bi bi-file-earmark-pdf me-1"></i>PDF</a>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-3">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Status</label>
                    <select class="form-select form-select-sm" name="status">
                        <option value="">All</option>
                        <option value="Active" <?php echo $status==='Active'?'selected':''; ?>>Active</option>
                        <option value="Inactive" <?php echo $status==='Inactive'?'selected':''; ?>>Inactive</option>
                        <option value="Suspended" <?php echo $status==='Suspended'?'selected':''; ?>>Suspended</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Business Type</label>
                    <select class="form-select form-select-sm" name="business_type">
                        <option value="">All</option>
                        <?php foreach ($businessTypes as $bt): ?>
                        <option value="<?php echo $bt['business_type']; ?>" <?php echo $businessType===$bt['business_type']?'selected':''; ?>><?php echo htmlspecialchars($bt['business_type']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1"></i>Generate Report</button>
                    <a href="<?php echo BASE_URL; ?>/reports/vendors.php" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-2 mb-3">
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body py-2 text-center"><small class="text-muted">Total Vendors</small><h5 class="fw-bold mb-0"><?php echo count($vendors); ?></h5></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body py-2 text-center"><small class="text-muted">Total Paid</small><h5 class="fw-bold mb-0 text-success"><?php echo formatCurrency($totalPaidSum); ?></h5></div></div></div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-sm mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="small">#</th>
                            <th class="small">Name</th>
                            <th class="small">Phone</th>
                            <th class="small">Business</th>
                            <th class="small">National ID</th>
                            <th class="small">Status</th>
                            <th class="small">Allocations</th>
                            <th class="small">Payments</th>
                            <th class="small text-end">Total Paid</th>
                            <th class="small">Registered</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($vendors as $i => $v): ?>
                        <tr>
                            <td class="small text-muted"><?php echo $i+1; ?></td>
                            <td class="fw-semibold small"><?php echo htmlspecialchars($v['full_name']); ?></td>
                            <td class="small"><?php echo htmlspecialchars($v['phone']); ?></td>
                            <td class="small"><?php echo htmlspecialchars($v['business_type']); ?></td>
                            <td class="small font-monospace"><?php echo htmlspecialchars($v['national_id']); ?></td>
                            <td><?php echo getStatusBadge($v['status']); ?></td>
                            <td class="small text-center"><?php echo $v['total_allocations']; ?></td>
                            <td class="small text-center"><?php echo $v['total_payments']; ?></td>
                            <td class="small text-end fw-semibold"><?php echo formatCurrency($v['total_paid']); ?></td>
                            <td class="small text-muted"><?php echo formatDate($v['registration_date']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
