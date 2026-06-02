<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuditService;
use App\Models\User;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        if (auth()->check()) {
            return redirect('/market-management-system/dashboard.php');
        }
        return redirect('/market-management-system/auth/login.php');
    }

    public function login(Request $request)
    {
        $maxAttempts = 5;
        $lockoutTime = 15 * 60;
        $attempts = session('login_attempts', []);
        $attempts = array_filter($attempts, fn($time) => $time > (time() - $lockoutTime));

        if (count($attempts) >= $maxAttempts) {
            $lockoutRemaining = $lockoutTime - (time() - min($attempts));
            $minutes = ceil($lockoutRemaining / 60);
            return redirect('/market-management-system/auth/login.php?error=' . urlencode('Too many login attempts. Please try again in ' . $minutes . ' minute(s).'));
        }

        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = User::where('username', $request->username)->first();

        if (!$user || !password_verify($request->password, $user->password_hash)) {
            $attempts[] = time();
            session(['login_attempts' => $attempts]);
            $remaining = $maxAttempts - count($attempts);
            return redirect('/market-management-system/auth/login.php?error=' . urlencode('Invalid username or password. ' . max(0, $remaining) . ' attempt(s) remaining.'));
        }

        if ($user->status === 'Inactive') {
            return redirect('/market-management-system/auth/login.php?error=' . urlencode('Your account has been deactivated. Please contact an administrator.'));
        }

        // Successful login
        session()->forget('login_attempts');
        auth()->login($user);
        session([
            'user_id' => $user->user_id,
            'username' => $user->username,
            'user_name' => $user->full_name,
            'user_role' => $user->role,
            'logged_in' => true,
            'last_activity' => time(),
        ]);

        session()->regenerate();

        $user->update(['last_login' => now()]);
        AuditService::log('Login', 'Auth', $user->user_id, 'User ' . $user->username . ' logged into the system');

        return redirect('/market-management-system/dashboard.php');
    }
}
