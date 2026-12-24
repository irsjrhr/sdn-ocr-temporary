<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Daftar akun statis (username => data user).
     * Ubah atau tambahkan akun langsung di array ini.
     */
    private const STATIC_USERS = [
        'ap.analyst@sdn.id' => [
            'password' => '@apocr123',
            'name' => 'AP OCR Analyst',
            'role' => 'Admin',
        ],
        'admin' => [
            'password' => 'admin123',
            'name' => 'Administrator',
            'role' => 'Admin',
        ],
        'superadmin' => [
            'password' => 'superadmin123',
            'name' => 'Super Administrator',
            'role' => 'Super Admin',
        ],
        'operator' => [
            'password' => 'operator123',
            'name' => 'OCR Operator',
            'role' => 'Operator',
        ],
    ];

    /**
     * Tampilkan halaman login.
     */
    public function showLogin(Request $request): View|RedirectResponse
    {
        if ($request->session()->has('ocr_auth_user')) {
            return redirect()->route('ocr.storage.index');
        }

        return view('auth.login');
    }

    /**
     * Proses autentikasi berdasarkan array statis.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $username = trim($credentials['username']);
        $password = $credentials['password'];

        $user = self::STATIC_USERS[$username] ?? null;

        if (! $user || ! hash_equals($user['password'], $password)) {
            return back()
                ->withInput($request->only('username'))
                ->with('error', 'Username atau password salah.');
        }

        $request->session()->regenerate();
        $request->session()->put('ocr_auth_user', [
            'username' => $username,
            'name' => $user['name'],
            'role' => $user['role'],
            'logged_in_at' => now()->toDateTimeString(),
        ]);

        return redirect()->intended(route('ocr.storage.index'))
            ->with('success', 'Selamat datang, ' . $user['name'] . '!');
    }

    /**
     * Logout dan hapus session user.
     */
    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('ocr_auth_user');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Anda telah berhasil logout.');
    }
}
