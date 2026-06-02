<?php
/**
 * Add Vendor Page
 * Market Vendor Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$pageTitle = 'Add Vendor';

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
    $notes = sanitize($_POST['notes'] ?? '');

    // Validation
    if (empty($full_name)) $errors[] = 'Full name is required.';
    if (empty($phone)) $errors[] = 'Phone number is required.';
    if (empty($national_id)) $errors[] = 'National ID is required.';
    if (empty($business_type)) $errors[] = 'Business type is required.';
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email format.';

    if (empty($errors)) {
        try {
            $pdo = getDbConnection();
            
            // Check duplicate national ID
            $stmt = $pdo->prepare("SELECT vendor_id FROM vendors WHERE national_id = :nid");
            $stmt->execute([':nid' => $national_id]);
            if ($stmt->fetch()) {
                $errors[] = 'A vendor with this National ID already exists.';
            } else {
                $stmt = $pdo->prepare("INSERT INTO vendors (full_name, phone, email, national_id, business_type, business_name, address, notes, created_by) 
                                        VALUES (:full_name, :phone, :email, :national_id, :business_type, :business_name, :address, :notes, :created_by)");
                $stmt->execute([
                    ':full_name' => $full_name,
                    ':phone' => $phone,
                    ':email' => $email ?: null,
                    ':national_id' => $national_id,
                    ':business_type' => $business_type,
                    ':business_name' => $business_name ?: null,
                    ':address' => $address ?: null,
                    ':notes' => $notes ?: null,
                    ':created_by' => $_SESSION['user_id'],
                ]);
                
                $vendorId = $pdo->lastInsertId();
                logActivity('Create', 'Vendors', $vendorId, "Created vendor: $full_name");
                createNotification('new_vendor', 'New Vendor Registered', "$full_name has been registered as a new vendor.", 'vendors', $vendorId);
                
                setFlashMessage("Vendor '$full_name' has been registered successfully!", 'success');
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
            <li class="breadcrumb-item active">Add Vendor</li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 py-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-person-plus me-2 text-primary"></i>Register New Vendor</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($errors)): ?>
                        <?php foreach ($errors as $err): ?>
                            <?php echo showAlert($err, 'danger'); ?>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <form method="POST" class="needs-validation" novalidate>
                        <?php echo csrfField(); ?>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Full Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="full_name" value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Phone <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="phone" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" required placeholder="+2507XX XXX XXX">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Email</label>
                                <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">National ID <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="national_id" value="<?php echo htmlspecialchars($_POST['national_id'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Business Type <span class="text-danger">*</span></label>
                                <select class="form-select" name="business_type" required>
                                    <option value="">Select business type</option>
                                    <option value="Groceries" <?php echo (($_POST['business_type'] ?? '') === 'Groceries') ? 'selected' : ''; ?>>Groceries</option>
                                    <option value="Textiles" <?php echo (($_POST['business_type'] ?? '') === 'Textiles') ? 'selected' : ''; ?>>Textiles</option>
                                    <option value="Electronics" <?php echo (($_POST['business_type'] ?? '') === 'Electronics') ? 'selected' : ''; ?>>Electronics</option>
                                    <option value="Fruits & Vegetables" <?php echo (($_POST['business_type'] ?? '') === 'Fruits & Vegetables') ? 'selected' : ''; ?>>Fruits & Vegetables</option>
                                    <option value="Clothing" <?php echo (($_POST['business_type'] ?? '') === 'Clothing') ? 'selected' : ''; ?>>Clothing</option>
                                    <option value="Household Items" <?php echo (($_POST['business_type'] ?? '') === 'Household Items') ? 'selected' : ''; ?>>Household Items</option>
                                    <option value="Beauty Products" <?php echo (($_POST['business_type'] ?? '') === 'Beauty Products') ? 'selected' : ''; ?>>Beauty Products</option>
                                    <option value="Hardware" <?php echo (($_POST['business_type'] ?? '') === 'Hardware') ? 'selected' : ''; ?>>Hardware</option>
                                    <option value="Food & Beverages" <?php echo (($_POST['business_type'] ?? '') === 'Food & Beverages') ? 'selected' : ''; ?>>Food & Beverages</option>
                                    <option value="Accessories" <?php echo (($_POST['business_type'] ?? '') === 'Accessories') ? 'selected' : ''; ?>>Accessories</option>
                                    <option value="Other" <?php echo (($_POST['business_type'] ?? '') === 'Other') ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Business Name</label>
                                <input type="text" class="form-control" name="business_name" value="<?php echo htmlspecialchars($_POST['business_name'] ?? ''); ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Address</label>
                                <input type="text" class="form-control" name="address" value="<?php echo htmlspecialchars($_POST['address'] ?? ''); ?>" placeholder="Area, Street">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Notes</label>
                                <textarea class="form-control" name="notes" rows="2"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        <div class="mt-4 d-flex gap-2">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Save Vendor</button>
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
