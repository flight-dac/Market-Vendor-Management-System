<?php
/**
 * Edit Vendor Page
 * Market Vendor Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$pageTitle = 'Edit Vendor';
$vendorId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$vendorId) {
    setFlashMessage('Invalid vendor ID.', 'danger');
    redirect('/vendors/index.php');
}

$pdo = getDbConnection();
$stmt = $pdo->prepare("SELECT * FROM vendors WHERE vendor_id = :id");
$stmt->execute([':id' => $vendorId]);
$vendor = $stmt->fetch();

if (!$vendor) {
    setFlashMessage('Vendor not found.', 'danger');
    redirect('/vendors/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrfToken();
    $errors = [];
    
    $full_name = sanitize($_POST['full_name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $national_id = sanitize($_POST['national_id'] ?? '');
    $business_type = sanitize($_POST['business_type'] ?? '');
    $business_name = sanitize($_POST['business_name'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $status = sanitize($_POST['status'] ?? 'Active');
    $notes = sanitize($_POST['notes'] ?? '');

    if (empty($full_name)) $errors[] = 'Full name is required.';
    if (empty($phone)) $errors[] = 'Phone number is required.';
    if (empty($national_id)) $errors[] = 'National ID is required.';
    if (empty($business_type)) $errors[] = 'Business type is required.';
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email format.';

    if (empty($errors)) {
        try {
            // Check duplicate national ID (excluding current)
            $stmt = $pdo->prepare("SELECT vendor_id FROM vendors WHERE national_id = :nid AND vendor_id != :vid");
            $stmt->execute([':nid' => $national_id, ':vid' => $vendorId]);
            if ($stmt->fetch()) {
                $errors[] = 'Another vendor already has this National ID.';
            } else {
                $stmt = $pdo->prepare("UPDATE vendors SET full_name = :full_name, phone = :phone, email = :email, 
                                        national_id = :national_id, business_type = :business_type, 
                                        business_name = :business_name, address = :address, status = :status, notes = :notes 
                                        WHERE vendor_id = :vendor_id");
                $stmt->execute([
                    ':full_name' => $full_name,
                    ':phone' => $phone,
                    ':email' => $email ?: null,
                    ':national_id' => $national_id,
                    ':business_type' => $business_type,
                    ':business_name' => $business_name ?: null,
                    ':address' => $address ?: null,
                    ':status' => $status,
                    ':notes' => $notes ?: null,
                    ':vendor_id' => $vendorId,
                ]);
                
                logActivity('Update', 'Vendors', $vendorId, "Updated vendor: $full_name");
                setFlashMessage("Vendor '$full_name' has been updated successfully!", 'success');
                redirect('/vendors/index.php');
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
            <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>/vendors/index.php">Vendors</a></li>
            <li class="breadcrumb-item active">Edit Vendor</li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0"><i class="bi bi-pencil-square me-2 text-primary"></i>Edit Vendor</h5>
                    <span><?php echo getStatusBadge($vendor['status']); ?></span>
                </div>
                <div class="card-body">
                    <?php if (!empty($errors)): ?>
                        <?php foreach ($errors as $err): ?>
                            <?php echo showAlert($err, 'danger'); ?>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <form method="POST">
                        <?php echo csrfField(); ?>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Full Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="full_name" value="<?php echo htmlspecialchars($_POST['full_name'] ?? $vendor['full_name']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Phone <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="phone" value="<?php echo htmlspecialchars($_POST['phone'] ?? $vendor['phone']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Email</label>
                                <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? $vendor['email']); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">National ID <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="national_id" value="<?php echo htmlspecialchars($_POST['national_id'] ?? $vendor['national_id']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Business Type <span class="text-danger">*</span></label>
                                <select class="form-select" name="business_type" required>
                                    <option value="">Select</option>
                                    <?php $types = ['Groceries','Textiles','Electronics','Fruits & Vegetables','Clothing','Household Items','Beauty Products','Hardware','Food & Beverages','Accessories','Other']; ?>
                                    <?php foreach ($types as $t): ?>
                                    <option value="<?php echo $t; ?>" <?php echo (($_POST['business_type'] ?? $vendor['business_type']) === $t) ? 'selected' : ''; ?>><?php echo $t; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Business Name</label>
                                <input type="text" class="form-control" name="business_name" value="<?php echo htmlspecialchars($_POST['business_name'] ?? $vendor['business_name']); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Status</label>
                                <select class="form-select" name="status">
                                    <option value="Active" <?php echo (($_POST['status'] ?? $vendor['status']) === 'Active') ? 'selected' : ''; ?>>Active</option>
                                    <option value="Inactive" <?php echo (($_POST['status'] ?? $vendor['status']) === 'Inactive') ? 'selected' : ''; ?>>Inactive</option>
                                    <option value="Suspended" <?php echo (($_POST['status'] ?? $vendor['status']) === 'Suspended') ? 'selected' : ''; ?>>Suspended</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Address</label>
                                <input type="text" class="form-control" name="address" value="<?php echo htmlspecialchars($_POST['address'] ?? $vendor['address']); ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Notes</label>
                                <textarea class="form-control" name="notes" rows="2"><?php echo htmlspecialchars($_POST['notes'] ?? $vendor['notes']); ?></textarea>
                            </div>
                        </div>
                        <div class="mt-4 d-flex gap-2">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Update Vendor</button>
                            <a href="<?php echo BASE_URL; ?>/vendors/index.php" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
include __DIR__ . '/../includes/footer.php';
?>
