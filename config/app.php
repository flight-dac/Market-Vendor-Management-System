<?php
/**
 * Application Configuration
 * Market Vendor Management System
 */

// Application name
define('APP_NAME', 'Market Vendor Management System');
define('APP_SHORT_NAME', 'MVMS');
define('APP_VERSION', '1.0.0');

// Company / Market info
define('MARKET_NAME', 'Kigali City Market');
define('MARKET_LOCATION', 'Kigali, Rwanda');
define('MARKET_CURRENCY', 'RWF');

// Paths
// When running via PHP's built-in server (php -S or php artisan serve),
// BASE_URL is empty so paths resolve relative to the document root.
// When deployed behind Apache/Nginx under a subdirectory, set BASE_URL
// to that subdirectory path (e.g., '/market-management-system').
$isBuiltinServer = php_sapi_name() === 'cli-server';
define('BASE_URL', $isBuiltinServer ? '' : (getenv('BASE_URL') ?: '/market-management-system'));
define('ASSETS_URL', BASE_URL . '/assets');
define('CSS_URL', ASSETS_URL . '/css');
define('JS_URL', ASSETS_URL . '/js');
define('IMG_URL', ASSETS_URL . '/img');

// Session configuration
define('SESSION_TIMEOUT', 3600); // 1 hour
define('SESSION_NAME', 'MVMS_SESSION');

// Pagination
define('ITEMS_PER_PAGE', 10);

// Color scheme
define('PRIMARY_COLOR', '#2E7D32');
define('SECONDARY_COLOR', '#FF9800');
define('ACCENT_COLOR', '#6A1B9A');

// Date format
define('DATE_FORMAT', 'd M Y');
define('DATETIME_FORMAT', 'd M Y H:i:s');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}
