<?php
/**
 * PHP Built-in Server Router
 * Market Vendor Management System
 *
 * Usage (from project root):
 *   php -S 127.0.0.1:8000 server.php
 *
 * This router serves:
 *   1. Existing files from the project root (standalone PHP pages, assets, etc.)
 *   2. Existing files from public/ (Laravel public assets)
 *   3. Everything else -> Laravel's public/index.php
 *
 * Note: Do NOT use with `php artisan serve` (which serves from public/).
 * Use `php -S` with this router file instead.
 */

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// ── Block access to sensitive directories ────────────────────────────
// These are protected by .htaccess in Apache; we must protect them here too.
$sensitivePrefixes = ['/config/', '/includes/', '/database/', '/storage/', '/vendor/', '/.env', '/composer.', '/artisan'];
foreach ($sensitivePrefixes as $prefix) {
    if (str_starts_with($uri, $prefix)) {
        http_response_code(403);
        header('Content-Type: text/plain');
        echo '403 Forbidden';
        return true;
    }
}

// ── 1. Serve files from the project root ──────────────────────────────
// This handles standalone PHP pages (dashboard.php, auth/login.php, vendors/index.php, etc.)
// and asset files (assets/css/style.css, assets/js/main.js, etc.)
$rootFile = __DIR__ . str_replace('/', DIRECTORY_SEPARATOR, $uri);
if ($uri !== '/' && file_exists($rootFile) && !is_dir($rootFile)) {
    // Let PHP's built-in server serve the file directly
    return false;
}

// ── 2. Serve files from public/ ───────────────────────────────────────
// This handles Laravel public assets (favicon.ico, .htaccess, etc.)
$publicFile = __DIR__ . DIRECTORY_SEPARATOR . 'public' . str_replace('/', DIRECTORY_SEPARATOR, $uri);
if ($uri !== '/' && file_exists($publicFile) && !is_dir($publicFile)) {
    // Let PHP's built-in server serve the file directly
    return false;
}

// ── 3. Route everything else to Laravel ───────────────────────────────
// This lets Laravel handle its routes (/auth/login, /api/..., etc.)
require __DIR__ . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'index.php';
