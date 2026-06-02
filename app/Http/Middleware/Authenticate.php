<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Authenticate
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check()) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Unauthenticated.'], 401);
            }
            return redirect()->to('/market-management-system/auth/login.php');
        }

        // Check session timeout (1 hour)
        $timeout = 3600;
        $lastActivity = session('last_activity', 0);
        if ((time() - $lastActivity) > $timeout) {
            auth()->logout();
            session()->flush();
            return redirect()->to('/market-management-system/auth/login.php?timeout=1');
        }

        session(['last_activity' => time()]);

        return $next($request);
    }
}
