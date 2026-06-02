<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Vendor;
use App\Models\Allocation;
use Illuminate\Support\Facades\DB;

class NotificationService
{
    public static function create(string $type, string $title, string $message, ?string $module = null, ?int $relatedId = null): void
    {
        try {
            Notification::create([
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'related_module' => $module,
                'related_id' => $relatedId,
            ]);
        } catch (\Exception $e) {
            // Silently fail
        }
    }

    public static function autoGenerate(): void
    {
        try {
            $currentMonth = now()->format('Y-m');

            // 1. Overdue payments - vendors with active allocations who haven't paid this month
            $overdueVendors = Vendor::whereHas('allocations', function ($q) {
                $q->where('status', 'Active');
            })->whereDoesntHave('payments', function ($q) use ($currentMonth) {
                $q->where('payment_month', $currentMonth);
            })->with(['activeAllocation.stall'])->get();

            foreach ($overdueVendors as $vendor) {
                if ($vendor->activeAllocation && $vendor->activeAllocation->stall) {
                    $alreadyNotified = Notification::where('type', 'payment_overdue')
                        ->where('related_id', $vendor->vendor_id)
                        ->where('created_at', '>=', now()->subMonth())
                        ->exists();

                    if (!$alreadyNotified) {
                        self::create(
                            'payment_overdue',
                            'Payment Overdue - ' . $vendor->full_name,
                            "{$vendor->full_name} has an overdue payment of " .
                                number_format($vendor->activeAllocation->stall->monthly_fee, 0) .
                                " RWF for stall {$vendor->activeAllocation->stall->stall_number}.",
                            'payments',
                            $vendor->vendor_id
                        );
                    }
                }
            }

            // 2. Expiring allocations - allocations ending within 30 days
            $expiringAllocations = Allocation::with(['vendor', 'stall'])
                ->where('status', 'Active')
                ->whereNotNull('end_date')
                ->whereBetween('end_date', [now()->startOfDay(), now()->addDays(30)->endOfDay()])
                ->get();

            foreach ($expiringAllocations as $allocation) {
                $alreadyNotified = Notification::where('type', 'allocation_expiring')
                    ->where('related_id', $allocation->allocation_id)
                    ->where('created_at', '>=', now()->subWeek())
                    ->exists();

                if (!$alreadyNotified) {
                    $daysLeft = now()->diffInDays($allocation->end_date);
                    self::create(
                        'allocation_expiring',
                        'Allocation Expiring - ' . $allocation->vendor->full_name,
                        "{$allocation->vendor->full_name}'s stall {$allocation->stall->stall_number} " .
                            "allocation expires in {$daysLeft} days ({$allocation->end_date->format('Y-m-d')}).",
                        'allocations',
                        $allocation->allocation_id
                    );
                }
            }

            // 3. New vendors registered in the last 24 hours
            $newVendors = Vendor::where('created_at', '>=', now()->subDay())->get();

            foreach ($newVendors as $vendor) {
                $alreadyNotified = Notification::where('type', 'new_vendor')
                    ->where('related_id', $vendor->vendor_id)
                    ->exists();

                if (!$alreadyNotified) {
                    self::create(
                        'new_vendor',
                        'New Vendor Registered',
                        "{$vendor->full_name} has been registered as a new {$vendor->business_type} vendor.",
                        'vendors',
                        $vendor->vendor_id
                    );
                }
            }
        } catch (\Exception $e) {
            // Silently fail
        }
    }

    public static function unreadCount(): int
    {
        return Notification::unread()->count();
    }

    public static function getRecent(int $limit = 5): array
    {
        return Notification::recent($limit)->get()->toArray();
    }

    public static function markAllAsRead(): void
    {
        Notification::markAllAsRead();
    }
}
