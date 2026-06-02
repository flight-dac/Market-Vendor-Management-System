<?php
/**
 * PDF Export Handler
 * Market Vendor Management System
 * Uses HTML-to-PDF rendering approach
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$type = isset($_GET['type']) ? $_GET['type'] : 'vendors';

$pdo = getDbConnection();

ob_start();
?>
<html>
<head>
<meta charset="utf-8">
<style>
    body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 12px; }
    h2 { color: #2E7D32; text-align: center; margin-bottom: 5px; }
    .subtitle { text-align: center; color: #666; font-size: 11px; margin-bottom: 20px; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
    th { background-color: #2E7D32; color: white; padding: 8px 6px; font-size: 10px; text-align: left; }
    td { padding: 6px; border-bottom: 1px solid #ddd; font-size: 10px; }
    tr:nth-child(even) { background-color: #f9f9f9; }
    .footer { text-align: center; font-size: 10px; color: #999; margin-top: 30px; border-top: 1px solid #ddd; padding-top: 10px; }
    .summary { margin-bottom: 15px; }
    .summary span { font-weight: bold; }
</style>
</head>
<body>
<h2><?php echo MARKET_NAME; ?></h2>
<div class="subtitle"><?php echo ucfirst($type); ?> Report - Generated <?php echo date('d M Y'); ?></div>

<?php switch ($type):
    case 'vendors': ?>
    <div class="summary">Total Vendors: <span><?php echo getCount('vendors'); ?></span></div>
    <table>
        <tr><th>#</th><th>Name</th><th>Phone</th><th>National ID</th><th>Business</th><th>Status</th><th>Registered</th></tr>
        <?php $stmt = $pdo->query("SELECT * FROM vendors ORDER BY full_name"); $i=1; while ($r = $stmt->fetch()): ?>
        <tr><td><?php echo $i++; ?></td><td><?php echo htmlspecialchars($r['full_name']); ?></td><td><?php echo htmlspecialchars($r['phone']); ?></td><td><?php echo htmlspecialchars($r['national_id']); ?></td><td><?php echo htmlspecialchars($r['business_type']); ?></td><td><?php echo $r['status']; ?></td><td><?php echo $r['registration_date']; ?></td></tr>
        <?php endwhile; ?>
    </table>
    <?php break; ?>

    <?php case 'payments': ?>
    <div class="summary">Total Payments: <span><?php echo getCount('payments'); ?></span> | Total: <span><?php echo formatCurrency(getSum('payments', 'amount')); ?></span></div>
    <table>
        <tr><th>#</th><th>Receipt</th><th>Vendor</th><th>Amount</th><th>Month</th><th>Method</th><th>Date</th></tr>
        <?php $stmt = $pdo->query("SELECT p.*, v.full_name FROM payments p JOIN vendors v ON p.vendor_id = v.vendor_id ORDER BY p.payment_date DESC LIMIT 100"); $i=1; while ($r = $stmt->fetch()): ?>
        <tr><td><?php echo $i++; ?></td><td><?php echo htmlspecialchars($r['receipt_number']); ?></td><td><?php echo htmlspecialchars($r['full_name']); ?></td><td><?php echo number_format($r['amount']); ?></td><td><?php echo $r['payment_month']; ?></td><td><?php echo $r['payment_method']; ?></td><td><?php echo $r['payment_date']; ?></td></tr>
        <?php endwhile; ?>
    </table>
    <?php break; ?>

    <?php case 'stalls': ?>
    <div class="summary">Total Stalls: <span><?php echo getCount('stalls'); ?></span></div>
    <table>
        <tr><th>#</th><th>Stall #</th><th>Location</th><th>Section</th><th>Size</th><th>Fee</th><th>Status</th></tr>
        <?php $stmt = $pdo->query("SELECT * FROM stalls ORDER BY stall_number"); $i=1; while ($r = $stmt->fetch()): ?>
        <tr><td><?php echo $i++; ?></td><td><?php echo htmlspecialchars($r['stall_number']); ?></td><td><?php echo htmlspecialchars($r['location']); ?></td><td><?php echo htmlspecialchars($r['section'] ?? ''); ?></td><td><?php echo $r['size_sqm']; ?> sqm</td><td><?php echo number_format($r['monthly_fee']); ?> RWF</td><td><?php echo $r['status']; ?></td></tr>
        <?php endwhile; ?>
    </table>
    <?php break; ?>

    <?php case 'allocations': ?>
    <div class="summary">Active Allocations: <span><?php echo getCount('allocations', "status = 'Active'"); ?></span></div>
    <table>
        <tr><th>#</th><th>Vendor</th><th>Stall</th><th>Fee</th><th>Start</th><th>End</th><th>Status</th></tr>
        <?php $stmt = $pdo->query("SELECT a.*, v.full_name, s.stall_number, s.monthly_fee FROM allocations a JOIN vendors v ON a.vendor_id = v.vendor_id JOIN stalls s ON a.stall_id = s.stall_id ORDER BY a.created_at DESC LIMIT 100"); $i=1; while ($r = $stmt->fetch()): ?>
        <tr><td><?php echo $i++; ?></td><td><?php echo htmlspecialchars($r['full_name']); ?></td><td><?php echo htmlspecialchars($r['stall_number']); ?></td><td><?php echo number_format($r['monthly_fee']); ?> RWF</td><td><?php echo $r['start_date']; ?></td><td><?php echo $r['end_date'] ?? '-'; ?></td><td><?php echo $r['status']; ?></td></tr>
        <?php endwhile; ?>
    </table>
    <?php break; ?>
<?php endswitch; ?>

<div class="footer">
    <?php echo APP_NAME; ?> v<?php echo APP_VERSION; ?> | <?php echo MARKET_LOCATION; ?> | Generated by: <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'System'); ?>
</div>
</body>
</html>
<?php
$html = ob_get_clean();

// Use HTML to serve as printable PDF
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    @media print { body { margin: 0; padding: 15px; } }
    body { font-family: Arial, sans-serif; font-size: 12px; padding: 20px; }
    h2 { color: #2E7D32; text-align: center; margin-bottom: 5px; }
    .subtitle { text-align: center; color: #666; font-size: 11px; margin-bottom: 20px; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
    th { background-color: #2E7D32; color: white; padding: 8px 6px; font-size: 10px; text-align: left; }
    td { padding: 6px; border-bottom: 1px solid #ddd; font-size: 10px; }
    tr:nth-child(even) { background-color: #f9f9f9; }
    .footer { text-align: center; font-size: 10px; color: #999; margin-top: 30px; border-top: 1px solid #ddd; padding-top: 10px; }
    .summary { margin-bottom: 15px; font-size: 11px; }
    .summary span { font-weight: bold; color: #2E7D32; }
</style>
</head>
<body onload="window.print()">
<?php echo $html; ?>
<p style="text-align:center;margin-top:20px;">
    <a href="javascript:window.close()" style="color:#666;font-size:11px;">Close this window</a>
</p>
</body>
</html>
