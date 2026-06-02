<?php
/**
 * Edit Stall Page
 * Market Vendor Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$pageTitle = 'Edit Stall';
$stallId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$stallId) { setFlashMessage('Invalid stall ID.', 'danger'); redirect('/stalls/index.php'); }

$pdo = getDbConnection();
$stmt = $pdo->prepare("SELECT * FROM stalls WHERE stall_id = :id");
$stmt->execute([':id' => $stallId]);
$stall = $stmt->fetch();

if (!$stall) { setFlashMessage('Stall not found.', 'danger'); redirect('/stalls/index.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrfToken();
    $errors = [];
    $stall_number = sanitize($_POST['stall_number'] ?? '');
    $location = sanitize($_POST['location'] ?? '');
    $section = sanitize($_POST['section'] ?? '');
    $size_sqm = (float)($_POST['size_sqm'] ?? 0);
    $monthly_fee = (float)($_POST['monthly_fee'] ?? 0);
    $status = sanitize($_POST['status'] ?? 'Available');
    $description = sanitize($_POST['description'] ?? '');

    if (empty($stall_number)) $errors[] = 'Stall number is required.';
    if (empty($location)) $errors[] = 'Location is required.';
    if ($size_sqm <= 0) $errors[] = 'Size must be greater than 0.';
    if ($monthly_fee <= 0) $errors[] = 'Monthly fee must be greater than 0.';

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT stall_id FROM stalls WHERE stall_number = :sn AND stall_id != :id");
            $stmt->execute([':sn' => $stall_number, ':id' => $stallId]);
            if ($stmt->fetch()) {
                $errors[] = 'Stall number already exists.';
            } else {
                $stmt = $pdo->prepare("UPDATE stalls SET stall_number=:sn, location=:loc, section=:sec, size_sqm=:size, monthly_fee=:fee, status=:status, description=:desc WHERE stall_id=:id");
                $stmt->execute([
                    ':sn' => $stall_number, ':loc' => $location, ':sec' => $section ?: null,
                    ':size' => $size_sqm, ':fee' => $monthly_fee, ':status' => $status,
                    ':desc' => $description ?: null, ':id' => $stallId,
                ]);
                logActivity('Update', 'Stalls', $stallId, "Updated stall: $stall_number");
                setFlashMessage("Stall '$stall_number' has been updated!", 'success');
                redirect('/stalls/index.php');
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
            <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>/stalls/index.php">Stalls</a></li>
            <li class="breadcrumb-item active">Edit Stall</li>
        </ol>
    </nav>
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0"><i class="bi bi-pencil-square me-2 text-primary"></i>Edit Stall</h5>
                    <span><?php echo getStatusBadge($stall['status']); ?></span>
                </div>
                <div class="card-body">
                    <?php if (!empty($errors)): foreach ($errors as $err): echo showAlert($err, 'danger'); endforeach; endif; ?>
                    <form method="POST">
                        <?php echo csrfField(); ?>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Stall Number <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="stall_number" value="<?php echo htmlspecialchars($_POST['stall_number'] ?? $stall['stall_number']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Location <span class="text-danger">*</span></label>
                                <select class="form-select" name="location" required>
                                    <option value="Kimironko Market" <?php echo (($_POST['location'] ?? $stall['location']) === 'Kimironko Market') ? 'selected' : ''; ?>>Kimironko Market</option>
                                    <option value="Nyabugogo Market" <?php echo (($_POST['location'] ?? $stall['location']) === 'Nyabugogo Market') ? 'selected' : ''; ?>>Nyabugogo Market</option>
                                    <option value="Remera Market" <?php echo (($_POST['location'] ?? $stall['location']) === 'Remera Market') ? 'selected' : ''; ?>>Remera Market</option>
                                    <option value="Gikondo Market" <?php echo (($_POST['location'] ?? $stall['location']) === 'Gikondo Market') ? 'selected' : ''; ?>>Gikondo Market</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Section</label>
                                <input type="text" class="form-control" name="section" value="<?php echo htmlspecialchars($_POST['section'] ?? $stall['section']); ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Size (sqm) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="1" class="form-control" name="size_sqm" value="<?php echo htmlspecialchars($_POST['size_sqm'] ?? $stall['size_sqm']); ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Monthly Fee <span class="text-danger">*</span></label>
                                <input type="number" step="100" min="1000" class="form-control" name="monthly_fee" value="<?php echo htmlspecialchars($_POST['monthly_fee'] ?? $stall['monthly_fee']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Status</label>
                                <select class="form-select" name="status">
                                    <option value="Available" <?php echo (($_POST['status'] ?? $stall['status']) === 'Available') ? 'selected' : ''; ?>>Available</option>
                                    <option value="Occupied" <?php echo (($_POST['status'] ?? $stall['status']) === 'Occupied') ? 'selected' : ''; ?>>Occupied</option>
                                    <option value="Under Maintenance" <?php echo (($_POST['status'] ?? $stall['status']) === 'Under Maintenance') ? 'selected' : ''; ?>>Under Maintenance</option>
                                    <option value="Reserved" <?php echo (($_POST['status'] ?? $stall['status']) === 'Reserved') ? 'selected' : ''; ?>>Reserved</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Description</label>
                                <textarea class="form-control" name="description" rows="2"><?php echo htmlspecialchars($_POST['description'] ?? $stall['description']); ?></textarea>
                            </div>
                        </div>
                        <div class="mt-4 d-flex gap-2">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Update Stall</button>
                            <a href="<?php echo BASE_URL; ?>/stalls/index.php" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
