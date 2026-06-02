<?php
/**
 * Excel Export Handler
 * Market Vendor Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$type = isset($_GET['type']) ? $_GET['type'] : 'vendors';

header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $type . '_report_' . date('Ymd') . '.xls"');
header('Cache-Control: max-age=0');

$pdo = getDbConnection();

echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
echo '<head><meta charset="UTF-8"><!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet><x:Name>Sheet1</x:Name></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]--></head>';
echo '<body><table border="1">';

switch ($type) {
    case 'vendors':
        echo '<tr><th>#</th><th>Full Name</th><th>Phone</th><th>Email</th><th>National ID</th><th>Business Type</th><th>Business Name</th><th>Address</th><th>Status</th><th>Registration Date</th></tr>';
        $stmt = $pdo->query("SELECT * FROM vendors ORDER BY full_name");
        $i = 1;
        while ($r = $stmt->fetch()) {
            echo "<tr><td>$i</td><td>" . htmlspecialchars($r['full_name']) . "</td><td>" . htmlspecialchars($r['phone']) . "</td><td>" . htmlspecialchars($r['email'] ?? '') . "</td><td>" . htmlspecialchars($r['national_id']) . "</td><td>" . htmlspecialchars($r['business_type']) . "</td><td>" . htmlspecialchars($r['business_name'] ?? '') . "</td><td>" . htmlspecialchars($r['address'] ?? '') . "</td><td>" . $r['status'] . "</td><td>" . $r['registration_date'] . "</td></tr>";
            $i++;
        }
        break;

    case 'payments':
        echo '<tr><th>#</th><th>Receipt</th><th>Vendor</th><th>Amount</th><th>Month</th><th>Method</th><th>Reference</th><th>Date</th></tr>';
        $stmt = $pdo->query("SELECT p.*, v.full_name FROM payments p JOIN vendors v ON p.vendor_id = v.vendor_id ORDER BY p.payment_date DESC");
        $i = 1;
        while ($r = $stmt->fetch()) {
            echo "<tr><td>$i</td><td>" . htmlspecialchars($r['receipt_number']) . "</td><td>" . htmlspecialchars($r['full_name']) . "</td><td>" . number_format($r['amount']) . "</td><td>" . $r['payment_month'] . "</td><td>" . htmlspecialchars($r['payment_method']) . "</td><td>" . htmlspecialchars($r['transaction_ref'] ?? '') . "</td><td>" . $r['payment_date'] . "</td></tr>";
            $i++;
        }
        break;

    case 'stalls':
        echo '<tr><th>#</th><th>Stall #</th><th>Location</th><th>Section</th><th>Size (sqm)</th><th>Monthly Fee</th><th>Status</th></tr>';
        $stmt = $pdo->query("SELECT * FROM stalls ORDER BY stall_number");
        $i = 1;
        while ($r = $stmt->fetch()) {
            echo "<tr><td>$i</td><td>" . htmlspecialchars($r['stall_number']) . "</td><td>" . htmlspecialchars($r['location']) . "</td><td>" . htmlspecialchars($r['section'] ?? '') . "</td><td>" . $r['size_sqm'] . "</td><td>" . number_format($r['monthly_fee']) . "</td><td>" . $r['status'] . "</td></tr>";
            $i++;
        }
        break;

    case 'allocations':
        echo '<tr><th>#</th><th>Vendor</th><th>Stall</th><th>Location</th><th>Fee</th><th>Start</th><th>End</th><th>Status</th></tr>';
        $stmt = $pdo->query("SELECT a.*, v.full_name, s.stall_number, s.location, s.monthly_fee FROM allocations a JOIN vendors v ON a.vendor_id = v.vendor_id JOIN stalls s ON a.stall_id = s.stall_id ORDER BY a.created_at DESC");
        $i = 1;
        while ($r = $stmt->fetch()) {
            echo "<tr><td>$i</td><td>" . htmlspecialchars($r['full_name']) . "</td><td>" . htmlspecialchars($r['stall_number']) . "</td><td>" . htmlspecialchars($r['location']) . "</td><td>" . number_format($r['monthly_fee']) . "</td><td>" . $r['start_date'] . "</td><td>" . ($r['end_date'] ?? '') . "</td><td>" . $r['status'] . "</td></tr>";
            $i++;
        }
        break;
}

echo '</table></body></html>';
