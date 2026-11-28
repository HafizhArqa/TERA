<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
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
