<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view with strict no-store headers so browsers never cache stale CSRF tokens.
     */
    public function create(): Response
    {
        return response()
            ->view('auth.login')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    /**
     * Return a fresh CSRF token so idle or restored login tabs always submit cleanly on the first attempt.
     */
    public function csrfToken(Request $request): JsonResponse
    {
        if (! $request->session()->isStarted()) {
            $request->session()->start();
        }

        return response()
            ->json(['token' => $request->session()->token()])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        // Bersihkan konteks klien/keranjang dari sesi login sebelumnya agar data antar-akun tidak tercampur
        $request->session()->forget([
            'url.intended',
            'client_active_pelanggan_id',
            'client_active_user_id',
            'cart',
            'cart_durasi_default',
        ]);

        $user = $request->user();

        if (strtolower($user->role) === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->route('pelanggan.dashboard');
    }

    /**
     * Destroy an authenticated session.
     * Urutan logout → invalidate → regenerateToken → redirect ke halaman login utama dengan notifikasi bersih.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('status_title', 'Logged Out')
            ->with('status_icon', 'bi-box-arrow-right')
            ->with('status', 'You have been logged out of TERA. Please log in again to continue.');
    }
}
