<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeleteProfileRequest;
use App\Http\Requests\ProfileUpdateRequest;
use App\Services\AccountSyncPurgeService;
use App\Services\ClientPortalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(
        private readonly ClientPortalService $clientPortalService,
        private readonly AccountSyncPurgeService $accountSyncService
    ) {}

    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();
        $pelanggan = $user->isPelanggan() ? $this->clientPortalService->getActivePelanggan() : null;
        $missingProfileFields = $user->isPelanggan()
            ? $this->clientPortalService->getIncompleteProfileFields($pelanggan)
            : [];

        return view('profile.edit', [
            'user'                 => $user,
            'pelanggan'            => $pelanggan,
            'missingProfileFields' => $missingProfileFields,
            'fromCheckout'         => $request->query('from') === 'keranjang',
        ]);
    }

    /**
     * Update the user's profile information and synchronize with Pelanggan/Admin records.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = $request->user();
        $oldEmail = $user->email;

        $userFields = array_intersect_key($validated, array_flip(['nama', 'username', 'email']));
        $extraPelangganFields = array_intersect_key($validated, array_flip([
            'nama_perusahaan',
            'pic_jabatan',
            'pic_telepon',
            'alamat_kantor',
            'npwp',
        ]));

        DB::transaction(function () use ($user, $userFields, $oldEmail, $extraPelangganFields) {
            $user->fill($userFields);

            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }

            $user->save();

            // Sinkronkan perubahan akun pengguna secara langsung ke data Pelanggan, Kontrak, Unit & Admin
            if ($user->isPelanggan()) {
                $this->accountSyncService->syncUserToPelanggan($user, $oldEmail, $extraPelangganFields);
            }
        });

        if ($user->isPelanggan() && $request->input('from_checkout') === '1') {
            $freshPel = $this->clientPortalService->getActivePelanggan();
            if ($this->clientPortalService->isProfileCompleteForRental($freshPel)) {
                return Redirect::route('pelanggan.keranjang')
                    ->with('success', 'Data profil perusahaan & NPWP Anda sudah lengkap! Silakan lanjutkan pengajuan permohonan sewa.');
            }
        }

        return Redirect::route('profile.edit')->with('status', 'Profil berhasil diperbarui');
    }

    /**
     * Delete the user's account and purge all associated customer/transaction records cleanly.
     */
    public function destroy(DeleteProfileRequest $request): RedirectResponse
    {
        $request->validated();

        $user = $request->user();

        if (strtolower((string) $user->role) === 'admin') {
            return Redirect::route('profile.edit')
                ->with('error', 'Akun Administrator tidak dapat dihapus melalui halaman profil mandiri demi menjaga keamanan akses sistem.');
        }

        Auth::logout();

        $this->accountSyncService->purgeUser($user);

        $request->session()->flush();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/')->with('status', 'Akun beserta seluruh data terkait telah dihapus permanen.');
    }
}
