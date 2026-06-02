<?php
/**
 * 403 Forbidden Error Page
 * Market Vendor Management System
 */
require_once __DIR__ . '/../config/app.php';
$pageTitle = '403 Forbidden';
$hideSidebar = true;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - 403 Forbidden</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?php echo BASE_URL; ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-card text-center">
            <div class="login-header">
                <div class="login-logo mx-auto">
                    <i class="bi bi-shield-exclamation"></i>
                </div>
                <h3 class="mb-1 fw-bold">403 - Access Denied</h3>
                <p class="mb-0 small opacity-75">You don't have permission to access this resource</p>
            </div>
            <div class="login-body">
                <div class="py-4">
                    <i class="bi bi-lock-fill text-danger" style="font-size: 64px;"></i>
                    <p class="text-muted mt-3">Sorry, you are not authorized to view this page. Please contact an administrator if you believe this is an error.</p>
                    <div class="d-flex justify-content-center gap-2 mt-4">
                        <a href="<?php echo BASE_URL; ?>/dashboard.php" class="btn btn-primary">
                            <i class="bi bi-speedometer2 me-1"></i> Go to Dashboard
                        </a>
                        <a href="<?php echo BASE_URL; ?>/auth/login.php" class="btn btn-outline-secondary">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Login
                        </a>
                    </div>
                </div>
            </div>
            <div class="login-footer">
                <p class="small text-muted mb-0">&copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?> | <?php echo MARKET_LOCATION; ?></p>
            </div>
        </div>
    </div>
</body>
</html>
