<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuditService;

class LogoutController extends Controller
{
    public function logout()
    {
        if (auth()->check()) {
            AuditService::log('Logout', 'Auth', auth()->id(), 'User ' . auth()->user()->username . ' logged out');
        }

        auth()->logout();
        session()->flush();
        session()->invalidate();
        session()->regenerateToken();

        return redirect('/market-management-system/auth/login.php?loggedout=1');
    }
}
