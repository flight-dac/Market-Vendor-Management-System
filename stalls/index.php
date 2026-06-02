<?php
/**
 * Stalls Listing Page
 * Market Vendor Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$pageTitle = 'Stalls';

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
    $conditions[] = "(s.stall_number LIKE :search OR s.location LIKE :search2 OR s.section LIKE :search3)";
    $params[':search'] = "%$search%";
    $params[':search2'] = "%$search%";
    $params[':search3'] = "%$search%";
}
if (!empty($statusFilter)) {
    $conditions[] = "s.status = :status";
    $params[':status'] = $statusFilter;
}

$where = count($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) as count FROM stalls s $where");
$countStmt->execute($params);
$totalStalls = (int)$countStmt->fetch()['count'];
$totalPages = max(1, ceil($totalStalls / $perPage));

$stmt = $pdo->prepare("SELECT s.*, 
    (SELECT v.full_name FROM allocations a JOIN vendors v ON a.vendor_id = v.vendor_id WHERE a.stall_id = s.stall_id AND a.status = 'Active' LIMIT 1) as current_vendor
    FROM stalls s $where ORDER BY s.stall_number ASC LIMIT :limit OFFSET :offset");
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
foreach ($params as $key => $val) $stmt->bindValue($key, $val);
$stmt->execute();
$stalls = $stmt->fetchAll();
?>

<div class="container-fluid px-4 py-3">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-0">Stalls</h4>
            <p class="text-muted small mb-0">Manage market stalls and locations</p>
        </div>
        <a href="<?php echo BASE_URL; ?>/stalls/create.php" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i>Add New Stall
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
                        <input type="text" class="form-control" name="search" placeholder="Search by number, location..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Status</label>
                    <select class="form-select form-select-sm" name="status">
                        <option value="">All Statuses</option>
                        <option value="Available" <?php echo $statusFilter === 'Available' ? 'selected' : ''; ?>>Available</option>
                        <option value="Occupied" <?php echo $statusFilter === 'Occupied' ? 'selected' : ''; ?>>Occupied</option>
                        <option value="Under Maintenance" <?php echo $statusFilter === 'Under Maintenance' ? 'selected' : ''; ?>>Under Maintenance</option>
                        <option value="Reserved" <?php echo $statusFilter === 'Reserved' ? 'selected' : ''; ?>>Reserved</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary btn-sm me-1"><i class="bi bi-funnel me-1"></i>Filter</button>
                    <a href="<?php echo BASE_URL; ?>/stalls/index.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-circle me-1"></i>Clear</a>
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
                            <th class="small">Stall #</th>
                            <th class="small">Location</th>
                            <th class="small">Section</th>
                            <th class="small">Size (sqm)</th>
                            <th class="small">Monthly Fee</th>
                            <th class="small">Current Vendor</th>
                            <th class="small">Status</th>
                            <th class="small text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($stalls)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">No stalls found</td></tr>
                        <?php else: ?>
                        <?php foreach ($stalls as $s): ?>
                        <tr>
                            <td class="fw-bold small"><?php echo htmlspecialchars($s['stall_number']); ?></td>
                            <td class="small"><?php echo htmlspecialchars($s['location']); ?></td>
                            <td class="small"><?php echo htmlspecialchars($s['section'] ?? '-'); ?></td>
                            <td class="small"><?php echo number_format($s['size_sqm'], 1); ?></td>
                            <td class="fw-semibold small"><?php echo formatCurrency($s['monthly_fee']); ?></td>
                            <td class="small"><?php echo $s['current_vendor'] ? htmlspecialchars($s['current_vendor']) : '<span class="text-muted">-</span>'; ?></td>
                            <td><?php echo getStatusBadge($s['status']); ?></td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?php echo BASE_URL; ?>/stalls/view.php?id=<?php echo $s['stall_id']; ?>" class="btn btn-outline-info"><i class="bi bi-eye"></i></a>
                                    <a href="<?php echo BASE_URL; ?>/stalls/edit.php?id=<?php echo $s['stall_id']; ?>" class="btn btn-outline-warning"><i class="bi bi-pencil"></i></a>
                                    <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteModal" data-id="<?php echo $s['stall_id']; ?>" data-name="<?php echo htmlspecialchars($s['stall_number']); ?>"><i class="bi bi-trash"></i></button>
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
                <small class="text-muted">Showing <?php echo min($totalStalls, $offset+1); ?>-<?php echo min($totalStalls, $offset+$perPage); ?> of <?php echo $totalStalls; ?></small>
                <?php echo paginate($page, $totalPages, BASE_URL . '/stalls/index.php?' . http_build_query(array_filter(['search' => $search, 'status' => $statusFilter]))); ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Delete Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h6 class="modal-title fw-bold"><i class="bi bi-exclamation-triangle text-danger me-2"></i>Confirm Delete</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0 small">Are you sure you want to delete stall <strong id="deleteItemName"></strong>?</p>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="#" id="deleteConfirmBtn" class="btn btn-sm btn-danger">Delete</a>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('deleteModal')?.addEventListener('show.bs.modal', function(e) {
    const b = e.relatedTarget;
    document.getElementById('deleteItemName').textContent = b.getAttribute('data-name');
    document.getElementById('deleteConfirmBtn').href = '<?php echo BASE_URL; ?>/stalls/delete.php?id=' + b.getAttribute('data-id');
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
