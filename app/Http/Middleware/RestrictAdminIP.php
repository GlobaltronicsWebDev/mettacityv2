<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictAdminIP
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $allowedIPs = array_values(array_filter((array) config('admin.allowed_ips', [])));
        $userIP = (string) $request->ip();

        // Fail closed in production when no allowlist is configured.
        if (empty($allowedIPs)) {
            if (app()->isProduction()) {
                \Log::warning('Admin access blocked: ADMIN_ALLOWED_IPS is not configured.', [
                    'ip' => $userIP,
                    'url' => $request->fullUrl(),
                ]);
                abort(403, 'Admin access is not configured.');
            }

            return $next($request);
        }

        if (!in_array($userIP, $allowedIPs, true)) {
            \Log::warning('Unauthorized admin access attempt', [
                'ip' => $userIP,
                'url' => $request->fullUrl(),
            ]);
            abort(403, 'Access denied. Your IP address is not authorized to access the admin panel.');
        }

        return $next($request);
    }
}
