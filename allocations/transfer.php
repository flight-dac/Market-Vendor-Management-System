<?php
/**
 * Transfer Allocation Page
 * Market Vendor Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$pageTitle = 'Transfer Allocation';
$allocationId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$allocationId) { setFlashMessage('Invalid allocation.', 'danger'); redirect('/allocations/index.php'); }

$pdo = getDbConnection();

// Get current allocation
$stmt = $pdo->prepare("SELECT a.*, v.full_name as vendor_name, s.stall_number, s.stall_id as current_stall_id 
                        FROM allocations a JOIN vendors v ON a.vendor_id = v.vendor_id JOIN stalls s ON a.stall_id = s.stall_id 
                        WHERE a.allocation_id = :id AND a.status = 'Active'");
$stmt->execute([':id' => $allocationId]);
$allocation = $stmt->fetch();

if (!$allocation) { setFlashMessage('Allocation not found or not active.', 'danger'); redirect('/allocations/index.php'); }

// Get available stalls (excluding current)
$stalls = $pdo->prepare("SELECT stall_id, stall_number, location, monthly_fee FROM stalls WHERE status = 'Available' AND stall_id != :sid ORDER BY stall_number");
$stalls->execute([':sid' => $allocation['current_stall_id']]);
$availableStalls = $stalls->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrfToken();
    $errors = [];
    $new_stall_id = (int)($_POST['new_stall_id'] ?? 0);
    $reason = sanitize($_POST['reason'] ?? '');

    if (!$new_stall_id) $errors[] = 'Please select a new stall.';
    if (empty($reason)) $errors[] = 'Please provide a reason for transfer.';

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $vendor_id = $allocation['vendor_id'];
            $old_stall_id = $allocation['current_stall_id'];

            // 1. Update allocation record
            $stmt = $pdo->prepare("UPDATE allocations SET stall_id = :new_sid, status = 'Transferred', transfer_reason = :reason WHERE allocation_id = :aid");
            $stmt->execute([':new_sid' => $new_stall_id, ':reason' => $reason, ':aid' => $allocationId]);

            // 2. Create new active allocation
            $stmt = $pdo->prepare("INSERT INTO allocations (vendor_id, stall_id, assigned_by, allocation_date, start_date, status) 
                                    VALUES (:vid, :sid, :by, CURDATE(), CURDATE(), 'Active')");
            $stmt->execute([':vid' => $vendor_id, ':sid' => $new_stall_id, ':by' => $_SESSION['user_id']]);
            $newAllocationId = $pdo->lastInsertId();

            // 3. Mark old stall as Available
            $stmt = $pdo->prepare("UPDATE stalls SET status = 'Available' WHERE stall_id = :sid");
            $stmt->execute([':sid' => $old_stall_id]);

            // 4. Mark new stall as Occupied
            $stmt = $pdo->prepare("UPDATE stalls SET status = 'Occupied' WHERE stall_id = :sid");
            $stmt->execute([':sid' => $new_stall_id]);

            // 5. Record history
            $stmt = $pdo->prepare("INSERT INTO allocation_history (allocation_id, vendor_id, stall_id, action, previous_stall_id, new_stall_id, reason, performed_by) 
                                    VALUES (:aid, :vid, :sid, 'Transferred', :old_sid, :new_sid, :reason, :by)");
            $stmt->execute([
                ':aid' => $allocationId, ':vid' => $vendor_id, ':sid' => $new_stall_id,
                ':old_sid' => $old_stall_id, ':new_sid' => $new_stall_id, ':reason' => $reason, ':by' => $_SESSION['user_id'],
            ]);

            $pdo->commit();

            logActivity('Transfer', 'Allocations', $allocationId, "Transferred {$allocation['vendor_name']} from stall {$allocation['stall_number']}");
            setFlashMessage('Stall transfer completed successfully!', 'success');
            redirect('/allocations/index.php');
        } catch (PDOException $e) {
            $pdo->rollBack();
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
            <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>/allocations/index.php">Allocations</a></li>
            <li class="breadcrumb-item active">Transfer Stall</li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 py-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-arrow-left-right me-2 text-warning"></i>Transfer Stall - <?php echo htmlspecialchars($allocation['vendor_name']); ?></h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-info d-flex align-items-center small" role="alert">
                        <i class="bi bi-info-circle me-2 fs-5"></i>
                        <div>Currently assigned to <strong><?php echo htmlspecialchars($allocation['stall_number']); ?></strong>. Select a new stall below.</div>
                    </div>

                    <?php if (!empty($errors)): foreach ($errors as $err): echo showAlert($err, 'danger'); endforeach; endif; ?>

                    <form method="POST">
                        <?php echo csrfField(); ?>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label small fw-semibold">New Stall <span class="text-danger">*</span></label>
                                <select class="form-select" name="new_stall_id" required>
                                    <option value="">-- Select New Stall --</option>
                                    <?php foreach ($availableStalls as $s): ?>
                                    <option value="<?php echo $s['stall_id']; ?>" <?php echo ((int)($_POST['new_stall_id'] ?? 0) === $s['stall_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($s['stall_number'] . ' - ' . $s['location'] . ' (' . formatCurrency($s['monthly_fee']) . ')'); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (empty($availableStalls)): ?>
                                <small class="text-danger">No available stalls for transfer.</small>
                                <?php endif; ?>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Reason for Transfer <span class="text-danger">*</span></label>
                                <textarea class="form-control" name="reason" rows="3" required placeholder="Explain why the stall is being transferred..."><?php echo htmlspecialchars($_POST['reason'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        <div class="mt-4 d-flex gap-2">
                            <button type="submit" class="btn btn-warning" <?php echo empty($availableStalls) ? 'disabled' : ''; ?>><i class="bi bi-arrow-left-right me-1"></i>Complete Transfer</button>
                            <a href="<?php echo BASE_URL; ?>/allocations/index.php" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
