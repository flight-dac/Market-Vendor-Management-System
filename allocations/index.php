<?php
/**
 * Allocations Listing Page
 * Market Vendor Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$pageTitle = 'Allocations';

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';

$pdo = getDbConnection();

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = ITEMS_PER_PAGE;
$offset = ($page - 1) * $perPage;

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$statusFilter = isset($_GET['status']) ? $_GET['status'] : '';

$conditions = [];
$params = [];
if (!empty($search)) {
    $conditions[] = "(v.full_name LIKE :search OR s.stall_number LIKE :search2)";
    $params[':search'] = "%$search%";
    $params[':search2'] = "%$search%";
}
if (!empty($statusFilter)) {
    $conditions[] = "a.status = :status";
    $params[':status'] = $statusFilter;
}
$where = count($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) as count FROM allocations a JOIN vendors v ON a.vendor_id = v.vendor_id JOIN stalls s ON a.stall_id = s.stall_id $where");
$countStmt->execute($params);
$total = (int)$countStmt->fetch()['count'];
$totalPages = max(1, ceil($total / $perPage));

$stmt = $pdo->prepare("SELECT a.*, v.full_name as vendor_name, v.phone as vendor_phone, s.stall_number, s.location, s.monthly_fee 
                        FROM allocations a JOIN vendors v ON a.vendor_id = v.vendor_id JOIN stalls s ON a.stall_id = s.stall_id 
                        $where ORDER BY a.created_at DESC LIMIT :limit OFFSET :offset");
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
foreach ($params as $k => $v) $stmt->bindValue($k, $v);
$stmt->execute();
$allocations = $stmt->fetchAll();
?>

<div class="container-fluid px-4 py-3">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-0">Stall Allocations</h4>
            <p class="text-muted small mb-0">Manage vendor-stall assignments</p>
        </div>
        <a href="<?php echo BASE_URL; ?>/allocations/create.php" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i>New Allocation
        </a>
    </div>

    <?php echo displayFlashMessage(); ?>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-3">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label class="form-label small fw-semibold">Search</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" class="form-control" name="search" placeholder="Search vendor or stall..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Status</label>
                    <select class="form-select form-select-sm" name="status">
                        <option value="">All Statuses</option>
                        <option value="Active" <?php echo $statusFilter==='Active'?'selected':''; ?>>Active</option>
                        <option value="Transferred" <?php echo $statusFilter==='Transferred'?'selected':''; ?>>Transferred</option>
                        <option value="Cancelled" <?php echo $statusFilter==='Cancelled'?'selected':''; ?>>Cancelled</option>
                        <option value="Expired" <?php echo $statusFilter==='Expired'?'selected':''; ?>>Expired</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary btn-sm me-1"><i class="bi bi-funnel me-1"></i>Filter</button>
                    <a href="<?php echo BASE_URL; ?>/allocations/index.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-circle me-1"></i>Clear</a>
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
                            <th class="small">Vendor</th>
                            <th class="small">Stall</th>
                            <th class="small">Location</th>
                            <th class="small">Fee</th>
                            <th class="small">Start</th>
                            <th class="small">End</th>
                            <th class="small">Status</th>
                            <th class="small text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($allocations)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">No allocations found</td></tr>
                        <?php else: ?>
                        <?php foreach ($allocations as $a): ?>
                        <tr>
                            <td>
                                <a href="<?php echo BASE_URL; ?>/vendors/view.php?id=<?php echo $a['vendor_id']; ?>" class="text-decoration-none fw-semibold small"><?php echo htmlspecialchars($a['vendor_name']); ?></a>
                                <small class="d-block text-muted"><?php echo htmlspecialchars($a['vendor_phone']); ?></small>
                            </td>
                            <td class="fw-bold small"><?php echo htmlspecialchars($a['stall_number']); ?></td>
                            <td class="small"><?php echo htmlspecialchars($a['location']); ?></td>
                            <td class="fw-semibold small"><?php echo formatCurrency($a['monthly_fee']); ?></td>
                            <td class="small text-muted"><?php echo formatDate($a['start_date']); ?></td>
                            <td class="small text-muted"><?php echo formatDate($a['end_date']) ?: '-'; ?></td>
                            <td><?php echo getStatusBadge($a['status']); ?></td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?php echo BASE_URL; ?>/allocations/view.php?id=<?php echo $a['allocation_id']; ?>" class="btn btn-outline-info"><i class="bi bi-eye"></i></a>
                                    <?php if ($a['status'] === 'Active'): ?>
                                    <a href="<?php echo BASE_URL; ?>/allocations/transfer.php?id=<?php echo $a['allocation_id']; ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-left-right"></i></a>
                                    <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelModal" data-id="<?php echo $a['allocation_id']; ?>" data-name="<?php echo htmlspecialchars($a['vendor_name'] . ' - ' . $a['stall_number']); ?>"><i class="bi bi-x-circle"></i></button>
                                    <?php endif; ?>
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
                <?php echo paginate($page, $totalPages, BASE_URL . '/allocations/index.php?' . http_build_query(array_filter(['search'=>$search,'status'=>$statusFilter]))); ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Cancel Modal -->
<div class="modal fade" id="cancelModal" tabindex="-1">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h6 class="modal-title fw-bold"><i class="bi bi-exclamation-triangle text-danger me-2"></i>Cancel Allocation</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="<?php echo BASE_URL; ?>/allocations/cancel.php">
                <?php echo csrfField(); ?>
                <div class="modal-body">
                    <p class="small">Are you sure you want to cancel allocation for <strong id="cancelItemName"></strong>?</p>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Reason <span class="text-danger">*</span></label>
                        <textarea class="form-control form-control-sm" name="reason" rows="2" required></textarea>
                    </div>
                    <input type="hidden" name="allocation_id" id="cancelAllocationId">
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-sm btn-danger">Cancel Allocation</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('cancelModal')?.addEventListener('show.bs.modal', function(e) {
    const b = e.relatedTarget;
    document.getElementById('cancelItemName').textContent = b.getAttribute('data-name');
    document.getElementById('cancelAllocationId').value = b.getAttribute('data-id');
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
