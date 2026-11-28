<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CreatePelangganAccountRequest;
use App\Http\Requests\Admin\ResetPelangganPasswordRequest;
use App\Http\Requests\Admin\StorePelangganRequest;
use App\Http\Requests\Admin\UpdatePelangganRequest;
use App\Http\Resources\PelangganResource;
use App\Models\KontrakSewa;
use App\Models\Pelanggan;
use App\Models\User;
use App\Services\AccountSyncPurgeService;
use App\Services\PelangganAccountService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PelangganController extends Controller
{
    public function __construct(
        private readonly AccountSyncPurgeService $accountSyncService,
        private readonly PelangganAccountService $pelangganAccountService
    ) {}

    /**
     * Menampilkan daftar pelanggan B2B korporat beserta akun login portal masing-masing.
     */
    public function index(Request $request)
    {
        $currentFilter = $request->input('status', 'Semua');
        $search = $request->input('search');

        $query = Pelanggan::query()->with(['user', 'kontrakSewa'])->withCount('kontrakSewa');

        if ($currentFilter !== 'Semua' && in_array($currentFilter, ['Aktif', 'Tidak Aktif'])) {
            $query->where('status_aktif', $currentFilter);
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_perusahaan', 'like', "%{$search}%")
                  ->orWhere('pic_nama', 'like', "%{$search}%")
                  ->orWhere('pic_jabatan', 'like', "%{$search}%")
                  ->orWhere('pic_email', 'like', "%{$search}%")
                  ->orWhere('pic_telepon', 'like', "%{$search}%")
                  ->orWhere('alamat_kantor', 'like', "%{$search}%")
                  ->orWhere('npwp', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('username', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%")
                         ->orWhere('nama', 'like', "%{$search}%");
                  });
            });
        }

        $pelanggan = $query->orderBy('created_at', 'desc')->paginate(10)->withQueryString();

        $totalPelanggan = Pelanggan::count();
        $pelangganAktif = Pelanggan::where('status_aktif', 'Aktif')->count();
        $pelangganTidakAktif = Pelanggan::where('status_aktif', 'Tidak Aktif')->count();
        $totalKontrak = KontrakSewa::count();

        $availableUsers = User::whereRaw('LOWER(role) = ?', ['pelanggan'])->orderBy('nama', 'asc')->get();

        $linkedUserIds = Pelanggan::whereNotNull('id_user')->pluck('id_user')->all();
        $unlinkedUsers = User::whereRaw('LOWER(role) = ?', ['pelanggan'])
            ->when(!empty($linkedUserIds), fn ($q) => $q->whereNotIn('id_user', $linkedUserIds))
            ->orderBy('created_at', 'desc')
            ->get();

        return view('admin.pelanggan.index', compact(
            'pelanggan',
            'totalPelanggan',
            'pelangganAktif',
            'pelangganTidakAktif',
            'totalKontrak',
            'currentFilter',
            'search',
            'availableUsers',
            'unlinkedUsers'
        ));
    }

    /**
     * Menyimpan data pelanggan baru dan secara otomatis membuatkan akun login portal jika dipilih.
     */
    public function store(StorePelangganRequest $request)
    {
        $validated     = $request->validated();
        $cleanNamaPt   = $validated['nama_perusahaan'];
        $cleanPicEmail = $validated['pic_email'];
        $cleanNpwp     = (string) ($validated['npwp'] ?? '');
        $cleanUsername = (string) ($validated['user_username'] ?? '');

        if (Pelanggan::whereRaw('LOWER(TRIM(nama_perusahaan)) = ?', [strtolower($cleanNamaPt)])->exists()) {
            return $this->respondConflict($request, "Data duplikat terdeteksi! Perusahaan \"{$cleanNamaPt}\" sudah terdaftar di database mitra TERA.");
        }

        if ($dupNpwp = $this->pelangganAccountService->findDuplicateNpwp($cleanNpwp)) {
            return $this->respondConflict($request, "Data duplikat terdeteksi! NPWP {$cleanNpwp} sudah terdaftar atas nama \"{$dupNpwp->nama_perusahaan}\".");
        }

        $dupEmailPel = Pelanggan::whereRaw('LOWER(TRIM(pic_email)) = ?', [$cleanPicEmail])->first();
        if ($dupEmailPel) {
            return $this->respondConflict($request, "Data duplikat terdeteksi! Email {$cleanPicEmail} sudah terdaftar pada mitra \"{$dupEmailPel->nama_perusahaan}\".");
        }

        if ($cleanUsername !== '' && User::whereRaw('LOWER(username) = ?', [strtolower($cleanUsername)])->exists()) {
            return $this->respondConflict($request, "Data duplikat terdeteksi! Username \"{$cleanUsername}\" sudah digunakan oleh akun lain.");
        }

        if (empty($validated['alamat_kantor']) && !empty($validated['alamat'])) {
            $validated['alamat_kantor'] = $validated['alamat'];
        }
        unset($validated['alamat']);

        DB::beginTransaction();
        try {
            $idUser = $validated['link_id_user'] ?? null;
            $createdCredentials = null;

            if (!$idUser && ($request->filled('create_user_account') || $request->filled('user_username'))) {
                $rawUsername = trim((string) $request->input('user_username', ''))
                    ?: $this->pelangganAccountService->generateUniqueUsername($validated['pic_nama'] ?: $validated['nama_perusahaan']);

                $cleanEmail = strtolower(trim((string) $validated['pic_email']));
                $validated['pic_email'] = $cleanEmail;
                $existingUserByEmail = User::whereRaw('LOWER(email) = ?', [$cleanEmail])->first();

                if ($existingUserByEmail) {
                    if (strtolower($existingUserByEmail->role) === 'pelanggan') {
                        if (!Pelanggan::where('id_user', $existingUserByEmail->id_user)->exists()) {
                            $idUser = $existingUserByEmail->id_user;
                        } else {
                            throw new \RuntimeException("Email {$cleanEmail} sudah terhubung dengan akun mitra perusahaan lain.");
                        }
                    } else {
                        throw new \RuntimeException("Email {$cleanEmail} sudah digunakan oleh akun Administrator.");
                    }
                }

                if (!$idUser) {
                    $systemPassword = $this->pelangganAccountService->resolveSystemPassword($request->input('generated_password'));
                    $newUser = User::create([
                        'username' => $rawUsername,
                        'nama'     => $validated['pic_nama'],
                        'email'    => $cleanEmail,
                        'password' => Hash::make($systemPassword),
                        'role'     => 'Pelanggan',
                    ]);
                    $idUser = $newUser->id_user;
                    $createdCredentials = [
                        'nama_perusahaan' => $validated['nama_perusahaan'],
                        'pic_nama'        => $validated['pic_nama'],
                        'username'        => $newUser->username,
                        'email'           => $newUser->email,
                        'password'        => $systemPassword,
                        'is_reset'        => false,
                    ];
                }
            } elseif (!$idUser) {
                $cleanEmail = strtolower(trim((string) $validated['pic_email']));
                $validated['pic_email'] = $cleanEmail;
                $matchUser = User::whereRaw('LOWER(email) = ?', [$cleanEmail])->whereRaw('LOWER(role) = ?', ['pelanggan'])->first();
                if ($matchUser && !Pelanggan::where('id_user', $matchUser->id_user)->exists()) {
                    $idUser = $matchUser->id_user;
                }
            }

            $validated['id_user'] = $idUser;
            unset(
                $validated['create_user_account'],
                $validated['user_username'],
                $validated['link_id_user'],
                $validated['generated_password']
            );

            $pelanggan = Pelanggan::create($validated);

            DB::commit();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success'     => true,
                    'message'     => 'Pelanggan "' . $pelanggan->nama_perusahaan . '" berhasil didaftarkan!',
                    'pelanggan'   => (new PelangganResource($pelanggan->load('user')))->resolve(),
                    'credentials' => $createdCredentials,
                ]);
            }

            $redirect = redirect()->route('admin.pelanggan.index')
                ->with('success', 'Data pelanggan ' . $pelanggan->nama_perusahaan . ' berhasil ditambahkan ke database!' . ($idUser ? ' Akun portal aktif terhubung.' : ''));

            if ($createdCredentials) {
                $redirect->with('created_account_credentials', $createdCredentials);
            }

            return $redirect;
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return redirect()->back()->withInput()->with('error', 'Gagal mendaftarkan pelanggan: ' . $e->getMessage());
        }
    }

    /**
     * Memperbarui data pelanggan serta menyinkronkan penuh ke akun user, unit aktif, dan transaksi kontrak/permohonan.
     */
    public function update(UpdatePelangganRequest $request, $id)
    {
        $pelanggan = Pelanggan::findOrFail($id);
        $oldNamaPerusahaan = $pelanggan->nama_perusahaan;
        $validated = $request->validated();

        $cleanNamaPt   = $validated['nama_perusahaan'];
        $cleanPicEmail = $validated['pic_email'];
        $cleanNpwp     = (string) ($validated['npwp'] ?? '');

        $dupNama = Pelanggan::where('id_pelanggan', '!=', $pelanggan->id_pelanggan)
            ->whereRaw('LOWER(TRIM(nama_perusahaan)) = ?', [strtolower($cleanNamaPt)])
            ->first();
        if ($dupNama) {
            return redirect()->back()->withInput()
                ->with('error', "Data duplikat terdeteksi! Nama perusahaan \"{$cleanNamaPt}\" sudah digunakan oleh mitra lain.");
        }

        if ($dupNpwp = $this->pelangganAccountService->findDuplicateNpwp($cleanNpwp, (int) $pelanggan->id_pelanggan)) {
            return redirect()->back()->withInput()
                ->with('error', "Data duplikat terdeteksi! NPWP {$cleanNpwp} sudah terdaftar pada mitra \"{$dupNpwp->nama_perusahaan}\".");
        }

        $dupEmail = Pelanggan::where('id_pelanggan', '!=', $pelanggan->id_pelanggan)
            ->whereRaw('LOWER(TRIM(pic_email)) = ?', [$cleanPicEmail])
            ->first();
        if ($dupEmail) {
            return redirect()->back()->withInput()
                ->with('error', "Data duplikat terdeteksi! Email {$cleanPicEmail} sudah terdaftar pada mitra \"{$dupEmail->nama_perusahaan}\".");
        }

        if (empty($validated['alamat_kantor']) && !empty($validated['alamat'])) {
            $validated['alamat_kantor'] = $validated['alamat'];
        }
        unset($validated['alamat']);

        DB::beginTransaction();
        try {
            $idUser = $pelanggan->id_user;
            $createdCredentials = null;

            if ($request->filled('link_id_user')) {
                $idUser = (int) $request->input('link_id_user');
                Pelanggan::where('id_user', $idUser)
                    ->where('id_pelanggan', '!=', $pelanggan->id_pelanggan)
                    ->update(['id_user' => null]);
            }

            $currentUser = $idUser ? User::find($idUser) : null;

            if ($currentUser && strtolower($currentUser->role) === 'pelanggan') {
                $emailConflict = User::whereRaw('LOWER(email) = ?', [strtolower(trim($validated['pic_email']))])
                    ->where('id_user', '!=', $currentUser->id_user)
                    ->exists();

                if ($emailConflict) {
                    throw new \RuntimeException("Email {$validated['pic_email']} sudah digunakan oleh akun pengguna lain.");
                }

                $userUpdates = [
                    'nama'  => $validated['pic_nama'],
                    'email' => strtolower(trim($validated['pic_email'])),
                ];

                if ($request->filled('user_username') && $request->input('user_username') !== $currentUser->username) {
                    $newUsername = trim($request->input('user_username'));
                    if (User::where('username', $newUsername)->where('id_user', '!=', $currentUser->id_user)->exists()) {
                        throw new \RuntimeException("Username @{$newUsername} sudah digunakan oleh akun lain.");
                    }
                    $userUpdates['username'] = $newUsername;
                }

                if ($request->boolean('reset_user_password')) {
                    $systemPassword = $this->pelangganAccountService->resolveSystemPassword($request->input('generated_password'));
                    if (!Hash::check($systemPassword, (string) $currentUser->password)) {
                        $userUpdates['password'] = Hash::make($systemPassword);
                        $userUpdates['remember_token'] = Str::random(60);
                    }
                    $createdCredentials = [
                        'nama_perusahaan' => $validated['nama_perusahaan'],
                        'pic_nama'        => $validated['pic_nama'],
                        'username'        => $userUpdates['username'] ?? $currentUser->username,
                        'email'           => $userUpdates['email'],
                        'password'        => $systemPassword,
                        'is_reset'        => true,
                    ];
                }

                $currentUser->forceFill($userUpdates)->save();
                if ($request->boolean('reset_user_password') && Schema::hasTable('sessions')) {
                    DB::table('sessions')->where('user_id', $currentUser->id_user)->delete();
                }
                $idUser = $currentUser->id_user;
            } elseif ($request->filled('create_user_account') || $request->filled('user_username')) {
                $rawUsername = trim((string) $request->input('user_username', ''));
                if ($rawUsername === '') {
                    $rawUsername = $this->pelangganAccountService->generateUniqueUsername($validated['pic_nama'] ?: $validated['nama_perusahaan']);
                } elseif (User::where('username', $rawUsername)->exists()) {
                    throw new \RuntimeException("Username @{$rawUsername} sudah digunakan oleh akun lain.");
                }

                $existingByEmail = User::whereRaw('LOWER(email) = ?', [strtolower(trim($validated['pic_email']))])->first();
                if ($existingByEmail) {
                    if (strtolower($existingByEmail->role) !== 'pelanggan') {
                        throw new \RuntimeException("Email {$validated['pic_email']} sudah terdaftar sebagai Administrator.");
                    }
                    if (Pelanggan::where('id_user', $existingByEmail->id_user)->where('id_pelanggan', '!=', $pelanggan->id_pelanggan)->exists()) {
                        throw new \RuntimeException("Email {$validated['pic_email']} sudah terhubung dengan mitra perusahaan lain.");
                    }
                    $systemPassword = $this->pelangganAccountService->resolveSystemPassword($request->input('generated_password'));
                    $existingByEmail->update([
                        'username' => $rawUsername ?: $existingByEmail->username,
                        'nama'     => $validated['pic_nama'],
                        'password' => Hash::make($systemPassword),
                    ]);
                    $idUser = $existingByEmail->id_user;
                    $createdCredentials = [
                        'nama_perusahaan' => $validated['nama_perusahaan'],
                        'pic_nama'        => $validated['pic_nama'],
                        'username'        => $existingByEmail->username,
                        'email'           => $existingByEmail->email,
                        'password'        => $systemPassword,
                        'is_reset'        => true,
                    ];
                } else {
                    $systemPassword = $this->pelangganAccountService->resolveSystemPassword($request->input('generated_password'));
                    $newUser = User::create([
                        'username' => $rawUsername,
                        'nama'     => $validated['pic_nama'],
                        'email'    => strtolower(trim($validated['pic_email'])),
                        'password' => Hash::make($systemPassword),
                        'role'     => 'Pelanggan',
                    ]);
                    $idUser = $newUser->id_user;
                    $createdCredentials = [
                        'nama_perusahaan' => $validated['nama_perusahaan'],
                        'pic_nama'        => $validated['pic_nama'],
                        'username'        => $newUser->username,
                        'email'           => $newUser->email,
                        'password'        => $systemPassword,
                        'is_reset'        => false,
                    ];
                }
            }

            $validated['id_user'] = $idUser;
            unset(
                $validated['create_user_account'],
                $validated['user_username'],
                $validated['link_id_user'],
                $validated['generated_password'],
                $validated['reset_user_password']
            );

            $pelanggan->update($validated);
            $pelanggan->refresh();

            $this->accountSyncService->syncPelangganDownstream($pelanggan, $oldNamaPerusahaan);

            DB::commit();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success'     => true,
                    'message'     => 'Data pelanggan "' . $pelanggan->nama_perusahaan . '" berhasil diperbarui!',
                    'pelanggan'   => (new PelangganResource($pelanggan->fresh('user')))->resolve(),
                    'credentials' => $createdCredentials,
                ]);
            }

            $redirect = redirect()->route('admin.pelanggan.index')
                ->with('success', 'Data pelanggan "' . $pelanggan->nama_perusahaan . '" berhasil diperbarui dan disinkronkan ke Portal Pelanggan!');

            if ($createdCredentials) {
                $redirect->with('created_account_credentials', $createdCredentials);
            }

            return $redirect;
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return redirect()->back()->withInput()->with('error', 'Gagal memperbarui data pelanggan: ' . $e->getMessage());
        }
    }

    /**
     * Membuatkan akun login portal instan untuk pelanggan yang belum memiliki akun.
     */
    public function buatAkun(CreatePelangganAccountRequest $request, $id)
    {
        $pelanggan = Pelanggan::findOrFail($id);
        $request->validated();

        DB::beginTransaction();
        try {
            $rawUsername = trim((string) $request->input('username', ''))
                ?: $this->pelangganAccountService->generateUniqueUsername($pelanggan->pic_nama ?: $pelanggan->nama_perusahaan);

            $systemPassword = $this->pelangganAccountService->resolveSystemPassword($request->input('generated_password'));
            $isReset = false;

            $existingUser = User::whereRaw('LOWER(email) = ?', [strtolower(trim((string) $pelanggan->pic_email))])->first();
            if ($existingUser) {
                if (strtolower($existingUser->role) !== 'pelanggan') {
                    throw new \RuntimeException("Email {$pelanggan->pic_email} terdaftar sebagai Administrator.");
                }
                if (Pelanggan::where('id_user', $existingUser->id_user)->where('id_pelanggan', '!=', $pelanggan->id_pelanggan)->exists()) {
                    throw new \RuntimeException("Email {$pelanggan->pic_email} sudah tertaut dengan mitra perusahaan lain.");
                }
                $existingUser->update([
                    'nama'     => $pelanggan->pic_nama,
                    'password' => Hash::make($systemPassword),
                ]);
                $user = $existingUser;
                $isReset = true;
            } else {
                $user = User::create([
                    'username' => $rawUsername,
                    'nama'     => $pelanggan->pic_nama,
                    'email'    => strtolower(trim((string) $pelanggan->pic_email)),
                    'password' => Hash::make($systemPassword),
                    'role'     => 'Pelanggan',
                ]);
            }

            $pelanggan->update(['id_user' => $user->id_user]);
            $pelanggan->refresh();

            $this->accountSyncService->syncPelangganDownstream($pelanggan);

            DB::commit();

            $createdCredentials = [
                'nama_perusahaan' => $pelanggan->nama_perusahaan,
                'pic_nama'        => $pelanggan->pic_nama,
                'username'        => $user->username,
                'email'           => $user->email,
                'password'        => $systemPassword,
                'is_reset'        => $isReset,
            ];

            return redirect()->route('admin.pelanggan.index')
                ->with('success', 'Akun login portal untuk "' . $pelanggan->nama_perusahaan . '" berhasil dibuat & disinkronkan: Username @' . $user->username)
                ->with('created_account_credentials', $createdCredentials);
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->route('admin.pelanggan.index')
                ->with('error', 'Gagal membuat akun login: ' . $e->getMessage());
        }
    }

    /**
     * Mereset password akun login portal klien (by system) dan memutus sesi aktif lama.
     */
    public function resetPassword(ResetPelangganPasswordRequest $request, $id)
    {
        $pelanggan = Pelanggan::with('user')->findOrFail($id);
        $request->validated();

        DB::beginTransaction();
        try {
            $targetUserId = $request->filled('link_id_user')
                ? (int) $request->input('link_id_user')
                : $pelanggan->id_user;

            $user = $targetUserId ? User::find($targetUserId) : null;

            if (!$user && !empty($pelanggan->pic_email)) {
                $byEmail = User::whereRaw('LOWER(email) = ?', [strtolower(trim((string) $pelanggan->pic_email))])
                    ->whereRaw('LOWER(role) = ?', ['pelanggan'])
                    ->first();
                if ($byEmail && !Pelanggan::where('id_user', $byEmail->id_user)->where('id_pelanggan', '!=', $pelanggan->id_pelanggan)->exists()) {
                    $user = $byEmail;
                    $pelanggan->update(['id_user' => $user->id_user]);
                }
            }

            if (!$user) {
                throw new \RuntimeException('Pelanggan ini belum memiliki akun login portal yang terhubung.');
            }

            if (strtolower((string) $user->role) !== 'pelanggan') {
                throw new \RuntimeException('Password akun Administrator tidak dapat direset dari modul Kelola Pelanggan.');
            }

            $systemPassword = $this->pelangganAccountService->resolveSystemPassword($request->input('generated_password'));

            $user->forceFill([
                'password'       => Hash::make($systemPassword),
                'remember_token' => Str::random(60),
            ])->save();

            $freshUser = User::find($user->id_user);
            if (!$freshUser || !Hash::check($systemPassword, (string) $freshUser->password)) {
                throw new \RuntimeException('Verifikasi penyimpanan hash password ke database gagal.');
            }

            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->id_user)->delete();
            }

            DB::commit();

            $credentials = [
                'nama_perusahaan' => $pelanggan->nama_perusahaan,
                'pic_nama'        => $pelanggan->pic_nama,
                'username'        => $freshUser->username,
                'email'           => $freshUser->email,
                'password'        => $systemPassword,
                'is_reset'        => true,
                'updated_at'      => now()->format('H:i:s'),
            ];

            if ($request->ajax() || $request->wantsJson() || $request->expectsJson()) {
                return response()->json([
                    'success'     => true,
                    'message'     => 'Password baru berhasil disimpan ke database untuk akun @' . $freshUser->username . '!',
                    'credentials' => $credentials,
                ]);
            }

            return redirect()->route('admin.pelanggan.index')
                ->with('success', 'Password akun @' . $freshUser->username . ' berhasil direset dan disimpan ke database!')
                ->with('created_account_credentials', $credentials);
        } catch (\Throwable $e) {
            DB::rollBack();

            if ($request->ajax() || $request->wantsJson() || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()->route('admin.pelanggan.index')
                ->with('error', 'Gagal mereset password akun: ' . $e->getMessage());
        }
    }

    /**
     * Menghapus data pelanggan beserta akun user & seluruh riwayat terkait secara bersih.
     */
    public function destroy($id)
    {
        $pelanggan = Pelanggan::findOrFail($id);

        try {
            $result = $this->accountSyncService->purgePelanggan($pelanggan, true);
            $userDeletedInfo = !empty($result['deleted_users'])
                ? implode(', ', $result['deleted_users'])
                : 'Tidak ada akun terkait';

            return redirect()->route('admin.pelanggan.index')
                ->with('success', 'Data pelanggan "' . $result['nama_perusahaan'] . '" beserta akun login portal (' . $userDeletedInfo . ') dan seluruh riwayat transaksi (' . $result['deleted_kontrak'] . ' kontrak, ' . $result['deleted_requests'] . ' permohonan, ' . $result['deleted_invoices'] . ' invoice) berhasil dihapus bersih dari database!');
        } catch (\Throwable $e) {
            return redirect()->route('admin.pelanggan.index')
                ->with('error', 'Gagal menghapus data pelanggan: ' . $e->getMessage());
        }
    }

    /**
     * Menghapus permanen akun User Pelanggan yang belum tertaut profil perusahaan.
     */
    public function destroyUser($id_user)
    {
        $user = User::findOrFail($id_user);

        if (strtolower((string) $user->role) !== 'pelanggan') {
            return redirect()->route('admin.pelanggan.index')
                ->with('error', 'Akun Administrator tidak dapat dihapus dari modul Pelanggan.');
        }

        try {
            $result = $this->accountSyncService->purgeUser($user);
            return redirect()->route('admin.pelanggan.index')
                ->with('success', 'Akun pengguna @' . $result['username'] . ' (' . $result['email'] . ') beserta seluruh data terkait berhasil dihapus permanen dari database!');
        } catch (\Throwable $e) {
            return redirect()->route('admin.pelanggan.index')
                ->with('error', 'Gagal menghapus akun pengguna: ' . $e->getMessage());
        }
    }

    private function respondConflict(Request $request, string $message)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => false, 'message' => $message], 422);
        }

        return redirect()->back()->withInput()->with('error', $message);
    }
}
