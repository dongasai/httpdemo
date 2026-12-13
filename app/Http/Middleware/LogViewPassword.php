<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogViewPassword
{
    /**
     * Protect request log pages with a password configured via env.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $password = (string) config('http_proxy.log_view_password', '');

        // No password configured: do not block access.
        if ($password === '') {
            return $next($request);
        }

        if ($request->session()->get('log_view_authenticated') === true) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Please login to view logs.',
            ], 401);
        }

        return redirect()->guest(route('request_logs.login'));
    }
}
