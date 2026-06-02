<?php
/**
 * Vendors Listing Page
 * Market Vendor Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$pageTitle = 'Vendors';

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';

$pdo = getDbConnection();

// Pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = ITEMS_PER_PAGE;
$offset = ($page - 1) * $perPage;

// Search
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$searchCondition = '';
$searchParams = [];
if (!empty($search)) {
    $searchCondition = "WHERE v.full_name LIKE :search OR v.phone LIKE :search2 OR v.business_name LIKE :search3 OR v.national_id LIKE :search4 OR v.business_type LIKE :search5";
    $searchParams = [
        ':search' => "%$search%",
        ':search2' => "%$search%",
        ':search3' => "%$search%",
        ':search4' => "%$search%",
        ':search5' => "%$search%",
    ];
}

// Status filter
$statusFilter = isset($_GET['status']) ? $_GET['status'] : '';
if (!empty($statusFilter)) {
    $searchCondition .= (empty($searchCondition) ? 'WHERE' : ' AND') . ' v.status = :status';
    $searchParams[':status'] = $statusFilter;
}

// Get total count
$countStmt = $pdo->prepare("SELECT COUNT(*) as count FROM vendors v $searchCondition");
$countStmt->execute($searchParams);
$totalVendors = (int)$countStmt->fetch()['count'];
$totalPages = max(1, ceil($totalVendors / $perPage));

// Get vendors
$stmt = $pdo->prepare("SELECT v.*, 
    (SELECT s.stall_number FROM allocations a JOIN stalls s ON a.stall_id = s.stall_id WHERE a.vendor_id = v.vendor_id AND a.status = 'Active' LIMIT 1) as stall_number
    FROM vendors v $searchCondition ORDER BY v.created_at DESC LIMIT :limit OFFSET :offset");
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
foreach ($searchParams as $key => $val) {
    $stmt->bindValue($key, $val);
}
$stmt->execute();
$vendors = $stmt->fetchAll();
?>

<div class="container-fluid px-4 py-3">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-0">Vendors</h4>
            <p class="text-muted small mb-0">Manage all registered vendors</p>
        </div>
        <a href="<?php echo BASE_URL; ?>/vendors/create.php" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i>Add New Vendor
        </a>
    </div>

    <?php echo displayFlashMessage(); ?>

    <!-- Filters -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-3">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label class="form-label small fw-semibold">Search</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" class="form-control" name="search" placeholder="Search by name, phone, ID..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Status</label>
                    <select class="form-select form-select-sm" name="status">
                        <option value="">All Statuses</option>
                        <option value="Active" <?php echo $statusFilter === 'Active' ? 'selected' : ''; ?>>Active</option>
                        <option value="Inactive" <?php echo $statusFilter === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                        <option value="Suspended" <?php echo $statusFilter === 'Suspended' ? 'selected' : ''; ?>>Suspended</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary btn-sm me-1"><i class="bi bi-funnel me-1"></i>Filter</button>
                    <a href="<?php echo BASE_URL; ?>/vendors/index.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-circle me-1"></i>Clear</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Vendors Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="vendorsTable">
                    <thead class="table-light">
                        <tr>
                            <th class="small">#</th>
                            <th class="small">Full Name</th>
                            <th class="small">Phone</th>
                            <th class="small">Business</th>
                            <th class="small">National ID</th>
                            <th class="small">Stall</th>
                            <th class="small">Status</th>
                            <th class="small">Registered</th>
                            <th class="small text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($vendors)): ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">
                                <i class="bi bi-people fs-3 d-block mb-2"></i>
                                No vendors found
                                <?php if (!empty($search) || !empty($statusFilter)): ?>
                                <a href="<?php echo BASE_URL; ?>/vendors/index.php" class="d-block small mt-1">Clear filters</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($vendors as $i => $v): ?>
                        <tr>
                            <td class="small text-muted"><?php echo $offset + $i + 1; ?></td>
                            <td>
                                <a href="<?php echo BASE_URL; ?>/vendors/view.php?id=<?php echo $v['vendor_id']; ?>" class="text-decoration-none fw-semibold">
                                    <?php echo htmlspecialchars($v['full_name']); ?>
                                </a>
                            </td>
                            <td class="small"><?php echo htmlspecialchars($v['phone']); ?></td>
                            <td>
                                <span class="small fw-semibold d-block"><?php echo htmlspecialchars($v['business_name'] ?? '-'); ?></span>
                                <small class="text-muted"><?php echo htmlspecialchars($v['business_type']); ?></small>
                            </td>
                            <td class="small font-monospace"><?php echo htmlspecialchars($v['national_id']); ?></td>
                            <td><?php echo $v['stall_number'] ? '<span class="badge bg-info">' . htmlspecialchars($v['stall_number']) . '</span>' : '<span class="text-muted small">-</span>'; ?></td>
                            <td><?php echo getStatusBadge($v['status']); ?></td>
                            <td class="small text-muted"><?php echo formatDate($v['registration_date']); ?></td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?php echo BASE_URL; ?>/vendors/view.php?id=<?php echo $v['vendor_id']; ?>" class="btn btn-outline-info" title="View">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="<?php echo BASE_URL; ?>/vendors/edit.php?id=<?php echo $v['vendor_id']; ?>" class="btn btn-outline-warning" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <button type="button" class="btn btn-outline-danger" title="Delete"
                                            data-bs-toggle="modal" data-bs-target="#deleteModal"
                                            data-id="<?php echo $v['vendor_id']; ?>"
                                            data-name="<?php echo htmlspecialchars($v['full_name']); ?>">
                                        <i class="bi bi-trash"></i>
                                    </button>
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
                <small class="text-muted">Showing <?php echo min($totalVendors, $offset + 1); ?>-<?php echo min($totalVendors, $offset + $perPage); ?> of <?php echo $totalVendors; ?> vendors</small>
                <?php echo paginate($page, $totalPages, BASE_URL . '/vendors/index.php?' . http_build_query(array_filter(['search' => $search, 'status' => $statusFilter]))); ?>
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
                <p class="mb-0 small">Are you sure you want to delete <strong id="deleteItemName"></strong>? This action cannot be undone.</p>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="#" id="deleteConfirmBtn" class="btn btn-sm btn-danger">Delete</a>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const deleteModal = document.getElementById('deleteModal');
    if (deleteModal) {
        deleteModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const id = button.getAttribute('data-id');
            const name = button.getAttribute('data-name');
            document.getElementById('deleteItemName').textContent = name;
            document.getElementById('deleteConfirmBtn').href = '<?php echo BASE_URL; ?>/vendors/delete.php?id=' + id;
        });
    }
});
</script>

<?php
include __DIR__ . '/../includes/footer.php';
?>
