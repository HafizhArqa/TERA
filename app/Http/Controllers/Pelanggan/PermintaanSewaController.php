<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pelanggan\StoreClientAddendumRequest;
use App\Http\Requests\Pelanggan\StoreRentalRequestRequest;
use App\Models\ActivityLog;
use App\Models\KontrakAddendum;
use App\Models\KontrakSewa;
use App\Models\Pelanggan;
use App\Models\ProyekInstalasi;
use App\Models\ProyekPenawaran;
use App\Models\RentalRequest;
use App\Models\RentalRequestItem;
use App\Models\SlaTicket;
use App\Models\Unit;
use App\Services\ClientPortalService;
use App\Services\KontrakLifecycleService;
use App\Services\PelangganAccountService;
use App\Services\SlaAutomationService;
use App\Services\WhatsAppNotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PermintaanSewaController extends Controller
{
    public function __construct(
        private readonly ClientPortalService $clientPortalService,
        private readonly SlaAutomationService $slaService,
        private readonly WhatsAppNotificationService $whatsAppService,
        private readonly PelangganAccountService $pelangganAccountService,
        private readonly KontrakLifecycleService $kontrakLifecycleService
    ) {}

    /**
     * Menampilkan halaman Riwayat Penyewaan & Transaksi Pelanggan (terhubung penuh dengan Admin).
     */
    public function index(Request $request)
    {
        $statusFilter = $request->input('status', 'all');
        $search       = trim($request->input('search', ''));

        $allRequests = $this->clientPortalService->getClientRequestsQuery()
            ->orderBy('created_at', 'desc')
            ->get();

        $totalTransaksi = $allRequests->count();
        $totalNilaiKontrak = $allRequests->sum(function ($r) {
            return $r->kontrak ? $r->kontrak->nilai_kontrak : $r->estimasi_total;
        });

        $unitAktifCount = 0;
        foreach ($allRequests->whereIn('status', ['Aktif', 'Instalasi', 'Menang']) as $r) {
            if ($r->kontrak && $r->kontrak->unit_terpasang > 0) {
                $unitAktifCount += $r->kontrak->unit_terpasang;
            } else {
                $unitAktifCount += $r->items->sum('jumlah');
            }
        }

        $avgDurasiBulan = $allRequests->where('tipe_transaksi', '!=', 'Jual Lepas')->avg('durasi_sewa_bulan') ?: 12;

        $requests = $allRequests->filter(function ($r) use ($statusFilter, $search) {
            if ($statusFilter !== 'all') {
                if ($statusFilter === 'aktif' && !in_array($r->status, ['Aktif', 'Instalasi', 'Menang'])) {
                    return false;
                }
                if ($statusFilter === 'pending' && !in_array($r->status, ['Baru', 'Ditinjau', 'Penawaran'])) {
                    return false;
                }
                if ($statusFilter === 'selesai' && $r->status !== 'Selesai') {
                    return false;
                }
                if ($statusFilter === 'dibatalkan' && !in_array($r->status, ['Dibatalkan', 'Kalah'])) {
                    return false;
                }
            }

            if (!empty($search)) {
                $unitsText = $r->items->pluck('nama_unit_snapshot')->implode(' ');
                $haystack = strtolower(
                    $r->nomor_request . ' ' .
                    ($r->kontrak->nomor_kontrak ?? '') . ' ' .
                    ($r->kontrak->judul_proyek ?? '') . ' ' .
                    ($r->lokasi_site ?? '') . ' ' .
                    ($r->pelanggan->nama_perusahaan ?? '') . ' ' .
                    $unitsText
                );
                if (!str_contains($haystack, strtolower($search))) {
                    return false;
                }
            }

            return true;
        });

        $activePelanggan = $this->clientPortalService->getActivePelanggan();

        $slaPolicies = $this->slaService->ensureDefaultPolicies();
        $this->slaService->syncAllOpenTickets();

        $ownedIds = $this->clientPortalService->getRelevantPelangganIds();
        $slaStatusFilter = $request->input('sla_status', 'Semua');
        $slaSearch       = trim((string) $request->input('sla_search', ''));

        $allSlaTickets = SlaTicket::with(['kontrak', 'unit', 'policy', 'penangan', 'logs'])
            ->where(function ($q) use ($ownedIds) {
                if (!empty($ownedIds)) {
                    $q->whereIn('id_pelanggan', $ownedIds);
                } else {
                    $q->whereRaw('1 = 0');
                }
                if (auth()->check()) {
                    $q->orWhere('id_user_pelapor', auth()->id());
                }
            })
            ->orderByRaw("CASE WHEN status IN ('Terbuka','Direspon','Dalam Penanganan','Penggantian Unit') THEN 0 ELSE 1 END")
            ->orderBy('created_at', 'desc')
            ->get();

        $slaMetrics = $this->slaService->computeMetrics($allSlaTickets);

        $contractSlaMap = [];
        foreach ($allSlaTickets->whereNotNull('id_kontrak')->groupBy('id_kontrak') as $idKontrak => $grp) {
            $contractSlaMap[$idKontrak] = $this->slaService->computeMetrics($grp);
        }

        $slaTickets = $allSlaTickets->filter(function ($t) use ($slaStatusFilter, $slaSearch) {
            if ($slaStatusFilter === 'Aktif' && !$t->is_open) {
                return false;
            } elseif ($slaStatusFilter === 'Selesai' && $t->is_open) {
                return false;
            }

            if ($slaSearch !== '') {
                $haystack = strtolower(
                    $t->nomor_tiket . ' ' .
                    $t->judul . ' ' .
                    $t->kategori_gangguan . ' ' .
                    ($t->kontrak->nomor_kontrak ?? '') . ' ' .
                    ($t->unit->nama_unit ?? '')
                );
                if (!str_contains($haystack, strtolower($slaSearch))) {
                    return false;
                }
            }

            return true;
        });

        $activeContracts = !empty($ownedIds)
            ? KontrakSewa::whereIn('id_pelanggan', $ownedIds)
                ->where('status_kontrak', 'Aktif')
                ->orderBy('id_kontrak', 'desc')
                ->get()
            : collect();

        $hasActiveSlaContract = $activeContracts->isNotEmpty();

        $contractSlaFinancials = [];
        foreach ($activeContracts as $ac) {
            $contractSlaFinancials[$ac->id_kontrak] = $this->slaService->getContractSlaFinancials($ac);
        }
        foreach ($allRequests as $ar) {
            if ($ar->kontrak && !isset($contractSlaFinancials[$ar->kontrak->id_kontrak])) {
                $contractSlaFinancials[$ar->kontrak->id_kontrak] = $this->slaService->getContractSlaFinancials($ar->kontrak);
            }
        }
        if ($activeContracts->isNotEmpty()) {
            $slaMetrics['compliance_persen'] = round(
                collect($contractSlaFinancials)->only($activeContracts->pluck('id_kontrak')->all())->avg('sla_persen') ?? 100.0,
                1
            );
        }

        $clientUnitIds = $allRequests
            ->flatMap(fn ($r) => $r->items->pluck('id_unit'))
            ->filter()
            ->unique()
            ->values();

        $clientUnits = $clientUnitIds->isNotEmpty()
            ? Unit::whereIn('id_unit', $clientUnitIds)->orderBy('nama_unit')->get()
            : Unit::publik($activePelanggan)->orderBy('nama_unit')->limit(40)->get();

        $slaKategoriList = $this->slaService->getKategoriList();

        return view('pelanggan.riwayat', compact(
            'requests',
            'allRequests',
            'totalTransaksi',
            'totalNilaiKontrak',
            'unitAktifCount',
            'avgDurasiBulan',
            'statusFilter',
            'search',
            'activePelanggan',
            'slaPolicies',
            'allSlaTickets',
            'slaTickets',
            'slaMetrics',
            'contractSlaMap',
            'contractSlaFinancials',
            'slaStatusFilter',
            'slaSearch',
            'activeContracts',
            'hasActiveSlaContract',
            'clientUnits',
            'slaKategoriList'
        ));
    }

    /**
     * Menyimpan permohonan transaksi baru (dari Keranjang atau Quick Sewa) & menyiapkan lanjutan Chat WA ke Admin.
     */
    public function store(StoreRentalRequestRequest $request)
    {
        $cart = session()->get('cart', []);

        if ($request->filled('id_unit_direct')) {
            $unitDirect = Unit::findOrFail($request->input('id_unit_direct'));
            $qtyDirect = max(1, (int) $request->input('jumlah_direct', 1));
            $cart = [
                $unitDirect->id_unit => [
                    'id_unit'    => $unitDirect->id_unit,
                    'nama_unit'  => $unitDirect->nama_unit,
                    'kode_unit'  => $unitDirect->kode_unit,
                    'merk'       => $unitDirect->merk,
                    'kategori'   => $unitDirect->kategori,
                    'harga_sewa' => (float) $unitDirect->harga_sewa,
                    'harga_jual' => (float) ($unitDirect->harga_jual ?: ($unitDirect->harga_sewa * 24)),
                    'jumlah'     => min(max(1, (int) $unitDirect->stok), $qtyDirect),
                ],
            ];
        }

        if (empty($cart)) {
            return redirect()->route('pelanggan.unit.index')
                ->with('error', 'Keranjang permohonan sewa Anda masih kosong. Silakan pilih unit terlebih dahulu.');
        }

        $validated = $request->validated();
        $user = auth()->user();
        $idPelanggan = null;
        $targetPelanggan = null;

        if (!empty($validated['id_pelanggan'])) {
            $ownedPel = Pelanggan::where('id_pelanggan', (int) $validated['id_pelanggan'])
                ->where('id_user', $user->id_user)
                ->first();
            if ($ownedPel) {
                $idPelanggan = $ownedPel->id_pelanggan;
                $targetPelanggan = $ownedPel;
            }
        }

        if ($targetPelanggan) {
            $missingFields = $this->clientPortalService->getIncompleteProfileFields($targetPelanggan);
            if (!empty($missingFields)) {
                return redirect()->route('profile.edit', ['from' => 'keranjang'])
                    ->with('warning', 'Sebelum mengajukan permohonan sewa, Anda wajib melengkapi data profil akun perusahaan terlebih dahulu: ' . implode(', ', $missingFields) . '.');
            }
        } else {
            $activePel = $this->clientPortalService->getActivePelanggan();
            $namaPt = trim($validated['nama_perusahaan'] ?? '');

            if (!empty($namaPt)) {
                $npwpInput = trim((string) ($validated['npwp'] ?? ''));
                $telpInput = trim((string) ($validated['pic_telepon'] ?? ''));
                $picInput  = trim((string) ($validated['pic_nama'] ?? $user->displayName ?? ''));
                $missingNew = [];
                if ($npwpInput === '' || $npwpInput === '-') {
                    $missingNew[] = 'NPWP Badan Usaha';
                }
                if ($picInput === '' || $picInput === '-') {
                    $missingNew[] = 'Nama PIC';
                }
                if ($telpInput === '' || $telpInput === '-') {
                    $missingNew[] = 'No. Telepon / WhatsApp PIC';
                }
                if (!empty($missingNew)) {
                    return redirect()->back()->withInput()
                        ->with('warning', 'Mohon lengkapi data wajib perusahaan sebelum mengajukan sewa: ' . implode(', ', $missingNew) . '.');
                }

                $otherCompany = Pelanggan::whereRaw('LOWER(TRIM(nama_perusahaan)) = ?', [strtolower($namaPt)])
                    ->where(function ($q) use ($user) {
                        $q->whereNull('id_user')->orWhere('id_user', '!=', $user->id_user);
                    })
                    ->first();
                if ($otherCompany) {
                    return redirect()->back()->withInput()
                        ->with('error', "Data duplikat terdeteksi! Perusahaan \"{$namaPt}\" sudah terdaftar pada akun mitra lain.");
                }

                if ($this->pelangganAccountService->findDuplicateNpwp($npwpInput, null, (int) $user->id_user)) {
                    return redirect()->back()->withInput()
                        ->with('error', "Data duplikat terdeteksi! NPWP {$npwpInput} sudah terdaftar pada perusahaan lain di sistem TERA.");
                }

                $pelangganExist = Pelanggan::where('id_user', $user->id_user)
                    ->whereRaw('LOWER(TRIM(nama_perusahaan)) = ?', [strtolower($namaPt)])
                    ->first();

                if ($pelangganExist) {
                    $idPelanggan = $pelangganExist->id_pelanggan;
                    $pelangganExist->update([
                        'npwp'          => $npwpInput ?: $pelangganExist->npwp,
                        'pic_nama'      => $picInput ?: $pelangganExist->pic_nama,
                        'pic_telepon'   => $telpInput ?: $pelangganExist->pic_telepon,
                        'pic_email'     => $validated['pic_email'] ?: $pelangganExist->pic_email,
                        'alamat_kantor' => $pelangganExist->alamat_kantor ?: $validated['lokasi_site'],
                    ]);
                } elseif (
                    $activePel
                    && (int) $activePel->id_user === (int) $user->id_user
                    && !$activePel->kontrakSewa()->exists()
                    && !$activePel->rentalRequests()->exists()
                    && (strcasecmp(trim((string) $activePel->nama_perusahaan), trim((string) $user->nama)) === 0 || trim((string) $activePel->pic_telepon) === '-' || empty($activePel->npwp))
                ) {
                    $activePel->update([
                        'nama_perusahaan' => $namaPt,
                        'npwp'            => $npwpInput,
                        'pic_nama'        => $picInput,
                        'pic_telepon'     => $telpInput,
                        'pic_email'       => $validated['pic_email'] ?: ($user->email ?? $activePel->pic_email),
                        'alamat_kantor'   => $validated['lokasi_site'],
                        'status_aktif'    => 'Aktif',
                    ]);
                    $idPelanggan = $activePel->id_pelanggan;
                } else {
                    $newPelanggan = Pelanggan::create([
                        'id_user'         => $user->id_user,
                        'nama_perusahaan' => $namaPt,
                        'npwp'            => $npwpInput,
                        'pic_nama'        => $picInput,
                        'pic_telepon'     => $telpInput,
                        'pic_email'       => $validated['pic_email'] ?: ($user->email ?? ''),
                        'alamat_kantor'   => $validated['lokasi_site'],
                        'status_aktif'    => 'Aktif',
                        'catatan'         => 'Terdaftar dari pengajuan Portal Klien oleh ' . ($user->displayName ?? 'Klien'),
                    ]);
                    $idPelanggan = $newPelanggan->id_pelanggan;
                }
            } elseif ($activePel) {
                $missingFields = $this->clientPortalService->getIncompleteProfileFields($activePel);
                if (!empty($missingFields)) {
                    return redirect()->route('profile.edit', ['from' => 'keranjang'])
                        ->with('warning', 'Sebelum mengajukan permohonan sewa, Anda wajib melengkapi data profil akun perusahaan terlebih dahulu: ' . implode(', ', $missingFields) . '.');
                }
                $idPelanggan = $activePel->id_pelanggan;
            } else {
                return redirect()->route('profile.edit', ['from' => 'keranjang'])
                    ->with('warning', 'Sebelum mengajukan permohonan sewa, Anda wajib melengkapi data profil akun perusahaan (Nama Perusahaan, NPWP, No. WhatsApp, dan Alamat Kantor) terlebih dahulu.');
            }
        }

        if ($idPelanggan) {
            session([
                'client_active_pelanggan_id' => $idPelanggan,
                'client_active_user_id'      => $user ? $user->id_user : null,
            ]);
        }

        $tipeTransaksi = $validated['tipe_transaksi'] ?? 'Sewa';
        if ($tipeTransaksi === 'Jual Lepas') {
            $skemaPembayaran = 'Lunas';
        } else {
            $skemaInput = $validated['skema_pembayaran'] ?? 'Bulanan';
            $skemaPembayaran = in_array($skemaInput, ['Bulanan', 'Termin'], true) ? $skemaInput : 'Bulanan';
        }

        $biayaOtc    = 0.0;
        $durasiCheck = $tipeTransaksi === 'Jual Lepas' ? 1 : (int) ($validated['durasi_sewa_bulan'] ?? 12);

        $recentDupReq = RentalRequest::where('id_pelanggan', $idPelanggan)
            ->whereRaw('LOWER(TRIM(lokasi_site)) = ?', [strtolower(trim((string) $validated['lokasi_site']))])
            ->where('tipe_transaksi', $tipeTransaksi)
            ->where('durasi_sewa_bulan', $durasiCheck)
            ->where('created_at', '>=', now()->subSeconds(60))
            ->whereNotIn('status', ['Dibatalkan', 'Kalah'])
            ->first();
        if ($recentDupReq) {
            return redirect()->route('pelanggan.permintaan.show', $recentDupReq->id_request)
                ->with('warning', "Pengajuan duplikat dicegah! Permohonan sewa yang sama baru saja tercatat dengan nomor {$recentDupReq->nomor_request}.");
        }
        $durasi = ($tipeTransaksi === 'Jual Lepas') ? 1 : max(6, min(60, (int) ($validated['durasi_sewa_bulan'] ?? 12)));

        DB::beginTransaction();
        try {
            $estimasiBulanan = 0;
            foreach ($cart as $item) {
                $hargaSatuan = ($tipeTransaksi === 'Jual Lepas')
                    ? ($item['harga_jual'] ?? ($item['harga_sewa'] * 24))
                    : $item['harga_sewa'];
                $estimasiBulanan += ($hargaSatuan * $item['jumlah']);
            }
            $estimasiTotal = (($tipeTransaksi === 'Jual Lepas') ? $estimasiBulanan : ($estimasiBulanan * $durasi)) + $biayaOtc;

            $generatedReq = $this->kontrakLifecycleService->generateNomorRequest($tipeTransaksi);
            $nomorRequest = $generatedReq['nomor'];
            $nextNum      = $generatedReq['sequence'];

            $rentalRequest = RentalRequest::create([
                'nomor_request'          => $nomorRequest,
                'tipe_transaksi'         => $tipeTransaksi,
                'skema_pembayaran'       => $skemaPembayaran,
                'id_user'                => $user->id_user,
                'id_pelanggan'           => $idPelanggan,
                'status'                 => 'Baru',
                'tahap_proses'           => 'Permohonan Sewa Diajukan (Menunggu Persetujuan Admin TERA)',
                'lokasi_site'            => $validated['lokasi_site'],
                'durasi_sewa_bulan'      => $durasi,
                'estimasi_nilai_bulanan' => $estimasiBulanan,
                'estimasi_total'         => $estimasiTotal,
                'angsuran_bulanan'       => $estimasiBulanan,
                'biaya_otc'              => $biayaOtc,
                'catatan_pelanggan'      => $validated['catatan_pelanggan'] ?? null,
            ]);

            foreach ($cart as $item) {
                $hargaSatuan = ($tipeTransaksi === 'Jual Lepas')
                    ? ($item['harga_jual'] ?? ($item['harga_sewa'] * 24))
                    : $item['harga_sewa'];

                RentalRequestItem::create([
                    'id_request'          => $rentalRequest->id_request,
                    'id_unit'             => $item['id_unit'] ?? null,
                    'nama_unit_snapshot'  => $item['nama_unit'],
                    'kode_unit_snapshot'  => $item['kode_unit'] ?? null,
                    'harga_sewa_snapshot' => $hargaSatuan,
                    'jumlah'              => $item['jumlah'],
                    'subtotal_per_bulan'  => $hargaSatuan * $item['jumlah'],
                    'catatan'             => $item['kategori'] ?? null,
                ]);
            }

            ProyekPenawaran::create([
                'id_request'        => $rentalRequest->id_request,
                'nomor_penawaran'   => 'QUO/' . date('Ym') . '/' . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT),
                'tanggal_penawaran' => now(),
                'nilai_penawaran'   => $estimasiTotal,
                'status_lelang'     => 'Menunggu',
            ]);

            ProyekInstalasi::create([
                'id_request'       => $rentalRequest->id_request,
                'lokasi_instalasi' => $validated['lokasi_site'],
                'status_instalasi' => 'Belum Dimulai',
            ]);

            $namaKlienLog = $rentalRequest->pelanggan ? $rentalRequest->pelanggan->nama_perusahaan : ($user->displayName ?? 'Klien');
            ActivityLog::catat(
                $rentalRequest->id_request,
                null,
                'Pengajuan Baru (Portal Klien)',
                "Mitra {$namaKlienLog} mengajukan {$tipeTransaksi} ({$nomorRequest}) lokasi {$validated['lokasi_site']} senilai Rp " . number_format($estimasiTotal, 0, ',', '.') . "."
            );

            DB::commit();

            if (!$request->filled('id_unit_direct')) {
                session()->forget('cart');
            }

            $rentalRequest->load(['items', 'pelanggan']);
            $waUrl = $this->clientPortalService->generateOrderWhatsAppUrl($rentalRequest);

            return redirect()->route('pelanggan.permintaan.show', $rentalRequest->id_request)
                ->with('success', "Pengajuan {$nomorRequest} berhasil dikirim.")
                ->with('wa_redirect_url', $waUrl)
                ->with('wa_redirect_label', 'Chat WA Admin')
                ->with('auto_open_wa', $request->boolean('auto_open_wa', false));
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal memproses pengajuan transaksi: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Menampilkan halaman Tracking Detail Transaksi / Proyek Pelanggan.
     */
    public function show($id)
    {
        $requestData = RentalRequest::with([
            'items.unit',
            'pelanggan',
            'penawaran',
            'instalasi',
            'kontrak.pembayaranInvoice.detailPembayaran',
            'kontrak.addenda.items.unit',
            'addenda.items.unit',
            'invoices.detailPembayaran',
            'dokumen',
            'activityLogs',
        ])->find($id);

        if (!$requestData) {
            $kontrak = KontrakSewa::findOrFail($id);
            if ($kontrak->id_request) {
                return redirect()->route('pelanggan.permintaan.show', $kontrak->id_request);
            }
            abort(404);
        }

        if (!$this->clientPortalService->ownsRentalRequest($requestData)) {
            abort(403, 'Anda tidak memiliki akses ke data transaksi ini.');
        }

        $waOrderUrl = $this->clientPortalService->generateOrderWhatsAppUrl($requestData);
        $adminWa    = config('tera.admin_wa_number', '+62 815-9507-569');
        $activePel  = $this->clientPortalService->getActivePelanggan();
        $availableUnits = Unit::publik($activePel)->where('stok', '>', 0)->orderBy('nama_unit')->get();
        $autoTrfCode = $this->clientPortalService->generateTransferCode();

        $isSlaEligible = $requestData->kontrak
            && in_array($requestData->kontrak->status_kontrak, ['Aktif', 'Berakhir'], true);
        $canSubmitSla = $requestData->kontrak && $requestData->kontrak->status_kontrak === 'Aktif';

        $slaPolicies = $this->slaService->ensureDefaultPolicies();
        $this->slaService->syncAllOpenTickets();
        $slaKategoriList = $this->slaService->getKategoriList();

        if ($isSlaEligible) {
            $requestData->kontrak->refresh();
            $contractSlaTickets = SlaTicket::with(['unit', 'policy', 'logs'])
                ->where('id_kontrak', $requestData->id_kontrak)
                ->orderByRaw("CASE WHEN status IN ('Terbuka','Direspon','Dalam Penanganan','Penggantian Unit') THEN 0 ELSE 1 END")
                ->orderBy('created_at', 'desc')
                ->get();
        } else {
            $contractSlaTickets = collect();
        }

        $contractSlaMetrics = $this->slaService->computeMetrics($contractSlaTickets);
        $contractSlaFinancial = $requestData->kontrak
            ? $this->slaService->getContractSlaFinancials($requestData->kontrak)
            : null;
        if ($contractSlaFinancial) {
            $contractSlaMetrics['compliance_persen'] = $contractSlaFinancial['sla_persen'];
        }

        $hasNewPenawaranUpdate = false;
        $penawaranNotifSummary = null;
        if ($requestData->penawaran && $requestData->penawaran->client_notif_unread) {
            $hasNewPenawaranUpdate = true;
            $penawaranNotifSummary = $requestData->penawaran->client_notif_summary;
            $requestData->penawaran->update(['client_notif_unread' => false]);
        }

        return view('pelanggan.permintaan.show', compact(
            'requestData',
            'waOrderUrl',
            'adminWa',
            'availableUnits',
            'autoTrfCode',
            'slaPolicies',
            'slaKategoriList',
            'contractSlaTickets',
            'contractSlaMetrics',
            'contractSlaFinancial',
            'isSlaEligible',
            'canSubmitSla',
            'hasNewPenawaranUpdate',
            'penawaranNotifSummary'
        ));
    }

    /**
     * Persetujuan permohonan sewa hanya dapat dilakukan oleh Admin.
     */
    public function setujuiPenawaran(Request $request, $id)
    {
        return redirect()->back()
            ->with('error', 'Persetujuan permohonan sewa hanya dapat dilakukan oleh Admin PT Utama Telekomindo.');
    }

    /**
     * Pelanggan mengajukan perpanjangan masa sewa ke Admin.
     */
    public function ajukanPerpanjangan(Request $request, $id)
    {
        $req = RentalRequest::with(['kontrak', 'pelanggan'])->findOrFail($id);
        if (!$this->clientPortalService->ownsRentalRequest($req)) {
            abort(403, 'Anda tidak memiliki akses ke kontrak ini.');
        }

        $durasiTambahan = max(6, min(60, (int) $request->input('durasi_tambahan', 6)));
        $catatan = trim($request->input('catatan_perpanjangan', ''));
        $namaPt = $req->pelanggan ? $req->pelanggan->nama_perusahaan : $req->nama_klien;
        $noRef = $req->kontrak ? $req->kontrak->nomor_kontrak : $req->nomor_request;

        ActivityLog::catat(
            $req->id_request,
            $req->id_kontrak,
            'Permohonan Perpanjangan Sewa (Klien)',
            "Mitra {$namaPt} mengajukan perpanjangan masa sewa kontrak {$noRef} selama {$durasiTambahan} bulan. Catatan: " . ($catatan ?: '-')
        );

        $adminWa = config('tera.admin_wa_number', '+62 815-9507-569');
        $msg = "*PENGAJUAN PERPANJANGAN KONTRAK SEWA - TERA PORTAL*\n"
             . "*{$namaPt}*\n"
             . "--------------------------------------------------\n\n"
             . "Halo Tim Admin *PT Utama Telekomindo*,\n"
             . "Kami mengajukan perpanjangan masa sewa untuk kontrak/proyek *{$noRef}*:\n\n"
             . "• *Tambahan Durasi* : {$durasiTambahan} Bulan\n"
             . "• *Lokasi Site*     : {$req->lokasi_site}\n"
             . ($catatan ? "• *Catatan*         : {$catatan}\n" : "")
             . "\nMohon informasi addendum / perpanjangan kontraknya. Terima kasih.";

        $waUrl = $this->whatsAppService->getClickToChatUrl($adminWa, $msg);

        return redirect()->back()
            ->with('success', "Perpanjangan sewa ({$durasiTambahan} bulan) berhasil diajukan.")
            ->with('wa_redirect_url', $waUrl)
            ->with('wa_redirect_label', 'Chat WA Admin');
    }

    /**
     * Pelanggan mengajukan Addendum Kontrak ke Admin TERA.
     */
    public function ajukanAddendum(StoreClientAddendumRequest $request, $id)
    {
        $proyek = RentalRequest::with(['kontrak', 'pelanggan'])->findOrFail($id);
        if (!$this->clientPortalService->ownsRentalRequest($proyek)) {
            abort(403, 'Anda tidak memiliki akses ke kontrak ini.');
        }
        $kontrak = $proyek->kontrak;

        $validated = $request->validated();

        $filePath = null;
        if ($request->hasFile('file_dokumen')) {
            $filePath = $request->file('file_dokumen')->store('dokumen_addendum', 'local');
        }

        $durasi = max(1, (int) ($validated['durasi_bulan'] ?? ($kontrak ? max(1, $kontrak->sisa_bulan) : 1)));
        $totalUnit = max(0, (int) ($validated['total_unit'] ?? 0));
        $tambahanBulanan = (float) ($validated['perkiraan_biaya'] ?? 0);

        $unitKatalog = null;
        if (!empty($validated['id_unit'])) {
            $unitKatalog = Unit::find($validated['id_unit']);
            if ($unitKatalog && $tambahanBulanan <= 0 && $totalUnit > 0) {
                $tambahanBulanan = (float) $unitKatalog->harga_sewa * $totalUnit;
            }
        }

        $totalNilaiAddendum = $tambahanBulanan * $durasi;
        $nomorAddendum = KontrakAddendum::generateNomorAddendum($kontrak, $proyek);
        $tglEfektif = Carbon::parse($validated['tanggal_efektif']);
        $tglSelesai = $tglEfektif->copy()->addMonths($durasi)->subDay();
        $idKontrakTarget = $kontrak ? $kontrak->id_kontrak : ($proyek->id_kontrak ?: null);

        if ($idKontrakTarget === null) {
            $this->ensureAddendumKontrakColumnNullable();
        }

        DB::beginTransaction();
        try {
            $addendum = KontrakAddendum::create([
                'id_kontrak'           => $idKontrakTarget,
                'id_request'           => $proyek->id_request,
                'nomor_addendum'       => $nomorAddendum,
                'judul_addendum'       => $validated['judul_addendum'],
                'tanggal_efektif'      => $tglEfektif->format('Y-m-d'),
                'tanggal_selesai'      => $tglSelesai->format('Y-m-d'),
                'durasi_bulan'         => $durasi,
                'total_unit'           => $totalUnit,
                'tambahan_bulanan'     => $tambahanBulanan,
                'total_nilai_addendum' => $totalNilaiAddendum,
                'status_addendum'      => 'Menunggu Review',
                'catatan'              => $validated['catatan'] ?? null,
                'file_dokumen'         => $filePath,
                'id_user'              => auth()->id(),
            ]);

            if ($unitKatalog && $totalUnit > 0) {
                RentalRequestItem::create([
                    'id_request'          => $proyek->id_request,
                    'id_addendum'         => $addendum->id_addendum,
                    'id_unit'             => $unitKatalog->id_unit,
                    'nama_unit_snapshot'  => $unitKatalog->nama_unit,
                    'kode_unit_snapshot'  => $unitKatalog->kode_unit,
                    'harga_sewa_snapshot' => $unitKatalog->harga_sewa,
                    'jumlah'              => $totalUnit,
                    'subtotal_per_bulan'  => $unitKatalog->harga_sewa * $totalUnit,
                    'catatan'             => 'Diajukan Klien (Menunggu Review Admin)',
                ]);
            }

            $namaPt = $proyek->pelanggan ? $proyek->pelanggan->nama_perusahaan : ($proyek->nama_klien ?: 'Klien');
            ActivityLog::catat(
                $proyek->id_request,
                $kontrak ? $kontrak->id_kontrak : null,
                'Pengajuan Adendum (Portal Klien)',
                "Klien {$namaPt} mengajukan Adendum ({$nomorAddendum}): {$validated['judul_addendum']} (+{$totalUnit} Unit, Durasi {$durasi} Bulan). Menunggu review Admin TERA."
            );

            DB::commit();

            $adminWa = config('tera.admin_wa_number', '+62 815-9507-569');
            $refKontrak = $kontrak ? $kontrak->nomor_kontrak : $proyek->nomor_request;
            $msg = "*PENGAJUAN ADENDUM KONTRAK SEWA - TERA PORTAL*\n"
                 . "*{$namaPt}*\n"
                 . "--------------------------------------------------\n\n"
                 . "Halo Admin TERA,\n"
                 . "Kami telah mengajukan Adendum Kontrak baru di Portal Klien:\n\n"
                 . "• *No. Adendum*    : {$nomorAddendum}\n"
                 . "• *Kontrak Induk*  : {$refKontrak}\n"
                 . "• *Perihal*        : {$validated['judul_addendum']}\n"
                 . "• *Tgl Efektif*    : " . $tglEfektif->format('d/m/Y') . "\n"
                 . "• *Tambahan Unit*  : +{$totalUnit} Unit" . ($unitKatalog ? " ({$unitKatalog->nama_unit})" : "") . "\n"
                 . "• *Durasi*         : {$durasi} Bulan\n"
                 . ($tambahanBulanan > 0 ? "• *Est. Bulanan*   : Rp " . number_format($tambahanBulanan, 0, ',', '.') . "/bln\n" : "")
                 . (!empty($validated['catatan']) ? "• *Catatan*        : {$validated['catatan']}\n" : "")
                 . "\nMohon dapat ditinjau dan disetujui di Dashboard Admin TERA. Terima kasih.";

            $waUrl = $this->whatsAppService->getClickToChatUrl($adminWa, $msg);

            return redirect()->back()
                ->with('success', "Adendum {$nomorAddendum} berhasil dikirim.")
                ->with('wa_redirect_url', $waUrl)
                ->with('wa_redirect_label', 'Chat WA Admin');
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal mengajukan adendum: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Pastikan kolom kontrak_addendum.id_kontrak mengizinkan NULL pada database produksi
     * jika migrasi 2026_11_30_000001 belum sempat dijalankan secara manual.
     */
    private function ensureAddendumKontrakColumnNullable(): void
    {
        try {
            $driver = DB::getDriverName();
            if ($driver === 'pgsql') {
                $col = DB::selectOne(
                    "SELECT is_nullable FROM information_schema.columns WHERE table_schema = current_schema() AND table_name = 'kontrak_addendum' AND column_name = 'id_kontrak'"
                );
                if ($col && strtoupper((string) $col->is_nullable) === 'NO') {
                    DB::statement('ALTER TABLE kontrak_addendum ALTER COLUMN id_kontrak DROP NOT NULL');
                }
            } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
                $col = DB::selectOne(
                    "SELECT IS_NULLABLE AS is_nullable FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'kontrak_addendum' AND column_name = 'id_kontrak'"
                );
                if ($col && strtoupper((string) $col->is_nullable) === 'NO') {
                    DB::statement('ALTER TABLE `kontrak_addendum` MODIFY COLUMN `id_kontrak` BIGINT UNSIGNED NULL');
                }
            }
        } catch (\Throwable $e) {
            // Biarkan error transaksi normal yang melaporkan jika DDL tidak diizinkan
        }
    }
}
