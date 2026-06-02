<?php
/**
 * 500 Internal Server Error Page
 * Market Vendor Management System
 */
require_once __DIR__ . '/../config/app.php';
$pageTitle = '500 Server Error';
$hideSidebar = true;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - 500 Server Error</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?php echo BASE_URL; ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-card text-center">
            <div class="login-header">
                <div class="login-logo mx-auto">
                    <i class="bi bi-exclamation-triangle"></i>
                </div>
                <h3 class="mb-1 fw-bold">500 - Server Error</h3>
                <p class="mb-0 small opacity-75">Something went wrong on our end</p>
            </div>
            <div class="login-body">
                <div class="py-4">
                    <i class="bi bi-gear-fill text-danger" style="font-size: 64px;"></i>
                    <p class="text-muted mt-3">An internal server error occurred. Our team has been notified. Please try again later or contact the system administrator.</p>
                    <div class="d-flex justify-content-center gap-2 mt-4">
                        <a href="<?php echo BASE_URL; ?>/dashboard.php" class="btn btn-primary">
                            <i class="bi bi-speedometer2 me-1"></i> Go to Dashboard
                        </a>
                        <a href="javascript:location.reload()" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-clockwise me-1"></i> Refresh Page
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
