<?php
/**
 * Stalls Report
 * Market Vendor Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$pageTitle = 'Stalls Report';

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';

$pdo = getDbConnection();

$location = isset($_GET['location']) ? $_GET['location'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : '';

$conditions = []; $params = [];
if (!empty($location)) { $conditions[] = 's.location = :loc'; $params[':loc'] = $location; }
if (!empty($status)) { $conditions[] = 's.status = :st'; $params[':st'] = $status; }
$where = count($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

$stmt = $pdo->prepare("SELECT s.*, 
    (SELECT v.full_name FROM allocations a JOIN vendors v ON a.vendor_id = v.vendor_id WHERE a.stall_id = s.stall_id AND a.status = 'Active' LIMIT 1) as current_vendor,
    (SELECT v.phone FROM allocations a JOIN vendors v ON a.vendor_id = v.vendor_id WHERE a.stall_id = s.stall_id AND a.status = 'Active' LIMIT 1) as vendor_phone
    FROM stalls s $where ORDER BY s.stall_number ASC");
$stmt->execute($params);
$stalls = $stmt->fetchAll();

$totalFee = array_sum(array_column($stalls, 'monthly_fee'));
$locations = $pdo->query("SELECT DISTINCT location FROM stalls ORDER BY location")->fetchAll();
?>

<div class="container-fluid px-4 py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div><h4 class="fw-bold mb-0">Stalls Report</h4></div>
        <div class="d-flex gap-2">
            <a href="<?php echo BASE_URL; ?>/reports/export_excel.php?type=stalls" class="btn btn-success btn-sm"><i class="bi bi-file-earmark-excel me-1"></i>Excel</a>
            <a href="<?php echo BASE_URL; ?>/reports/export_csv.php?type=stalls" class="btn btn-info btn-sm"><i class="bi bi-filetype-csv me-1"></i>CSV</a>
            <a href="<?php echo BASE_URL; ?>/reports/export_pdf.php?type=stalls" class="btn btn-danger btn-sm"><i class="bi bi-file-earmark-pdf me-1"></i>PDF</a>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-3">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Location</label>
                    <select class="form-select form-select-sm" name="location">
                        <option value="">All Locations</option>
                        <?php foreach ($locations as $l): ?>
                        <option value="<?php echo $l['location']; ?>" <?php echo $location===$l['location']?'selected':''; ?>><?php echo htmlspecialchars($l['location']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Status</label>
                    <select class="form-select form-select-sm" name="status">
                        <option value="">All Statuses</option>
                        <option value="Available" <?php echo $status==='Available'?'selected':''; ?>>Available</option>
                        <option value="Occupied" <?php echo $status==='Occupied'?'selected':''; ?>>Occupied</option>
                        <option value="Under Maintenance" <?php echo $status==='Under Maintenance'?'selected':''; ?>>Under Maintenance</option>
                        <option value="Reserved" <?php echo $status==='Reserved'?'selected':''; ?>>Reserved</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1"></i>Generate</button>
                    <a href="<?php echo BASE_URL; ?>/reports/stalls.php" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-2 mb-3">
        <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body py-2 text-center"><small class="text-muted">Total Stalls</small><h5 class="fw-bold mb-0"><?php echo count($stalls); ?></h5></div></div></div>
        <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body py-2 text-center"><small class="text-muted">Total Monthly Revenue</small><h5 class="fw-bold mb-0 text-success"><?php echo formatCurrency($totalFee); ?></h5></div></div></div>
        <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body py-2 text-center"><small class="text-muted">Avg Monthly Fee</small><h5 class="fw-bold mb-0 text-primary"><?php echo count($stalls) > 0 ? formatCurrency($totalFee / count($stalls)) : '0 RWF'; ?></h5></div></div></div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-sm mb-0">
                    <thead class="table-light">
                        <tr><th class="small">#</th><th class="small">Stall #</th><th class="small">Location</th><th class="small">Section</th><th class="small">Size (sqm)</th><th class="small">Fee</th><th class="small">Status</th><th class="small">Current Vendor</th><th class="small">Vendor Phone</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stalls as $i => $s): ?>
                        <tr>
                            <td class="small text-muted"><?php echo $i+1; ?></td>
                            <td class="fw-bold small"><?php echo htmlspecialchars($s['stall_number']); ?></td>
                            <td class="small"><?php echo htmlspecialchars($s['location']); ?></td>
                            <td class="small"><?php echo htmlspecialchars($s['section'] ?? '-'); ?></td>
                            <td class="small"><?php echo number_format($s['size_sqm'], 1); ?></td>
                            <td class="fw-semibold small"><?php echo formatCurrency($s['monthly_fee']); ?></td>
                            <td><?php echo getStatusBadge($s['status']); ?></td>
                            <td class="small"><?php echo htmlspecialchars($s['current_vendor'] ?? '-'); ?></td>
                            <td class="small"><?php echo htmlspecialchars($s['vendor_phone'] ?? '-'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
