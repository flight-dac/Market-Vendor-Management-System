<?php
/**
 * Create Allocation Page
 * Market Vendor Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$pageTitle = 'New Allocation';

$pdo = getDbConnection();
$preselectedVendor = isset($_GET['vendor_id']) ? (int)$_GET['vendor_id'] : 0;
$preselectedStall = isset($_GET['stall_id']) ? (int)$_GET['stall_id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrfToken();
    $errors = [];
    $vendor_id = (int)($_POST['vendor_id'] ?? 0);
    $stall_id = (int)($_POST['stall_id'] ?? 0);
    $start_date = sanitize($_POST['start_date'] ?? '');
    $end_date = sanitize($_POST['end_date'] ?? '');

    if (!$vendor_id) $errors[] = 'Please select a vendor.';
    if (!$stall_id) $errors[] = 'Please select a stall.';
    if (empty($start_date)) $errors[] = 'Start date is required.';

    if (empty($errors)) {
        try {
            // Validate stall availability
            $stmt = $pdo->prepare("SELECT status FROM stalls WHERE stall_id = :id");
            $stmt->execute([':id' => $stall_id]);
            $stall = $stmt->fetch();

            if (!$stall) {
                $errors[] = 'Stall not found.';
            } elseif ($stall['status'] !== 'Available' && $stall['status'] !== 'Reserved') {
                $errors[] = 'Selected stall is not available. Current status: ' . $stall['status'];
            }

            // Check if vendor already has an active allocation
            if (empty($errors)) {
                $stmt = $pdo->prepare("SELECT allocation_id FROM allocations WHERE vendor_id = :vid AND status = 'Active'");
                $stmt->execute([':vid' => $vendor_id]);
                if ($stmt->fetch()) {
                    $errors[] = 'This vendor already has an active allocation. Please transfer or cancel the existing one first.';
                }
            }

            // Check for duplicate stall assignment
            if (empty($errors)) {
                $stmt = $pdo->prepare("SELECT allocation_id FROM allocations WHERE stall_id = :sid AND status = 'Active'");
                $stmt->execute([':sid' => $stall_id]);
                if ($stmt->fetch()) {
                    $errors[] = 'This stall is already assigned to another vendor.';
                }
            }

            if (empty($errors)) {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare("INSERT INTO allocations (vendor_id, stall_id, assigned_by, start_date, end_date) VALUES (:vid, :sid, :by, :start, :end)");
                $stmt->execute([
                    ':vid' => $vendor_id, ':sid' => $stall_id, ':by' => $_SESSION['user_id'],
                    ':start' => $start_date, ':end' => $end_date ?: null,
                ]);
                $allocationId = $pdo->lastInsertId();

                // Update stall status to Occupied
                $stmt = $pdo->prepare("UPDATE stalls SET status = 'Occupied' WHERE stall_id = :id");
                $stmt->execute([':id' => $stall_id]);

                // Record in history
                $stmt = $pdo->prepare("INSERT INTO allocation_history (allocation_id, vendor_id, stall_id, action, performed_by) VALUES (:aid, :vid, :sid, 'Created', :by)");
                $stmt->execute([':aid' => $allocationId, ':vid' => $vendor_id, ':sid' => $stall_id, ':by' => $_SESSION['user_id']]);

                $pdo->commit();

                // Get vendor name for log
                $stmt = $pdo->prepare("SELECT full_name FROM vendors WHERE vendor_id = :id");
                $stmt->execute([':id' => $vendor_id]);
                $vname = $stmt->fetch()['full_name'];

                logActivity('Create', 'Allocations', $allocationId, "Assigned stall to vendor: $vname");
                setFlashMessage('Stall assigned successfully!', 'success');
                redirect('/allocations/index.php');
            }
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

// Get vendors for dropdown
$vendors = $pdo->query("SELECT vendor_id, full_name, business_type, national_id FROM vendors WHERE status = 'Active' ORDER BY full_name ASC")->fetchAll();
// Get available stalls
$stalls = $pdo->query("SELECT stall_id, stall_number, location, size_sqm, monthly_fee FROM stalls WHERE status IN ('Available', 'Reserved') ORDER BY stall_number ASC")->fetchAll();

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="container-fluid px-4 py-3">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>/dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>/allocations/index.php">Allocations</a></li>
            <li class="breadcrumb-item active">New Allocation</li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 py-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-diagram-3 me-2 text-primary"></i>Assign Stall to Vendor</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($errors)): foreach ($errors as $err): echo showAlert($err, 'danger'); endforeach; endif; ?>

                    <form method="POST">
                        <?php echo csrfField(); ?>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Vendor <span class="text-danger">*</span></label>
                                <select class="form-select" name="vendor_id" required>
                                    <option value="">-- Select Vendor --</option>
                                    <?php foreach ($vendors as $v): ?>
                                    <option value="<?php echo $v['vendor_id']; ?>" <?php echo ((int)($_POST['vendor_id'] ?? $preselectedVendor) === $v['vendor_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($v['full_name'] . ' (' . $v['business_type'] . ')'); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Stall <span class="text-danger">*</span></label>
                                <select class="form-select" name="stall_id" required>
                                    <option value="">-- Select Stall --</option>
                                    <?php foreach ($stalls as $s): ?>
                                    <option value="<?php echo $s['stall_id']; ?>" <?php echo ((int)($_POST['stall_id'] ?? $preselectedStall) === $s['stall_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($s['stall_number'] . ' - ' . $s['location'] . ' (' . formatCurrency($s['monthly_fee']) . ')'); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Start Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" name="start_date" value="<?php echo htmlspecialchars($_POST['start_date'] ?? date('Y-m-d')); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">End Date</label>
                                <input type="date" class="form-control" name="end_date" value="<?php echo htmlspecialchars($_POST['end_date'] ?? ''); ?>">
                                <small class="text-muted">Leave empty for indefinite</small>
                            </div>
                        </div>
                        <div class="mt-4 d-flex gap-2">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Assign Stall</button>
                            <a href="<?php echo BASE_URL; ?>/allocations/index.php" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
