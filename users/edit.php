<?php
/**
 * Edit User Page (Admin Only)
 * Market Vendor Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

if (!isAdmin()) { setFlashMessage('Access denied.', 'danger'); redirect('/dashboard.php'); }

$pageTitle = 'Edit User';
$userId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$userId) { setFlashMessage('Invalid user ID.', 'danger'); redirect('/users/index.php'); }

$pdo = getDbConnection();
$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = :id");
$stmt->execute([':id' => $userId]);
$user = $stmt->fetch();
if (!$user) { setFlashMessage('User not found.', 'danger'); redirect('/users/index.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrfToken();
    $errors = [];
    $full_name = sanitize($_POST['full_name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $role = sanitize($_POST['role'] ?? 'Officer');
    $status = sanitize($_POST['status'] ?? 'Active');
    $password = $_POST['password'] ?? '';

    if (empty($full_name)) $errors[] = 'Full name is required.';

    if (empty($errors)) {
        try {
            if (!empty($password)) {
                if (strlen($password) < 6) {
                    $errors[] = 'Password must be at least 6 characters.';
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users SET full_name=:fn, phone=:ph, role=:r, status=:s, password_hash=:p WHERE user_id=:id");
                    $stmt->execute([':fn'=>$full_name, ':ph'=>$phone?:null, ':r'=>$role, ':s'=>$status, ':p'=>$hash, ':id'=>$userId]);
                }
            } else {
                $stmt = $pdo->prepare("UPDATE users SET full_name=:fn, phone=:ph, role=:r, status=:s WHERE user_id=:id");
                $stmt->execute([':fn'=>$full_name, ':ph'=>$phone?:null, ':r'=>$role, ':s'=>$status, ':id'=>$userId]);
            }
            
            if (empty($errors)) {
                logActivity('Update', 'Users', $userId, "Updated user: {$user['username']}");
                setFlashMessage('User updated successfully!', 'success');
                redirect('/users/index.php');
            }
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="container-fluid px-4 py-3">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>/dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>/users/index.php">Users</a></li>
            <li class="breadcrumb-item active">Edit User</li>
        </ol>
    </nav>
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0"><i class="bi bi-pencil-square me-2 text-primary"></i>Edit User</h5>
                    <span><?php echo getStatusBadge($user['role']); ?></span>
                </div>
                <div class="card-body">
                    <?php if (!empty($errors)): foreach ($errors as $err): echo showAlert($err, 'danger'); endforeach; endif; ?>
                    <form method="POST">
                        <?php echo csrfField(); ?>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Username</label>
                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                                <small class="text-muted">Username cannot be changed</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Email</label>
                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Full Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="full_name" value="<?php echo htmlspecialchars($_POST['full_name'] ?? $user['full_name']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Phone</label>
                                <input type="text" class="form-control" name="phone" value="<?php echo htmlspecialchars($_POST['phone'] ?? $user['phone']); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Role</label>
                                <select class="form-select" name="role">
                                    <option value="Officer" <?php echo (($_POST['role'] ?? $user['role']) === 'Officer') ? 'selected' : ''; ?>>Officer</option>
                                    <option value="Admin" <?php echo (($_POST['role'] ?? $user['role']) === 'Admin') ? 'selected' : ''; ?>>Admin</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Status</label>
                                <select class="form-select" name="status">
                                    <option value="Active" <?php echo (($_POST['status'] ?? $user['status']) === 'Active') ? 'selected' : ''; ?>>Active</option>
                                    <option value="Inactive" <?php echo (($_POST['status'] ?? $user['status']) === 'Inactive') ? 'selected' : ''; ?>>Inactive</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <hr>
                                <label class="form-label small fw-semibold">New Password</label>
                                <input type="password" class="form-control" name="password" minlength="6" placeholder="Leave empty to keep current password">
                                <small class="text-muted">Leave empty to keep current password. Min 6 characters.</small>
                            </div>
                        </div>
                        <div class="mt-4 d-flex gap-2">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Update User</button>
                            <a href="<?php echo BASE_URL; ?>/users/index.php" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
