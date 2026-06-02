<?php

namespace App\Services;

use App\Models\Vendor;
use App\Models\Stall;
use App\Models\Allocation;
use App\Models\Payment;

class ReportService
{
    public static function getDashboardStats(): array
    {
        $currentMonth = now()->format('Y-m');

        return [
            'total_vendors' => Vendor::count(),
            'active_vendors' => Vendor::where('status', 'Active')->count(),
            'total_stalls' => Stall::count(),
            'available_stalls' => Stall::where('status', 'Available')->count(),
            'occupied_stalls' => Stall::where('status', 'Occupied')->count(),
            'active_allocations' => Allocation::where('status', 'Active')->count(),
            'monthly_payments' => (float) Payment::where('payment_month', $currentMonth)->sum('amount'),
            'total_payments' => (float) Payment::sum('amount'),
        ];
    }

    public static function getPaymentTrends(int $months = 6): array
    {
        return Payment::where('payment_date', '>=', now()->subMonths($months))
            ->selectRaw('payment_month, SUM(amount) as total')
            ->groupBy('payment_month')
            ->orderBy('payment_month')
            ->get()
            ->toArray();
    }

    public static function getVendorTrends(int $months = 6): array
    {
        return Vendor::where('registration_date', '>=', now()->subMonths($months))
            ->selectRaw("DATE_FORMAT(registration_date, '%Y-%m') as month, COUNT(*) as total")
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->toArray();
    }

    public static function getStallDistribution(): array
    {
        return Stall::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->get()
            ->toArray();
    }

    public static function getOverdueVendors(): array
    {
        $currentMonth = now()->format('Y-m');

        return Vendor::whereHas('allocations', function ($q) {
            $q->where('status', 'Active');
        })->whereDoesntHave('payments', function ($q) use ($currentMonth) {
            $q->where('payment_month', $currentMonth);
        })->with(['activeAllocation.stall'])->get()->toArray();
    }

    public static function getRecentAllocations(int $limit = 5): array
    {
        return Allocation::with(['vendor', 'stall'])
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    public static function getRecentPayments(int $limit = 5): array
    {
        return Payment::with('vendor')
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get()
            ->toArray();
    }
}
