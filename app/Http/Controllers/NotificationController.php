<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function count()
    {
        return response()->json([
            'count' => Notification::unreadCount(),
        ]);
    }

    public function list()
    {
        $notifications = Notification::recent(10)->get()->map(function ($n) {
            $iconMap = [
                'payment_overdue' => 'bi-exclamation-triangle text-danger',
                'allocation_expiring' => 'bi-clock text-warning',
                'new_vendor' => 'bi-person-plus text-success',
                'system' => 'bi-gear text-info',
            ];

            $n->icon = $iconMap[$n->type] ?? 'bi-bell text-secondary';
            $n->time_ago = $n->created_at ? $n->created_at->diffForHumans() : '';
            return $n;
        });

        return response()->json($notifications);
    }

    public function markAllRead()
    {
        Notification::markAllAsRead();
        return response()->json(['success' => true]);
    }
}
