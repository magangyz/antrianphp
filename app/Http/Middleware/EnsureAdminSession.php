<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminSession
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->get('admin_logged_in', false)) {
            return response()->json(['error' => 'Silakan login sebagai admin terlebih dahulu.'], 401);
        }

        return $next($request);
    }
}
