<?php
/**
 * CSV Export Handler
 * Market Vendor Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$type = isset($_GET['type']) ? $_GET['type'] : 'vendors';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $type . '_report_' . date('Ymd') . '.csv"');

$output = fopen('php://output', 'w');
fputs($output, "\xEF\xBB\xBF"); // UTF-8 BOM

$pdo = getDbConnection();

switch ($type) {
    case 'vendors':
        fputcsv($output, ['#', 'Full Name', 'Phone', 'Email', 'National ID', 'Business Type', 'Business Name', 'Address', 'Status', 'Registration Date']);
        $stmt = $pdo->query("SELECT * FROM vendors ORDER BY full_name");
        $i = 1;
        while ($r = $stmt->fetch()) {
            fputcsv($output, [$i, $r['full_name'], $r['phone'], $r['email'] ?? '', $r['national_id'], $r['business_type'], $r['business_name'] ?? '', $r['address'] ?? '', $r['status'], $r['registration_date']]);
            $i++;
        }
        break;

    case 'payments':
        fputcsv($output, ['#', 'Receipt', 'Vendor', 'Amount', 'Month', 'Method', 'Reference', 'Date']);
        $stmt = $pdo->query("SELECT p.*, v.full_name FROM payments p JOIN vendors v ON p.vendor_id = v.vendor_id ORDER BY p.payment_date DESC");
        $i = 1;
        while ($r = $stmt->fetch()) {
            fputcsv($output, [$i, $r['receipt_number'], $r['full_name'], $r['amount'], $r['payment_month'], $r['payment_method'], $r['transaction_ref'] ?? '', $r['payment_date']]);
            $i++;
        }
        break;

    case 'stalls':
        fputcsv($output, ['#', 'Stall #', 'Location', 'Section', 'Size (sqm)', 'Monthly Fee', 'Status']);
        $stmt = $pdo->query("SELECT * FROM stalls ORDER BY stall_number");
        $i = 1;
        while ($r = $stmt->fetch()) {
            fputcsv($output, [$i, $r['stall_number'], $r['location'], $r['section'] ?? '', $r['size_sqm'], $r['monthly_fee'], $r['status']]);
            $i++;
        }
        break;

    case 'allocations':
        fputcsv($output, ['#', 'Vendor', 'Stall', 'Location', 'Fee', 'Start', 'End', 'Status']);
        $stmt = $pdo->query("SELECT a.*, v.full_name, s.stall_number, s.location, s.monthly_fee FROM allocations a JOIN vendors v ON a.vendor_id = v.vendor_id JOIN stalls s ON a.stall_id = s.stall_id ORDER BY a.created_at DESC");
        $i = 1;
        while ($r = $stmt->fetch()) {
            fputcsv($output, [$i, $r['full_name'], $r['stall_number'], $r['location'], $r['monthly_fee'], $r['start_date'], $r['end_date'] ?? '', $r['status']]);
            $i++;
        }
        break;
}

fclose($output);
