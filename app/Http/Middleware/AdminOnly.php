<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check() || !auth()->user()->isAdmin()) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Forbidden. Admin access required.'], 403);
            }
            // Use flash message and redirect
            session()->flash('error_message', 'Access denied. Admin privileges required.');
            return redirect()->to('/market-management-system/dashboard.php');
        }

        return $next($request);
    }
}
