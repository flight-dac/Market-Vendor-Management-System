<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\AuditLog;
use App\Models\Notification;
use App\Http\Requests\UpdatePasswordRequest;
use App\Services\AuditService;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function index()
    {
        $dbSize = 0;
        try {
            // Get SQLite database file size
            $dbPath = database_path('market.db');
            if (file_exists($dbPath)) {
                $dbSize = round(filesize($dbPath) / 1024, 2);
            }
        } catch (\Exception $e) {}

        $totalUsers = User::count();
        $totalLogs = AuditLog::count();
        $totalNotifs = Notification::count();

        return redirect('/market-management-system/settings.php');
    }

    public function updatePassword(UpdatePasswordRequest $request)
    {
        $user = auth()->user();

        if (!\Hash::check($request->current_password, $user->password_hash)) {
            session()->flash('error_message', 'Current password is incorrect.');
            return redirect('/market-management-system/settings.php');
        }

        $user->update(['password_hash' => \Hash::make($request->new_password)]);

        AuditService::log('Update', 'Settings', $user->user_id, 'Changed password');
        session()->flash('success_message', 'Password changed successfully!');
        return redirect('/market-management-system/settings.php');
    }
}
