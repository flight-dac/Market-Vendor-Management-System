<?php
/**
 * Allocations Report
 * Market Vendor Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$pageTitle = 'Allocations Report';

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';

$pdo = getDbConnection();

$status = isset($_GET['status']) ? $_GET['status'] : '';

$conditions = []; $params = [];
if (!empty($status)) { $conditions[] = 'a.status = :st'; $params[':st'] = $status; }
$where = count($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

$stmt = $pdo->prepare("SELECT a.*, v.full_name as vendor_name, v.phone as vendor_phone, v.business_type,
                        s.stall_number, s.location, s.monthly_fee, u.full_name as assigned_by_name
                        FROM allocations a 
                        JOIN vendors v ON a.vendor_id = v.vendor_id 
                        JOIN stalls s ON a.stall_id = s.stall_id 
                        LEFT JOIN users u ON a.assigned_by = u.user_id 
                        $where ORDER BY a.created_at DESC");
$stmt->execute($params);
$allocations = $stmt->fetchAll();
?>

<div class="container-fluid px-4 py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div><h4 class="fw-bold mb-0">Allocations Report</h4></div>
        <div class="d-flex gap-2">
            <a href="<?php echo BASE_URL; ?>/reports/export_excel.php?type=allocations" class="btn btn-success btn-sm"><i class="bi bi-file-earmark-excel me-1"></i>Excel</a>
            <a href="<?php echo BASE_URL; ?>/reports/export_csv.php?type=allocations" class="btn btn-info btn-sm"><i class="bi bi-filetype-csv me-1"></i>CSV</a>
            <a href="<?php echo BASE_URL; ?>/reports/export_pdf.php?type=allocations" class="btn btn-danger btn-sm"><i class="bi bi-file-earmark-pdf me-1"></i>PDF</a>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-3">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Status</label>
                    <select class="form-select form-select-sm" name="status">
                        <option value="">All Statuses</option>
                        <option value="Active" <?php echo $status==='Active'?'selected':''; ?>>Active</option>
                        <option value="Transferred" <?php echo $status==='Transferred'?'selected':''; ?>>Transferred</option>
                        <option value="Cancelled" <?php echo $status==='Cancelled'?'selected':''; ?>>Cancelled</option>
                        <option value="Expired" <?php echo $status==='Expired'?'selected':''; ?>>Expired</option>
                    </select>
                </div>
                <div class="col-md-8">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1"></i>Generate</button>
                    <a href="<?php echo BASE_URL; ?>/reports/allocations.php" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-sm mb-0">
                    <thead class="table-light">
                        <tr><th class="small">#</th><th class="small">Vendor</th><th class="small">Phone</th><th class="small">Business</th><th class="small">Stall</th><th class="small">Location</th><th class="small">Fee</th><th class="small">Start</th><th class="small">End</th><th class="small">Status</th><th class="small">Assigned By</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($allocations as $i => $a): ?>
                        <tr>
                            <td class="small text-muted"><?php echo $i+1; ?></td>
                            <td class="fw-semibold small"><?php echo htmlspecialchars($a['vendor_name']); ?></td>
                            <td class="small"><?php echo htmlspecialchars($a['vendor_phone']); ?></td>
                            <td class="small"><?php echo htmlspecialchars($a['business_type']); ?></td>
                            <td class="fw-bold small"><?php echo htmlspecialchars($a['stall_number']); ?></td>
                            <td class="small"><?php echo htmlspecialchars($a['location']); ?></td>
                            <td class="fw-semibold small"><?php echo formatCurrency($a['monthly_fee']); ?></td>
                            <td class="small"><?php echo formatDate($a['start_date']); ?></td>
                            <td class="small"><?php echo formatDate($a['end_date']) ?: '-'; ?></td>
                            <td><?php echo getStatusBadge($a['status']); ?></td>
                            <td class="small text-muted"><?php echo htmlspecialchars($a['assigned_by_name'] ?? '-'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
