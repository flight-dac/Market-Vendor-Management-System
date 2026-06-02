<?php

namespace App\Http\Controllers;

use App\Models\Allocation;
use App\Models\Vendor;
use App\Models\Stall;
use App\Models\Payment;
use App\Models\AuditLog;
use App\Services\NotificationService;
use App\Services\ReportService;

class DashboardController extends Controller
{
    public function index()
    {
        // Auto-generate notifications check
        $notificationCheckInterval = 300;
        $lastCheck = session('last_notification_check', 0);
        if ((time() - $lastCheck) > $notificationCheckInterval) {
            NotificationService::autoGenerate();
            session(['last_notification_check' => time()]);
        }

        $stats = ReportService::getDashboardStats();
        $recentAllocations = ReportService::getRecentAllocations();
        $recentPayments = ReportService::getRecentPayments();
        $recentActivities = AuditLog::with('user')
            ->orderBy('created_at', 'desc')
            ->limit(7)
            ->get();
        $paymentTrends = ReportService::getPaymentTrends();
        $vendorTrends = ReportService::getVendorTrends();
        $stallDistribution = ReportService::getStallDistribution();
        $overdueVendors = ReportService::getOverdueVendors();

        $chartData = [
            'paymentTrends' => [
                'labels' => array_map(fn($t) => date('M Y', strtotime($t['payment_month'] . '-01')), $paymentTrends),
                'data' => array_map(fn($t) => (float) $t['total'], $paymentTrends),
            ],
            'vendorTrends' => [
                'labels' => array_map(fn($t) => date('M Y', strtotime($t['month'] . '-01')), $vendorTrends),
                'data' => array_map(fn($t) => (int) $t['total'], $vendorTrends),
            ],
            'stallDistribution' => [
                'labels' => array_map(fn($s) => $s['status'], $stallDistribution),
                'data' => array_map(fn($s) => (int) $s['total'], $stallDistribution),
                'colors' => [
                    'Available' => '#2E7D32',
                    'Occupied' => '#FF9800',
                    'Under Maintenance' => '#F44336',
                    'Reserved' => '#6A1B9A',
                ],
            ],
        ];

        // Since we're using standalone PHP pages, redirect to the dashboard page
        return redirect('/market-management-system/dashboard.php');
    }
}
