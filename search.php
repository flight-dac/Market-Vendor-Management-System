<?php
/**
 * Global Search Page
 * Market Vendor Management System
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_check.php';

$pageTitle = 'Search Results';
$query = isset($_GET['q']) ? trim($_GET['q']) : '';

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';

$vendors = []; $stalls = []; $allocations = []; $payments = [];

if (!empty($query)) {
    $pdo = getDbConnection();
    $search = "%$query%";

    // Search vendors
    $stmt = $pdo->prepare("SELECT vendor_id, full_name, phone, business_type, business_name, status FROM vendors 
                            WHERE full_name LIKE :s1 OR phone LIKE :s2 OR business_name LIKE :s3 OR national_id LIKE :s4 OR business_type LIKE :s5 LIMIT 10");
    $stmt->execute([':s1' => $search, ':s2' => $search, ':s3' => $search, ':s4' => $search, ':s5' => $search]);
    $vendors = $stmt->fetchAll();

    // Search stalls
    $stmt = $pdo->prepare("SELECT stall_id, stall_number, location, section, status FROM stalls WHERE stall_number LIKE :s1 OR location LIKE :s2 OR section LIKE :s3 LIMIT 10");
    $stmt->execute([':s1' => $search, ':s2' => $search, ':s3' => $search]);
    $stalls = $stmt->fetchAll();

    // Search allocations
    $stmt = $pdo->prepare("SELECT a.allocation_id, v.full_name as vendor_name, s.stall_number, a.status 
                            FROM allocations a JOIN vendors v ON a.vendor_id = v.vendor_id JOIN stalls s ON a.stall_id = s.stall_id 
                            WHERE v.full_name LIKE :s1 OR s.stall_number LIKE :s2 LIMIT 10");
    $stmt->execute([':s1' => $search, ':s2' => $search]);
    $allocations = $stmt->fetchAll();

    // Search payments
    $stmt = $pdo->prepare("SELECT p.payment_id, p.receipt_number, v.full_name as vendor_name, p.amount, p.payment_date, p.payment_method 
                            FROM payments p JOIN vendors v ON p.vendor_id = v.vendor_id 
                            WHERE v.full_name LIKE :s1 OR p.receipt_number LIKE :s2 OR p.transaction_ref LIKE :s3 LIMIT 10");
    $stmt->execute([':s1' => $search, ':s2' => $search, ':s3' => $search]);
    $payments = $stmt->fetchAll();
}

$totalResults = count($vendors) + count($stalls) + count($allocations) + count($payments);
?>

<div class="container-fluid px-4 py-3">
    <div class="mb-4">
        <form method="GET" action="">
            <div class="input-group input-group-lg">
                <input type="text" class="form-control" name="q" value="<?php echo htmlspecialchars($query); ?>" placeholder="Search vendors, stalls, payments..." autofocus>
                <button class="btn btn-primary" type="submit"><i class="bi bi-search me-1"></i>Search</button>
                <?php if (!empty($query)): ?>
                <a href="<?php echo BASE_URL; ?>/search.php" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <?php if (!empty($query)): ?>
    <div class="mb-3">
        <p class="text-muted small mb-0">
            <i class="bi bi-info-circle me-1"></i>
            <?php echo $totalResults; ?> result<?php echo $totalResults !== 1 ? 's' : ''; ?> found for "<strong><?php echo htmlspecialchars($query); ?></strong>"
        </p>
    </div>

    <div class="row g-3">
        <!-- Vendors -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0 py-2 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0"><i class="bi bi-people me-2 text-primary"></i>Vendors (<?php echo count($vendors); ?>)</h6>
                    <a href="<?php echo BASE_URL; ?>/vendors/index.php?search=<?php echo urlencode($query); ?>" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($vendors)): ?>
                    <p class="text-muted small p-3 mb-0">No vendors found</p>
                    <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($vendors as $v): ?>
                        <a href="<?php echo BASE_URL; ?>/vendors/view.php?id=<?php echo $v['vendor_id']; ?>" class="list-group-item list-group-item-action py-2">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <span class="fw-semibold small"><?php echo htmlspecialchars($v['full_name']); ?></span>
                                    <small class="text-muted d-block"><?php echo htmlspecialchars($v['business_type']); ?> | <?php echo htmlspecialchars($v['phone']); ?></small>
                                </div>
                                <div><?php echo getStatusBadge($v['status']); ?></div>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Stalls -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0 py-2 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0"><i class="bi bi-building me-2 text-success"></i>Stalls (<?php echo count($stalls); ?>)</h6>
                    <a href="<?php echo BASE_URL; ?>/stalls/index.php?search=<?php echo urlencode($query); ?>" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($stalls)): ?>
                    <p class="text-muted small p-3 mb-0">No stalls found</p>
                    <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($stalls as $s): ?>
                        <a href="<?php echo BASE_URL; ?>/stalls/view.php?id=<?php echo $s['stall_id']; ?>" class="list-group-item list-group-item-action py-2">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <span class="fw-bold small"><?php echo htmlspecialchars($s['stall_number']); ?></span>
                                    <small class="text-muted d-block"><?php echo htmlspecialchars($s['location']); ?> | <?php echo htmlspecialchars($s['section'] ?? ''); ?></small>
                                </div>
                                <div><?php echo getStatusBadge($s['status']); ?></div>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Allocations -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0 py-2 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0"><i class="bi bi-diagram-3 me-2 text-warning"></i>Allocations (<?php echo count($allocations); ?>)</h6>
                    <a href="<?php echo BASE_URL; ?>/allocations/index.php?search=<?php echo urlencode($query); ?>" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($allocations)): ?>
                    <p class="text-muted small p-3 mb-0">No allocations found</p>
                    <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($allocations as $a): ?>
                        <a href="<?php echo BASE_URL; ?>/allocations/view.php?id=<?php echo $a['allocation_id']; ?>" class="list-group-item list-group-item-action py-2">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <span class="fw-semibold small"><?php echo htmlspecialchars($a['vendor_name']); ?></span>
                                    <small class="text-muted d-block">Stall: <?php echo htmlspecialchars($a['stall_number']); ?></small>
                                </div>
                                <div><?php echo getStatusBadge($a['status']); ?></div>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Payments -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0 py-2 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0"><i class="bi bi-cash-coin me-2 text-info"></i>Payments (<?php echo count($payments); ?>)</h6>
                    <a href="<?php echo BASE_URL; ?>/payments/index.php?search=<?php echo urlencode($query); ?>" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($payments)): ?>
                    <p class="text-muted small p-3 mb-0">No payments found</p>
                    <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($payments as $p): ?>
                        <a href="<?php echo BASE_URL; ?>/payments/receipt.php?id=<?php echo $p['payment_id']; ?>" class="list-group-item list-group-item-action py-2">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <span class="fw-semibold small"><?php echo htmlspecialchars($p['vendor_name']); ?></span>
                                    <small class="text-muted d-block"><?php echo htmlspecialchars($p['receipt_number']); ?> - <?php echo formatCurrency($p['amount']); ?></small>
                                </div>
                                <small class="text-muted"><?php echo formatDate($p['payment_date']); ?></small>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php elseif (!isset($_GET['q']) || $query === ''): ?>
    <div class="text-center py-5">
        <i class="bi bi-search display-1 text-muted"></i>
        <h5 class="mt-3 text-muted">Search the system</h5>
        <p class="text-muted small">Search for vendors by name, phone, or national ID. Search for stalls, payments, and allocations.</p>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
