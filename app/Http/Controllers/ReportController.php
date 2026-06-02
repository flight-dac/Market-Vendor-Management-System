<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Vendor;
use App\Models\Stall;
use App\Models\Allocation;
use App\Models\Payment;
use App\Services\ReportService;

class ReportController extends Controller
{
    public function index()
    {
        $stats = ReportService::getDashboardStats();
        $months = Payment::select('payment_month')
            ->distinct()
            ->orderBy('payment_month', 'desc')
            ->get();
        $businessTypes = Vendor::select('business_type')
            ->distinct()
            ->orderBy('business_type')
            ->get();
        $locations = Stall::select('location')
            ->distinct()
            ->orderBy('location')
            ->get();
        $methods = Payment::select('payment_method')
            ->distinct()
            ->get();

        return redirect('/market-management-system/reports/index.php');
    }

    public function vendors(Request $request)
    {
        return redirect('/market-management-system/reports/vendors.php?' . http_build_query($request->query()));
    }

    public function payments(Request $request)
    {
        return redirect('/market-management-system/reports/payments.php?' . http_build_query($request->query()));
    }

    public function stalls(Request $request)
    {
        return redirect('/market-management-system/reports/stalls.php?' . http_build_query($request->query()));
    }

    public function allocations(Request $request)
    {
        return redirect('/market-management-system/reports/allocations.php?' . http_build_query($request->query()));
    }

    public function exportCsv(Request $request)
    {
        $type = $request->get('type', 'vendors');
        return redirect('/market-management-system/reports/export_csv.php?' . http_build_query($request->query()));
    }

    public function exportExcel(Request $request)
    {
        $type = $request->get('type', 'vendors');
        return redirect('/market-management-system/reports/export_excel.php?' . http_build_query($request->query()));
    }

    public function exportPdf(Request $request)
    {
        $type = $request->get('type', 'vendors');
        return redirect('/market-management-system/reports/export_pdf.php?' . http_build_query($request->query()));
    }
}
