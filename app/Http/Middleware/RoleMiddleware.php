<?php

namespace App\Http\Middleware;

use App\Models\Pelanggan;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(
        Request $request,
        Closure $next,
        string $role
    ): Response {
        $authUser = $request->user();
        if (!$authUser) {
            return redirect()->route('login');
        }

        // Pastikan akun user masih benar-benar ada di database (jika baru dihapus Admin, langsung keluarkan & bersihkan sesi)
        $freshUser = User::find($authUser->id_user);
        if (!$freshUser) {
            Auth::guard('web')->logout();
            $request->session()->flush();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['login' => 'Akun Anda telah dihapus oleh Administrator. Sesi Anda diakhiri.']);
        }

        if (strtolower((string) $freshUser->role) !== strtolower($role)) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        // Validasi sinkronisasi status & sesi khusus akses Pelanggan
        if (strtolower((string) $freshUser->role) === 'pelanggan') {
            $ownedPelanggans = Pelanggan::where('id_user', $freshUser->id_user)->get();

            // Jika seluruh profil pelanggan user ini disuspend (Tidak Aktif) oleh Admin, paksa logout
            if ($ownedPelanggans->isNotEmpty() && $ownedPelanggans->every(fn ($p) => strtolower((string) $p->status_aktif) !== 'aktif')) {
                Auth::guard('web')->logout();
                $request->session()->flush();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')
                    ->withErrors(['login' => 'Akun pelanggan Anda sedang dinonaktifkan oleh Administrator.']);
            }

            // Pastikan session client_active_pelanggan_id tidak menunjuk ke data yang sudah dihapus / milik pihak lain
            $sessionPelId = $request->session()->get('client_active_pelanggan_id');
            if ($sessionPelId !== null) {
                $isValidOwned = is_numeric($sessionPelId)
                    && $ownedPelanggans->contains(fn ($p) => (int) $p->id_pelanggan === (int) $sessionPelId && strtolower((string) $p->status_aktif) === 'aktif');
                if (!$isValidOwned) {
                    $request->session()->forget(['client_active_pelanggan_id', 'client_active_user_id']);
                }
            }
        }

        return $next($request);
    }
}
