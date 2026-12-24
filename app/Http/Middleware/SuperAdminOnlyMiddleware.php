<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SuperAdminOnlyMiddleware
{
    /**
     * Batasi akses hanya untuk user superadmin (role Super Admin / username superadmin).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->session()->get('ocr_auth_user');
        $username = strtolower((string) ($user['username'] ?? ''));
        $role = strtolower((string) ($user['role'] ?? ''));

        $isSuperAdmin = ($username === 'superadmin' || $role === 'super admin');

        if (! $isSuperAdmin) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Akses ditolak. Fitur Monitoring Log hanya untuk Super Admin.',
                ], 403);
            }

            return redirect()->route('ocr.storage.index')
                ->with('error', 'Akses ditolak. Fitur Monitoring Log hanya dapat diakses oleh Super Admin.');
        }

        return $next($request);
    }
}
