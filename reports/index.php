<?php
/**
 * Reports Dashboard Page
 * Market Vendor Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$pageTitle = 'Reports';

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';

$pdo = getDbConnection();

// Summary stats
$totalVendors = getCount('vendors');
$totalStalls = getCount('stalls');
$totalPayments = getSum('payments', 'amount');
$totalAllocations = getCount('allocations', "status = 'Active'");
$monthlyPayments = getSum('payments', 'amount', "payment_month = :m", [':m' => date('Y-m')]);
?>

<div class="container-fluid px-4 py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-0">Reports</h4>
            <p class="text-muted small mb-0">Generate and export reports</p>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm text-center h-100">
                <div class="card-body py-3">
                    <i class="bi bi-people fs-1 text-primary mb-2"></i>
                    <h5 class="fw-bold mb-0"><?php echo number_format($totalVendors); ?></h5>
                    <small class="text-muted">Total Vendors</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm text-center h-100">
                <div class="card-body py-3">
                    <i class="bi bi-building fs-1 text-success mb-2"></i>
                    <h5 class="fw-bold mb-0"><?php echo number_format($totalStalls); ?></h5>
                    <small class="text-muted">Total Stalls</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm text-center h-100">
                <div class="card-body py-3">
                    <i class="bi bi-cash-coin fs-1 text-warning mb-2"></i>
                    <h5 class="fw-bold mb-0"><?php echo formatCurrency($totalPayments); ?></h5>
                    <small class="text-muted">Total Revenue</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm text-center h-100">
                <div class="card-body py-3">
                    <i class="bi bi-diagram-3 fs-1 text-accent mb-2"></i>
                    <h5 class="fw-bold mb-0"><?php echo number_format($totalAllocations); ?></h5>
                    <small class="text-muted">Active Allocations</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Report Cards -->
    <div class="row g-3">
        <div class="col-xl-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center mb-3">
                        <div class="report-icon bg-primary-soft p-3 rounded-3 me-3">
                            <i class="bi bi-people fs-3 text-primary"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-1">Vendors Report</h5>
                            <p class="text-muted small mb-0">Detailed list of all registered vendors</p>
                        </div>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="<?php echo BASE_URL; ?>/reports/vendors.php" class="btn btn-outline-primary btn-sm"><i class="bi bi-eye me-1"></i>View Report</a>
                        <a href="<?php echo BASE_URL; ?>/reports/export_excel.php?type=vendors" class="btn btn-outline-success btn-sm"><i class="bi bi-file-earmark-excel me-1"></i>Excel</a>
                        <a href="<?php echo BASE_URL; ?>/reports/export_csv.php?type=vendors" class="btn btn-outline-info btn-sm"><i class="bi bi-filetype-csv me-1"></i>CSV</a>
                        <a href="<?php echo BASE_URL; ?>/reports/export_pdf.php?type=vendors" class="btn btn-outline-danger btn-sm"><i class="bi bi-file-earmark-pdf me-1"></i>PDF</a>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center mb-3">
                        <div class="report-icon bg-success-soft p-3 rounded-3 me-3">
                            <i class="bi bi-cash-coin fs-3 text-success"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-1">Payments Report</h5>
                            <p class="text-muted small mb-0">Payment records and revenue analysis</p>
                        </div>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="<?php echo BASE_URL; ?>/reports/payments.php" class="btn btn-outline-primary btn-sm"><i class="bi bi-eye me-1"></i>View Report</a>
                        <a href="<?php echo BASE_URL; ?>/reports/export_excel.php?type=payments" class="btn btn-outline-success btn-sm"><i class="bi bi-file-earmark-excel me-1"></i>Excel</a>
                        <a href="<?php echo BASE_URL; ?>/reports/export_csv.php?type=payments" class="btn btn-outline-info btn-sm"><i class="bi bi-filetype-csv me-1"></i>CSV</a>
                        <a href="<?php echo BASE_URL; ?>/reports/export_pdf.php?type=payments" class="btn btn-outline-danger btn-sm"><i class="bi bi-file-earmark-pdf me-1"></i>PDF</a>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center mb-3">
                        <div class="report-icon bg-warning-soft p-3 rounded-3 me-3">
                            <i class="bi bi-building fs-3 text-warning"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-1">Stalls Report</h5>
                            <p class="text-muted small mb-0">Stall utilization and availability status</p>
                        </div>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="<?php echo BASE_URL; ?>/reports/stalls.php" class="btn btn-outline-primary btn-sm"><i class="bi bi-eye me-1"></i>View Report</a>
                        <a href="<?php echo BASE_URL; ?>/reports/export_excel.php?type=stalls" class="btn btn-outline-success btn-sm"><i class="bi bi-file-earmark-excel me-1"></i>Excel</a>
                        <a href="<?php echo BASE_URL; ?>/reports/export_csv.php?type=stalls" class="btn btn-outline-info btn-sm"><i class="bi bi-filetype-csv me-1"></i>CSV</a>
                        <a href="<?php echo BASE_URL; ?>/reports/export_pdf.php?type=stalls" class="btn btn-outline-danger btn-sm"><i class="bi bi-file-earmark-pdf me-1"></i>PDF</a>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center mb-3">
                        <div class="report-icon bg-accent-soft p-3 rounded-3 me-3">
                            <i class="bi bi-diagram-3 fs-3 text-accent"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-1">Allocations Report</h5>
                            <p class="text-muted small mb-0">Vendor-stall assignments and history</p>
                        </div>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="<?php echo BASE_URL; ?>/reports/allocations.php" class="btn btn-outline-primary btn-sm"><i class="bi bi-eye me-1"></i>View Report</a>
                        <a href="<?php echo BASE_URL; ?>/reports/export_excel.php?type=allocations" class="btn btn-outline-success btn-sm"><i class="bi bi-file-earmark-excel me-1"></i>Excel</a>
                        <a href="<?php echo BASE_URL; ?>/reports/export_csv.php?type=allocations" class="btn btn-outline-info btn-sm"><i class="bi bi-filetype-csv me-1"></i>CSV</a>
                        <a href="<?php echo BASE_URL; ?>/reports/export_pdf.php?type=allocations" class="btn btn-outline-danger btn-sm"><i class="bi bi-file-earmark-pdf me-1"></i>PDF</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Monthly Revenue Card -->
    <div class="card border-0 shadow-sm mt-3">
        <div class="card-body p-4">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="fw-bold mb-1"><i class="bi bi-graph-up-arrow me-2 text-success"></i>Current Month Revenue</h6>
                    <p class="text-muted small mb-0">Total payments collected in <?php echo date('F Y'); ?></p>
                </div>
                <div class="text-end">
                    <h3 class="fw-bold text-success mb-0"><?php echo formatCurrency($monthlyPayments); ?></h3>
                    <small class="text-muted">Revenue this month</small>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
