<?php
/**
 * Settings Page
 * Market Vendor Management System
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_check.php';

$pageTitle = 'Settings';

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';

$pdo = getDbConnection();

// Handle password change
$passwordChanged = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    checkCsrfToken();
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    
    $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE user_id = :id");
    $stmt->execute([':id' => $_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    if (!password_verify($current, $user['password_hash'])) {
        $pwError = 'Current password is incorrect.';
    } elseif (strlen($new) < 6) {
        $pwError = 'New password must be at least 6 characters.';
    } elseif ($new !== $confirm) {
        $pwError = 'Passwords do not match.';
    } else {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password_hash = :p WHERE user_id = :id");
        $stmt->execute([':p' => $hash, ':id' => $_SESSION['user_id']]);
        $passwordChanged = true;
        logActivity('Update', 'Settings', $_SESSION['user_id'], 'Changed password');
    }
}

// Stats
$dbSize = 0;
try {
    $stmt = $pdo->query("SELECT ROUND(SUM(data_length + index_length) / 1024, 2) as size_kb FROM information_schema.tables WHERE table_schema = '" . DB_NAME . "'");
    $dbSize = (float)$stmt->fetch()['size_kb'];
} catch (PDOException $e) {}

$totalUsers = getCount('users');
$totalLogs = getCount('audit_logs');
$totalNotifs = getCount('notifications');
?>

<div class="container-fluid px-4 py-3">
    <h4 class="fw-bold mb-3"><i class="bi bi-gear me-2 text-primary"></i>Settings</h4>

    <?php if ($passwordChanged): echo showAlert('Password changed successfully!', 'success'); endif; ?>
    <?php if (isset($pwError)): echo showAlert($pwError, 'danger'); endif; ?>

    <div class="row g-3">
        <!-- Change Password -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0 py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-key me-2 text-warning"></i>Change Password</h6>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <?php echo csrfField(); ?>
                        <input type="hidden" name="change_password" value="1">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Current Password</label>
                            <input type="password" class="form-control" name="current_password" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">New Password</label>
                            <input type="password" class="form-control" name="new_password" required minlength="6">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Confirm New Password</label>
                            <input type="password" class="form-control" name="confirm_password" required>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Update Password</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- System Info -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0 py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-info-circle me-2 text-primary"></i>System Information</h6>
                </div>
                <div class="card-body">
                    <table class="table table-sm table-borderless small">
                        <tr><td class="fw-semibold">Application Name:</td><td><?php echo APP_NAME; ?></td></tr>
                        <tr><td class="fw-semibold">Version:</td><td><?php echo APP_VERSION; ?></td></tr>
                        <tr><td class="fw-semibold">Market:</td><td><?php echo MARKET_NAME; ?> | <?php echo MARKET_LOCATION; ?></td></tr>
                        <tr><td class="fw-semibold">Database:</td><td><?php echo DB_NAME; ?> (<?php echo number_format($dbSize, 2); ?> KB)</td></tr>
                        <tr><td class="fw-semibold">PHP Version:</td><td><?php echo phpversion(); ?></td></tr>
                        <tr><td class="fw-semibold">Users:</td><td><?php echo $totalUsers; ?></td></tr>
                        <tr><td class="fw-semibold">Audit Logs:</td><td><?php echo number_format($totalLogs); ?> entries</td></tr>
                        <tr><td class="fw-semibold">Notifications:</td><td><?php echo number_format($totalNotifs); ?> total</td></tr>
                        <tr><td class="fw-semibold">Logged in as:</td><td><?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?> (<?php echo $_SESSION['user_role'] ?? ''; ?>)</td></tr>
                        <tr><td class="fw-semibold">Session Timeout:</td><td><?php echo SESSION_TIMEOUT / 60; ?> minutes</td></tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Quick Links -->
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-link-45deg me-2 text-primary"></i>Quick Links</h6>
                </div>
                <div class="card-body">
                    <div class="row g-2">
                        <div class="col-md-3"><a href="<?php echo BASE_URL; ?>/database/schema.sql" class="btn btn-outline-primary btn-sm w-100"><i class="bi bi-database me-1"></i>Database Schema</a></div>
                        <div class="col-md-3"><a href="<?php echo BASE_URL; ?>/database/seed.sql" class="btn btn-outline-success btn-sm w-100"><i class="bi bi-seedling me-1"></i>Sample Data</a></div>
                        <div class="col-md-3"><a href="<?php echo BASE_URL; ?>/documentation/installation_guide.md" class="btn btn-outline-info btn-sm w-100"><i class="bi bi-book me-1"></i>Installation Guide</a></div>
                        <div class="col-md-3"><a href="<?php echo BASE_URL; ?>/documentation/system_documentation.md" class="btn btn-outline-warning btn-sm w-100"><i class="bi bi-file-text me-1"></i>Documentation</a></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
