<?php
/**
 * Users Management Page (Admin Only)
 * Market Vendor Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

if (!isAdmin()) {
    setFlashMessage('Access denied. Admin privileges required.', 'danger');
    redirect('/dashboard.php');
}

$pageTitle = 'User Management';
$pdo = getDbConnection();

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';

$stmt = $pdo->prepare("SELECT u.*, 
    (SELECT COUNT(*) FROM audit_logs WHERE user_id = u.user_id) as activity_count,
    (SELECT COUNT(*) FROM vendors WHERE created_by = u.user_id) as vendor_count
    FROM users u ORDER BY u.created_at DESC");
$stmt->execute();
$users = $stmt->fetchAll();
?>

<div class="container-fluid px-4 py-3">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-0">User Management</h4>
            <p class="text-muted small mb-0">Manage system users and roles</p>
        </div>
        <a href="<?php echo BASE_URL; ?>/users/create.php" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i>Add User
        </a>
    </div>

    <?php echo displayFlashMessage(); ?>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="small">Username</th>
                            <th class="small">Full Name</th>
                            <th class="small">Email</th>
                            <th class="small">Phone</th>
                            <th class="small">Role</th>
                            <th class="small">Status</th>
                            <th class="small">Activities</th>
                            <th class="small">Last Login</th>
                            <th class="small text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                        <tr>
                            <td class="fw-semibold small"><?php echo htmlspecialchars($u['username']); ?></td>
                            <td class="small"><?php echo htmlspecialchars($u['full_name']); ?></td>
                            <td class="small"><?php echo htmlspecialchars($u['email']); ?></td>
                            <td class="small"><?php echo htmlspecialchars($u['phone'] ?? '-'); ?></td>
                            <td><?php echo getStatusBadge($u['role']); ?></td>
                            <td><?php echo getStatusBadge($u['status']); ?></td>
                            <td class="small"><?php echo $u['activity_count']; ?> actions</td>
                            <td class="small text-muted"><?php echo $u['last_login'] ? timeElapsed($u['last_login']) : 'Never'; ?></td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?php echo BASE_URL; ?>/users/edit.php?id=<?php echo $u['user_id']; ?>" class="btn btn-outline-warning"><i class="bi bi-pencil"></i></a>
                                    <?php if ($u['user_id'] !== (int)$_SESSION['user_id']): ?>
                                    <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteModal" data-id="<?php echo $u['user_id']; ?>" data-name="<?php echo htmlspecialchars($u['full_name']); ?>"><i class="bi bi-trash"></i></button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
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
                <p class="mb-0 small">Are you sure you want to delete user <strong id="deleteItemName"></strong>?</p>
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
    document.getElementById('deleteConfirmBtn').href = '<?php echo BASE_URL; ?>/users/delete.php?id=' + b.getAttribute('data-id');
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
