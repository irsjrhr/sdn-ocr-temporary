<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StaticAuthMiddleware
{
    /**
     * Pastikan user sudah login menggunakan session autentikasi statis.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->has('ocr_auth_user')) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Sesi berakhir. Silakan login kembali.',
                ], 401);
            }

            return redirect()->guest(route('login'))
                ->with('error', 'Silakan login terlebih dahulu untuk mengakses OCR Storage.');
        }

        return $next($request);
    }
}
