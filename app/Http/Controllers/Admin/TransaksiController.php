<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApproveRentalRequestRequest;
use App\Http\Requests\Admin\StoreTransaksiRequest;
use App\Http\Requests\Admin\UpdateTransaksiRequest;
use App\Http\Resources\KontrakDetailResource;
use App\Models\ActivityLog;
use App\Models\KontrakAddendum;
use App\Models\KontrakSewa;
use App\Models\Pelanggan;
use App\Models\PembayaranInvoice;
use App\Models\ProyekDokumen;
use App\Models\ProyekInstalasi;
use App\Models\ProyekPenawaran;
use App\Models\RentalRequest;
use App\Models\RentalRequestItem;
use App\Models\SlaTicket;
use App\Models\Unit;
use App\Services\KontrakLifecycleService;
use App\Services\SlaAutomationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TransaksiController extends Controller
{
    public function __construct(
        private readonly KontrakLifecycleService $kontrakLifecycleService,
        private readonly SlaAutomationService $slaService
    ) {}

    /**
     * Menampilkan daftar transaksi kontrak sewa, jual lepas, permohonan masuk, & tab Monitoring SLA.
     */
    public function index(Request $request)
    {
        $currentTab = $request->input('tab', 'sewa');
        if (!in_array($currentTab, ['sewa', 'jual_lepas', 'sla'], true)) {
            $currentTab = 'sewa';
        }
        $statusFilter = $request->input('status', 'Semua');
        $search       = $request->input('search');

        $unlinkedMenang = RentalRequest::with(['items.unit', 'pelanggan', 'penawaran'])
            ->whereIn('status', ['Menang', 'Instalasi', 'Aktif'])
            ->whereNull('id_kontrak')
            ->get();
        foreach ($unlinkedMenang as $m) {
            $this->kontrakLifecycleService->pastikanKontrakUntukMenang($m);
        }

        $staleCancelled = RentalRequest::with(['items.unit', 'kontrak', 'pelanggan'])
            ->whereIn('status', ['Kalah', 'Dibatalkan'])
            ->whereHas('kontrak', function ($q) {
                $q->whereIn('status_kontrak', ['Aktif', 'Menunggu']);
            })
            ->get();
        foreach ($staleCancelled as $sc) {
            $this->kontrakLifecycleService->batalkanKontrakDanKembalikanStok($sc);
        }

        $kontrakQuery = KontrakSewa::with(['pelanggan', 'pembayaranInvoice', 'pembuat', 'rentalRequest']);

        if ($currentTab === 'jual_lepas') {
            $kontrakQuery->where('tipe_transaksi', 'Jual Lepas');
        } else {
            $kontrakQuery->where(function ($q) {
                $q->where('tipe_transaksi', 'Sewa')->orWhereNull('tipe_transaksi');
            });
        }

        if ($statusFilter !== 'Semua' && in_array($statusFilter, ['Aktif', 'Berakhir', 'Menunggu', 'Dibatalkan'])) {
            $kontrakQuery->where('status_kontrak', $statusFilter);
        }

        if (!empty($search)) {
            $kontrakQuery->where(function ($q) use ($search) {
                $q->where('nomor_kontrak', 'like', "%{$search}%")
                  ->orWhere('judul_proyek', 'like', "%{$search}%")
                  ->orWhere('lokasi_site', 'like', "%{$search}%")
                  ->orWhere('sumber_transaksi', 'like', "%{$search}%")
                  ->orWhere('nomor_po', 'like', "%{$search}%")
                  ->orWhereHas('pelanggan', function ($pq) use ($search) {
                      $pq->where('nama_perusahaan', 'like', "%{$search}%")
                         ->orWhere('pic_nama', 'like', "%{$search}%")
                         ->orWhere('npwp', 'like', "%{$search}%");
                  });
            });
        }

        $perPageKontrak = in_array((int) $request->input('per_page_kontrak'), [5, 10, 25, 50, 100]) ? (int) $request->input('per_page_kontrak') : 10;
        $transaksi = $kontrakQuery->orderBy('created_at', 'desc')->paginate($perPageKontrak, ['*'], 'page_kontrak')->withQueryString();

        $requestQuery = RentalRequest::with(['pelanggan', 'user', 'items', 'kontrak', 'penawaran']);
        if ($currentTab === 'jual_lepas') {
            $requestQuery->where('tipe_transaksi', 'Jual Lepas');
        } else {
            $requestQuery->where(function ($q) {
                $q->where('tipe_transaksi', 'Sewa')->orWhereNull('tipe_transaksi');
            });
        }

        if ($statusFilter !== 'Semua' && in_array($statusFilter, ['Baru', 'Ditinjau', 'Penawaran', 'Menang', 'Kalah', 'Instalasi', 'Aktif', 'Selesai', 'Dibatalkan'])) {
            $requestQuery->where('status', $statusFilter);
        } else {
            $requestQuery->whereNull('id_kontrak')
                         ->whereIn('status', ['Baru', 'Ditinjau', 'Penawaran']);
        }

        if (!empty($search)) {
            $requestQuery->where(function ($q) use ($search) {
                $q->where('nomor_request', 'like', "%{$search}%")
                  ->orWhere('lokasi_site', 'like', "%{$search}%")
                  ->orWhere('tahap_proses', 'like', "%{$search}%")
                  ->orWhereHas('pelanggan', function ($pq) use ($search) {
                      $pq->where('nama_perusahaan', 'like', "%{$search}%")
                         ->orWhere('pic_nama', 'like', "%{$search}%");
                  })
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('nama', 'like', "%{$search}%")
                         ->orWhere('username', 'like', "%{$search}%");
                  });
            });
        }

        $perPageRequest = in_array((int) $request->input('per_page_request'), [5, 10, 25, 50, 100]) ? (int) $request->input('per_page_request') : 10;
        $rentalRequests = $requestQuery->orderBy('created_at', 'desc')->paginate($perPageRequest, ['*'], 'page_request')->withQueryString();

        $sewaScope = fn ($q) => $q->where('tipe_transaksi', 'Sewa')->orWhereNull('tipe_transaksi');

        $totalKontrak       = KontrakSewa::where($sewaScope)->count();
        $kontrakAktif       = KontrakSewa::where($sewaScope)->where('status_kontrak', 'Aktif')->count();
        $menungguPembayaran = KontrakSewa::where($sewaScope)->where('status_kontrak', 'Menunggu')->count();
        $kontrakBerakhir    = KontrakSewa::where($sewaScope)->where('status_kontrak', 'Berakhir')->count();
        $totalNilaiKontrak  = KontrakSewa::where($sewaScope)->sum('nilai_kontrak');
        $totalPermintaan    = RentalRequest::where($sewaScope)->whereNull('id_kontrak')->whereIn('status', ['Baru', 'Ditinjau', 'Penawaran'])->count();
        $permintaanBaru     = RentalRequest::where($sewaScope)->whereNull('id_kontrak')->where('status', 'Baru')->count();

        $totalJualLepas      = KontrakSewa::where('tipe_transaksi', 'Jual Lepas')->count();
        $jualLunas           = KontrakSewa::where('tipe_transaksi', 'Jual Lepas')->whereIn('status_kontrak', ['Aktif', 'Berakhir'])->count();
        $jualMenunggu        = KontrakSewa::where('tipe_transaksi', 'Jual Lepas')->where('status_kontrak', 'Menunggu')->count();
        $totalNilaiJualLepas = KontrakSewa::where('tipe_transaksi', 'Jual Lepas')->sum('nilai_kontrak');

        $availablePelanggan = Pelanggan::where('status_aktif', 'Aktif')->orderBy('nama_perusahaan')->get();
        $availableUnits     = Unit::orderByRaw("CASE WHEN status_unit = 'Tersedia' THEN 1 ELSE 2 END")->orderBy('nama_unit')->get();

        $slaPolicies = $this->slaService->ensureDefaultPolicies();
        $this->slaService->syncAllOpenTickets();

        $allSlaTickets = SlaTicket::with(['pelanggan', 'kontrak', 'unit', 'policy', 'pelapor', 'penangan', 'logs'])
            ->orderByRaw("CASE WHEN status IN ('Terbuka','Direspon','Dalam Penanganan','Penggantian Unit') THEN 0 ELSE 1 END")
            ->orderBy('batas_selesai_at', 'asc')
            ->orderBy('id_sla', 'desc')
            ->get();

        $slaMetrics = $this->slaService->computeMetrics($allSlaTickets);

        $contractSlaMap = [];
        foreach ($allSlaTickets->whereNotNull('id_kontrak')->groupBy('id_kontrak') as $idKontrak => $groupTickets) {
            $contractSlaMap[$idKontrak] = $this->slaService->computeMetrics($groupTickets);
        }

        $slaStatusFilter   = $request->input('sla_status', $currentTab === 'sla' ? $request->input('status', 'Semua') : 'Semua');
        $slaPriorityFilter = $request->input('sla_prioritas', $request->input('prioritas', 'Semua'));
        $slaSearch         = trim((string) ($currentTab === 'sla' ? ($search ?? '') : $request->input('sla_search', '')));

        $slaTickets = $allSlaTickets->filter(function ($t) use ($slaStatusFilter, $slaPriorityFilter, $slaSearch) {
            if ($slaStatusFilter === 'Aktif' && !$t->is_open) {
                return false;
            } elseif ($slaStatusFilter === 'Breach' && !$t->is_breached) {
                return false;
            } elseif (!in_array($slaStatusFilter, ['Semua', 'Aktif', 'Breach'], true) && $t->status !== $slaStatusFilter) {
                return false;
            }

            if ($slaPriorityFilter !== 'Semua' && $t->prioritas !== $slaPriorityFilter) {
                return false;
            }

            if ($slaSearch !== '') {
                $haystack = strtolower(
                    $t->nomor_tiket . ' ' .
                    $t->judul . ' ' .
                    $t->kategori_gangguan . ' ' .
                    ($t->lokasi_site ?? '') . ' ' .
                    ($t->pelanggan->nama_perusahaan ?? '') . ' ' .
                    ($t->kontrak->nomor_kontrak ?? '') . ' ' .
                    ($t->unit->nama_unit ?? '')
                );
                if (!str_contains($haystack, strtolower($slaSearch))) {
                    return false;
                }
            }

            return true;
        });

        $slaKontrakList  = KontrakSewa::with('pelanggan')
            ->where('status_kontrak', 'Aktif')
            ->where($sewaScope)
            ->orderBy('id_kontrak', 'desc')
            ->get();
        $slaKategoriList = $this->slaService->getKategoriList();

        $contractSlaFinancials = [];
        $totalPotonganSlaBulanan = 0.0;
        $totalPotonganSlaKontrak = 0.0;
        foreach ($slaKontrakList as $sk) {
            $fin = $this->slaService->getContractSlaFinancials($sk);
            $contractSlaFinancials[$sk->id_kontrak] = $fin;
            $totalPotonganSlaBulanan += $fin['potongan_bulanan'];
            $totalPotonganSlaKontrak += $fin['potongan_total'];
        }
        foreach ($transaksi as $tr) {
            if (!isset($contractSlaFinancials[$tr->id_kontrak])) {
                $contractSlaFinancials[$tr->id_kontrak] = $this->slaService->getContractSlaFinancials($tr);
            }
        }

        if ($slaKontrakList->isNotEmpty()) {
            $slaMetrics['compliance_persen'] = round(
                collect($contractSlaFinancials)->only($slaKontrakList->pluck('id_kontrak')->all())->avg('sla_persen') ?? 100.0,
                1
            );
        }

        return view('admin.transaksi.index', compact(
            'transaksi',
            'rentalRequests',
            'totalKontrak',
            'kontrakAktif',
            'menungguPembayaran',
            'kontrakBerakhir',
            'totalPermintaan',
            'permintaanBaru',
            'totalNilaiKontrak',
            'totalJualLepas',
            'jualLunas',
            'jualMenunggu',
            'totalNilaiJualLepas',
            'statusFilter',
            'currentTab',
            'search',
            'availablePelanggan',
            'availableUnits',
            'perPageKontrak',
            'perPageRequest',
            'slaPolicies',
            'slaTickets',
            'slaMetrics',
            'contractSlaMap',
            'contractSlaFinancials',
            'totalPotonganSlaBulanan',
            'totalPotonganSlaKontrak',
            'slaStatusFilter',
            'slaPriorityFilter',
            'slaSearch',
            'slaKontrakList',
            'slaKategoriList'
        ));
    }

    /**
     * Menampilkan formulir pembuatan transaksi baru oleh Admin.
     */
    public function create()
    {
        $availablePelanggan = Pelanggan::where('status_aktif', 'Aktif')->orderBy('nama_perusahaan')->get();
        $availableUnits     = Unit::orderByRaw("CASE WHEN is_internal = false OR is_internal IS NULL THEN 0 ELSE 1 END")
            ->orderByRaw("CASE WHEN stok > 0 THEN 0 ELSE 1 END")
            ->orderBy('kategori', 'asc')
            ->orderBy('nama_unit', 'asc')
            ->get();

        $autoNomorKontrak = $this->kontrakLifecycleService->generateNomorKontrak('TERA/KONT');

        return view('admin.transaksi.create', compact('availablePelanggan', 'availableUnits', 'autoNomorKontrak'));
    }

    /**
     * Menyimpan transaksi baru (Sewa -> leads permohonan; Jual Lepas -> langsung aktif & sinkron stok).
     */
    public function store(StoreTransaksiRequest $request)
    {
        $tipe = $request->input('tipe_pengadaan', 'Sewa') === 'Jual Lepas' ? 'Jual Lepas' : 'Sewa';
        $validated = $request->validated();

        $rawItems = json_decode($request->input('items_json', '[]'), true);
        if (!is_array($rawItems) || count($rawItems) === 0) {
            return redirect()->back()->withInput()
                ->with('error', 'Mohon tambahkan minimal 1 perangkat dari Kelola Data Unit.');
        }

        $qtyPerUnit = [];
        $mergedItemsByUnit = [];
        foreach ($rawItems as $it) {
            $uId = isset($it['id_unit']) && is_numeric($it['id_unit']) ? (int) $it['id_unit'] : 0;
            $qty = max(1, (int) ($it['qty'] ?? 1));
            if ($uId <= 0) {
                return redirect()->back()->withInput()
                    ->with('error', 'Setiap perangkat yang diajukan wajib dipilih langsung dari inventaris Kelola Data Unit.');
            }
            $qtyPerUnit[$uId] = ($qtyPerUnit[$uId] ?? 0) + $qty;
            if (isset($mergedItemsByUnit[$uId])) {
                $mergedItemsByUnit[$uId]['qty'] += $qty;
            } else {
                $mergedItemsByUnit[$uId] = [
                    'id_unit'   => $uId,
                    'qty'       => $qty,
                    'tarifSewa' => isset($it['tarifSewa']) ? (float) $it['tarifSewa'] : null,
                    'hargaJual' => isset($it['hargaJual']) ? (float) $it['hargaJual'] : null,
                    'spek'      => $it['spek'] ?? null,
                ];
            }
        }
        $parsedItems = array_values($mergedItemsByUnit);

        $customNoKontrak = trim((string) ($validated['nomor_kontrak'] ?? ''));
        if ($customNoKontrak !== '') {
            $dupNoKontrak = KontrakSewa::whereRaw('LOWER(TRIM(nomor_kontrak)) = ?', [strtolower($customNoKontrak)])->first();
            if ($dupNoKontrak) {
                return redirect()->back()->withInput()
                    ->with('error', "Data duplikat terdeteksi! Nomor kontrak \"{$customNoKontrak}\" sudah terdaftar di database.");
            }
        }

        $cleanJudul = preg_replace('/\s+/', ' ', trim((string) $validated['judul_proyek']));
        $validated['judul_proyek'] = $cleanJudul;
        $dupKontrak = KontrakSewa::where('id_pelanggan', (int) $validated['id_pelanggan'])
            ->whereRaw('LOWER(TRIM(judul_proyek)) = ?', [strtolower($cleanJudul)])
            ->whereDate('tgl_mulai', $validated['tgl_mulai'])
            ->whereDate('tgl_selesai', $validated['tgl_selesai'])
            ->where('status_kontrak', '!=', 'Dibatalkan')
            ->first();
        if ($dupKontrak) {
            return redirect()->back()->withInput()
                ->with('error', "Data kontrak duplikat terdeteksi! Kontrak dengan judul \"{$cleanJudul}\" dan periode yang sama untuk mitra ini sudah terdaftar ({$dupKontrak->nomor_kontrak}).");
        }

        if ($tipe === 'Sewa') {
            if ($request->filled('durasi_bulan')) {
                $durasiSewaBulan = max(6, min(60, (int) $request->input('durasi_bulan')));
            } else {
                $start = Carbon::parse($validated['tgl_mulai']);
                $end   = Carbon::parse($validated['tgl_selesai']);
                $calcMonths = max(1, $start->diffInMonths($end));
                if (($end->day - $start->day + 1) >= 20 || ($end->day >= 28 && $start->day === 1)) {
                    $calcMonths += 1;
                }
                $durasiSewaBulan = max(6, min(60, $calcMonths));
            }
        } else {
            $durasiSewaBulan = 1;
        }

        DB::beginTransaction();
        try {
            $pelanggan = Pelanggan::findOrFail($validated['id_pelanggan']);
            $namaMitra = $pelanggan->nama_perusahaan;

            $unitMap = Unit::whereIn('id_unit', array_keys($qtyPerUnit))->lockForUpdate()->get()->keyBy('id_unit');
            foreach ($qtyPerUnit as $uId => $totalQtyReq) {
                if (!$unitMap->has($uId)) {
                    throw new \RuntimeException("Perangkat dengan ID #{$uId} tidak ditemukan di Kelola Data Unit.");
                }
                $uObj = $unitMap->get($uId);
                if ((int) $uObj->stok < $totalQtyReq) {
                    throw new \RuntimeException("Stok unit \"{$uObj->nama_unit}\" ({$uObj->kode_unit}) di Kelola Data Unit tidak mencukupi. Diminta: {$totalQtyReq} unit, tersedia: {$uObj->stok} unit.");
                }
            }

            $totalUnitTerpasang = 0;
            $estimasiBulananSum = 0;
            $normalizedItems = [];
            foreach ($parsedItems as $pi) {
                $uObj = $unitMap->get($pi['id_unit']);
                $hargaSatuan = ($tipe === 'Sewa')
                    ? ($pi['tarifSewa'] !== null && $pi['tarifSewa'] > 0 ? $pi['tarifSewa'] : (float) $uObj->harga_sewa)
                    : ($pi['hargaJual'] !== null && $pi['hargaJual'] > 0 ? $pi['hargaJual'] : (float) ($uObj->harga_jual ?: ($uObj->harga_sewa * 24)));

                $subtotal = $pi['qty'] * $hargaSatuan;
                $totalUnitTerpasang += $pi['qty'];
                $estimasiBulananSum += $subtotal;

                $normalizedItems[] = [
                    'unit'     => $uObj,
                    'qty'      => $pi['qty'],
                    'harga'    => $hargaSatuan,
                    'subtotal' => $subtotal,
                    'spek'     => $pi['spek'] ?: ($uObj->merk . ' • ' . $uObj->kategori),
                ];
            }

            $generatedReq = $this->kontrakLifecycleService->generateNomorRequest($tipe);
            $nomorReq     = $generatedReq['nomor'];
            $reqNextNum   = $generatedReq['sequence'];

            if ($tipe === 'Sewa') {
                $estimasiTotal = (float) ($validated['nilai_kontrak'] > 0 ? $validated['nilai_kontrak'] : ($estimasiBulananSum * $durasiSewaBulan));
                $angsuranBulanan = $estimasiBulananSum > 0 ? $estimasiBulananSum : round($estimasiTotal / max(1, $durasiSewaBulan), 2);
                $statusPermohonan = $request->input('status_permohonan', 'Baru');
                if (!in_array($statusPermohonan, ['Baru', 'Ditinjau', 'Penawaran'], true)) {
                    $statusPermohonan = 'Baru';
                }

                $tahapProses = match ($statusPermohonan) {
                    'Ditinjau'  => 'Sedang Ditinjau Admin (Evaluasi Tender)',
                    'Penawaran' => 'Penawaran Harga Diajukan (Menunggu Penetapan Pemenang)',
                    default     => 'Permohonan Sewa Baru (Menunggu Penetapan Pemenang Tender)',
                };

                $metaLines = [
                    'Judul Proyek: ' . trim($validated['judul_proyek']),
                    'Periode Usulan: ' . $validated['tgl_mulai'] . ' s/d ' . $validated['tgl_selesai'] . " ({$durasiSewaBulan} Bulan)",
                ];
                if (!empty($validated['pic_lapangan'])) {
                    $metaLines[] = 'PIC Lapangan: ' . $validated['pic_lapangan'] . (!empty($validated['kontak_pic']) ? ' (' . $validated['kontak_pic'] . ')' : '');
                }
                if (!empty($validated['nomor_kontrak'])) {
                    $metaLines[] = 'Usulan No. Kontrak: ' . trim($validated['nomor_kontrak']);
                }
                $metaLines[] = 'Dibuat Oleh Admin: ' . (auth()->user()->displayName ?? 'Admin');

                $rentalRequest = RentalRequest::create([
                    'nomor_request'          => $nomorReq,
                    'tipe_transaksi'         => 'Sewa',
                    'skema_pembayaran'       => 'Bulanan',
                    'id_user'                => $pelanggan->id_user ?: auth()->id(),
                    'id_pelanggan'           => $pelanggan->id_pelanggan,
                    'status'                 => $statusPermohonan,
                    'tahap_proses'           => $tahapProses,
                    'lokasi_site'            => $validated['lokasi_site'] ?: ($pelanggan->alamat_kantor ?: 'Site Operasional'),
                    'durasi_sewa_bulan'      => $durasiSewaBulan,
                    'estimasi_nilai_bulanan' => $angsuranBulanan,
                    'estimasi_total'         => $estimasiTotal,
                    'nilai_dp'               => 0,
                    'angsuran_bulanan'       => $angsuranBulanan,
                    'catatan_pelanggan'      => $validated['catatan'] ?? null,
                    'catatan_internal'       => implode("\n", $metaLines),
                    'id_kontrak'             => null,
                ]);

                foreach ($normalizedItems as $ni) {
                    $uObj = $ni['unit'];
                    RentalRequestItem::create([
                        'id_request'          => $rentalRequest->id_request,
                        'id_unit'             => $uObj->id_unit,
                        'nama_unit_snapshot'  => $uObj->getBaseNamaUnit(),
                        'kode_unit_snapshot'  => $uObj->kode_unit,
                        'harga_sewa_snapshot' => $ni['harga'],
                        'jumlah'              => $ni['qty'],
                        'subtotal_per_bulan'  => $ni['subtotal'],
                        'catatan'             => $ni['spek'],
                    ]);
                }

                ProyekPenawaran::create([
                    'id_request'        => $rentalRequest->id_request,
                    'nomor_penawaran'   => 'QUO/' . date('Ym') . '/' . str_pad((string) $reqNextNum, 4, '0', STR_PAD_LEFT),
                    'tanggal_penawaran' => now(),
                    'nilai_penawaran'   => $estimasiTotal,
                    'status_lelang'     => 'Menunggu',
                    'catatan_penawaran' => $validated['judul_proyek'],
                    'id_admin'          => auth()->id(),
                ]);

                ProyekInstalasi::create([
                    'id_request'              => $rentalRequest->id_request,
                    'tanggal_mulai_rencana'   => $validated['tgl_mulai'],
                    'tanggal_selesai_rencana' => Carbon::parse($validated['tgl_mulai'])->addDays(7),
                    'lokasi_instalasi'        => $rentalRequest->lokasi_site,
                    'status_instalasi'        => 'Belum Dimulai',
                    'id_admin'                => auth()->id(),
                ]);

                ActivityLog::catat(
                    $rentalRequest->id_request,
                    null,
                    'Pengajuan Permohonan Sewa (Admin)',
                    'Admin ' . (auth()->user()->displayName ?? 'Admin') . " mendaftarkan permohonan sewa {$nomorReq} untuk {$namaMitra} ({$totalUnitTerpasang} unit, {$durasiSewaBulan} bulan) ke daftar Permohonan Sewa untuk penentuan pemenang tender."
                );

                DB::commit();

                return redirect()->route('admin.transaksi.index', ['tab' => 'sewa'])
                    ->with('success', "Permohonan sewa {$nomorReq} ({$namaMitra}, {$totalUnitTerpasang} unit) berhasil masuk ke tabel Permohonan Sewa! Klik tombol Piala (Jadikan Pemenang) jika tender dimenangkan untuk menerbitkan kontrak & menyinkronkan alokasi stok.");
            }

            $statusKontrakJual = $request->input('status_kontrak', 'Aktif');
            if (!in_array($statusKontrakJual, ['Aktif', 'Berakhir', 'Menunggu', 'Dibatalkan'], true)) {
                $statusKontrakJual = 'Aktif';
            }

            $autoNomor    = $this->kontrakLifecycleService->generateNomorKontrak('TERA/JUAL');
            $nomorKontrak = $request->filled('nomor_kontrak') ? trim($request->input('nomor_kontrak')) : $autoNomor;
            $nilaiJualTotal = (float) ($validated['nilai_kontrak'] > 0 ? $validated['nilai_kontrak'] : $estimasiBulananSum);

            $kontrak = KontrakSewa::create([
                'id_pelanggan'      => $pelanggan->id_pelanggan,
                'nomor_kontrak'     => $nomorKontrak,
                'tipe_transaksi'    => 'Jual Lepas',
                'skema_pembayaran'  => $request->input('skema_pembayaran', 'Cash 100%'),
                'metode_pengiriman' => $request->input('metode_pengiriman', 'Logistik Dinamis'),
                'nomor_po'          => $request->input('nomor_po'),
                'judul_proyek'      => $validated['judul_proyek'],
                'lokasi_site'       => $validated['lokasi_site'] ?: ($pelanggan->alamat_kantor ?: 'Pengiriman Unit Klien'),
                'pic_lapangan'      => $validated['pic_lapangan'] ?: $pelanggan->pic_nama,
                'kontak_pic'        => $validated['kontak_pic'] ?: $pelanggan->pic_telepon,
                'tgl_mulai'         => $validated['tgl_mulai'],
                'tgl_selesai'       => $validated['tgl_selesai'],
                'durasi_tahun'      => 1,
                'durasi_bulan'      => 1,
                'unit_terpasang'    => $totalUnitTerpasang,
                'nilai_kontrak'     => $nilaiJualTotal,
                'nilai_dp'          => 0,
                'angsuran_bulanan'  => 0,
                'biaya_otc'         => (float) ($validated['biaya_otc'] ?? 0),
                'status_kontrak'    => $statusKontrakJual,
                'sumber_transaksi'  => 'Admin',
                'id_user'           => $pelanggan->id_user ?: auth()->id(),
                'catatan'           => $validated['catatan'] ?? null,
            ]);

            $rentalRequest = RentalRequest::create([
                'nomor_request'          => $nomorReq,
                'tipe_transaksi'         => 'Jual Lepas',
                'skema_pembayaran'       => $kontrak->skema_pembayaran,
                'id_user'                => $pelanggan->id_user ?: auth()->id(),
                'id_pelanggan'           => $pelanggan->id_pelanggan,
                'status'                 => ($statusKontrakJual === 'Aktif') ? 'Aktif' : 'Ditinjau',
                'tahap_proses'           => ($statusKontrakJual === 'Aktif') ? 'Transaksi Jual Lepas Diproses' : 'Menunggu Aktivasi',
                'lokasi_site'            => $kontrak->lokasi_site,
                'durasi_sewa_bulan'      => 1,
                'estimasi_nilai_bulanan' => $nilaiJualTotal,
                'estimasi_total'         => $nilaiJualTotal,
                'nilai_dp'               => 0,
                'angsuran_bulanan'       => 0,
                'catatan_pelanggan'      => $kontrak->catatan,
                'id_kontrak'             => $kontrak->id_kontrak,
            ]);

            $kontrak->id_request = $rentalRequest->id_request;
            $kontrak->save();

            foreach ($normalizedItems as $ni) {
                $uObj = $ni['unit'];
                if ($statusKontrakJual === 'Aktif') {
                    $uObj->kurangiStok((int) $ni['qty'], 'Jual Lepas');
                }
                RentalRequestItem::create([
                    'id_request'          => $rentalRequest->id_request,
                    'id_unit'             => $uObj->id_unit,
                    'nama_unit_snapshot'  => $uObj->getBaseNamaUnit(),
                    'kode_unit_snapshot'  => $uObj->kode_unit,
                    'harga_sewa_snapshot' => $ni['harga'],
                    'jumlah'              => $ni['qty'],
                    'subtotal_per_bulan'  => $ni['subtotal'],
                    'catatan'             => $ni['spek'],
                ]);
            }

            ProyekPenawaran::create([
                'id_request'        => $rentalRequest->id_request,
                'nomor_penawaran'   => 'QUO/' . date('Ym') . '/' . str_pad((string) $reqNextNum, 4, '0', STR_PAD_LEFT),
                'tanggal_penawaran' => now(),
                'nilai_penawaran'   => $nilaiJualTotal,
                'status_lelang'     => 'Menang',
                'id_admin'          => auth()->id(),
            ]);

            ProyekInstalasi::create([
                'id_request'              => $rentalRequest->id_request,
                'tanggal_mulai_rencana'   => $kontrak->tgl_mulai,
                'tanggal_selesai_rencana' => Carbon::parse($kontrak->tgl_mulai)->addDays(7),
                'lokasi_instalasi'        => $kontrak->lokasi_site,
                'status_instalasi'        => ($statusKontrakJual === 'Aktif') ? 'Selesai' : 'Belum Dimulai',
                'id_admin'                => auth()->id(),
            ]);

            PembayaranInvoice::create([
                'id_kontrak'      => $kontrak->id_kontrak,
                'id_request'      => $rentalRequest->id_request,
                'nomor_invoice'   => PembayaranInvoice::generateNomorInvoice(),
                'tipe'            => 'Pelunasan',
                'periode_tagihan' => 'Pelunasan 100% Pembelian Perangkat Tunai',
                'tgl_jatuh_tempo' => date('Y-m-d', strtotime('+7 days')),
                'total_tagihan'   => $nilaiJualTotal,
                'status_bayar'    => 'Menunggu Pembayaran',
            ]);

            ActivityLog::catat(
                $rentalRequest->id_request,
                $kontrak->id_kontrak,
                'Pembuatan Transaksi Jual Lepas',
                "Transaksi Jual Lepas {$kontrak->nomor_kontrak} ({$totalUnitTerpasang} unit) berhasil dibuat oleh Admin " . (auth()->user()->displayName ?? 'Admin') . ' dan stok inventaris telah disinkronkan.'
            );

            DB::commit();

            return redirect()->route('admin.transaksi.index', ['tab' => 'jual_lepas'])
                ->with('success', "Transaksi Jual Lepas {$kontrak->nomor_kontrak} berhasil dibuat dan stok unit di Kelola Data Unit telah disinkronkan!");
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->withInput()->with('error', 'Gagal membuat transaksi: ' . $e->getMessage());
        }
    }

    /**
     * Menampilkan detail kontrak atau mengembalikan payload JSON via KontrakDetailResource.
     */
    public function show($id)
    {
        $kontrak = KontrakSewa::with(['pelanggan', 'pembayaranInvoice.verifikator', 'pembuat'])->findOrFail($id);

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json((new KontrakDetailResource($kontrak))->resolve());
        }

        if ($kontrak->id_request) {
            return redirect()->route('admin.proyek.detail', $kontrak->id_request);
        }

        return view('admin.transaksi.show', compact('kontrak'));
    }

    /**
     * Memperbarui rincian transaksi kontrak sewa / jual lepas.
     */
    public function update(UpdateTransaksiRequest $request, $id)
    {
        $kontrak = KontrakSewa::findOrFail($id);
        $validated = $request->validated();

        $cleanNoKontrakUpd = trim((string) ($validated['nomor_kontrak'] ?? ''));
        if ($cleanNoKontrakUpd !== '') {
            $dupNoKontrakUpd = KontrakSewa::where('id_kontrak', '!=', $kontrak->id_kontrak)
                ->whereRaw('LOWER(TRIM(nomor_kontrak)) = ?', [strtolower($cleanNoKontrakUpd)])
                ->first();
            if ($dupNoKontrakUpd) {
                return redirect()->back()->withInput()
                    ->with('error', "Data duplikat terdeteksi! Nomor kontrak \"{$cleanNoKontrakUpd}\" sudah digunakan oleh kontrak lain.");
            }
        }

        DB::beginTransaction();
        try {
            $statusLama = $kontrak->status_kontrak;
            $statusBaru = $validated['status_kontrak'];

            if (empty($validated['durasi_tahun']) || intval($validated['durasi_tahun']) <= 0) {
                $start = Carbon::parse($validated['tgl_mulai']);
                $end = Carbon::parse($validated['tgl_selesai']);
                $diffMonths = max(6, min(60, $start->diffInMonths($end)));
                $validated['durasi_tahun'] = max(1, (int) round($diffMonths / 12));
            } else {
                $validated['durasi_tahun'] = intval($validated['durasi_tahun']);
            }

            $validated['biaya_otc'] = $validated['biaya_otc'] ?? 0;

            $pelanggan = Pelanggan::find($validated['id_pelanggan']);
            if ($pelanggan && $pelanggan->id_user) {
                $validated['id_user'] = $pelanggan->id_user;
            }

            $kontrak->update($validated);

            $req = $kontrak->id_request
                ? RentalRequest::find($kontrak->id_request)
                : null;
            if (!$req) {
                $req = RentalRequest::where('id_kontrak', $kontrak->id_kontrak)->first();
            }

            if ($req) {
                $durasiTahun = intval($kontrak->durasi_tahun ?: 1);
                $durasiBulan = $durasiTahun * 12;
                $nilaiBulanan = ($durasiBulan > 0) ? round($kontrak->nilai_kontrak / $durasiBulan, 2) : $kontrak->nilai_kontrak;

                $reqStatus = match ($statusBaru) {
                    'Aktif'      => 'Aktif',
                    'Berakhir'   => 'Selesai',
                    'Dibatalkan' => 'Dibatalkan',
                    default      => 'Ditinjau',
                };

                $tahapProses = match ($statusBaru) {
                    'Aktif'      => 'Kontrak Aktif & Layanan Berjalan',
                    'Berakhir'   => 'Kontrak Berakhir (Purna Sewa)',
                    'Dibatalkan' => 'Transaksi Dibatalkan',
                    default      => 'Meninjau Pengajuan Kontrak',
                };

                $reqUpdate = [
                    'id_pelanggan'           => $kontrak->id_pelanggan,
                    'tipe_transaksi'         => $kontrak->tipe_transaksi ?: $req->tipe_transaksi,
                    'skema_pembayaran'       => $kontrak->skema_pembayaran ?: $req->skema_pembayaran,
                    'status'                 => $reqStatus,
                    'tahap_proses'           => $tahapProses,
                    'lokasi_site'            => $kontrak->lokasi_site,
                    'durasi_sewa_bulan'      => $durasiBulan,
                    'estimasi_nilai_bulanan' => $nilaiBulanan,
                    'estimasi_total'         => $kontrak->nilai_kontrak,
                    'catatan_pelanggan'      => $kontrak->catatan,
                    'id_kontrak'             => $kontrak->id_kontrak,
                ];
                if ($pelanggan && $pelanggan->id_user) {
                    $reqUpdate['id_user'] = $pelanggan->id_user;
                }
                $req->update($reqUpdate);

                if (!$kontrak->id_request) {
                    $kontrak->id_request = $req->id_request;
                    $kontrak->save();
                }

                if ($req->penawaran) {
                    $req->penawaran->update([
                        'nilai_penawaran'       => $kontrak->nilai_kontrak,
                        'nilai_penawaran_resmi' => $kontrak->nilai_kontrak,
                    ]);
                }

                if ($req->instalasi) {
                    $req->instalasi->update([
                        'lokasi_instalasi' => $kontrak->lokasi_site,
                    ]);
                }
            }

            if ($pelanggan && $statusBaru === 'Aktif' && $req) {
                foreach ($req->items as $item) {
                    if ($item->unit) {
                        $item->unit->tandaiDipinjamMitra(
                            $pelanggan->nama_perusahaan,
                            $kontrak->lokasi_site ?: $item->unit->lokasi,
                            $kontrak->tgl_selesai
                        );
                        $item->update(['nama_unit_snapshot' => $item->unit->nama_unit]);
                    }
                }
            }

            if ($statusLama === 'Aktif' && in_array($statusBaru, ['Berakhir', 'Dibatalkan'])) {
                if ($req) {
                    foreach ($req->items as $it) {
                        if ($it->unit) {
                            $it->unit->kembalikanStok((int) $it->jumlah, $kontrak->tipe_transaksi ?? 'Sewa');
                            $it->unit->lepaskanDariMitra($pelanggan ? $pelanggan->nama_perusahaan : null);
                        }
                    }
                } elseif ($pelanggan) {
                    $rentedUnits = Unit::where('klien_aktif', 'like', '%' . $pelanggan->nama_perusahaan . '%')
                        ->where(function ($q) {
                            $q->where('status_unit', 'Disewa')->orWhere('stok_disewa', '>', 0);
                        })
                        ->get();
                    foreach ($rentedUnits as $ru) {
                        $ru->lepaskanDariMitra($pelanggan->nama_perusahaan);
                    }
                }
            }

            DB::commit();

            $tab = ($kontrak->tipe_transaksi === 'Jual Lepas') ? 'jual_lepas' : 'sewa';

            return redirect()->route('admin.transaksi.index', ['tab' => $tab])
                ->with('success', 'Transaksi ' . $kontrak->nomor_kontrak . ' berhasil diperbarui di database!');
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->withInput()->with('error', 'Gagal memperbarui transaksi: ' . $e->getMessage());
        }
    }

    /**
     * Menghapus transaksi kontrak beserta seluruh data terkait.
     */
    public function destroy($id)
    {
        $kontrak = KontrakSewa::findOrFail($id);
        $nomor = $kontrak->nomor_kontrak;
        $tab = ($kontrak->tipe_transaksi === 'Jual Lepas') ? 'jual_lepas' : 'sewa';

        DB::beginTransaction();
        try {
            $reqIds = array_filter([$kontrak->id_request]);
            $reqsLinked = RentalRequest::where('id_kontrak', $kontrak->id_kontrak)->pluck('id_request')->toArray();
            $allReqIds = array_unique(array_merge($reqIds, $reqsLinked));

            $invoices = PembayaranInvoice::with(['detailPembayaran', 'notificationLogs', 'dokumen'])
                ->where(function ($q) use ($kontrak, $allReqIds) {
                    $q->where('id_kontrak', $kontrak->id_kontrak);
                    if (!empty($allReqIds)) {
                        $q->orWhereIn('id_request', $allReqIds);
                    }
                })->get();
            foreach ($invoices as $inv) {
                $inv->detailPembayaran()->delete();
                $inv->notificationLogs()->delete();
                $inv->dokumen()->delete();
                $inv->delete();
            }

            KontrakAddendum::where(function ($q) use ($kontrak, $allReqIds) {
                $q->where('id_kontrak', $kontrak->id_kontrak);
                if (!empty($allReqIds)) {
                    $q->orWhereIn('id_request', $allReqIds);
                }
            })->delete();

            ProyekDokumen::where(function ($q) use ($kontrak, $allReqIds) {
                $q->where('id_kontrak', $kontrak->id_kontrak);
                if (!empty($allReqIds)) {
                    $q->orWhereIn('id_request', $allReqIds);
                }
            })->delete();

            ActivityLog::where(function ($q) use ($kontrak, $allReqIds) {
                $q->where('id_kontrak', $kontrak->id_kontrak);
                if (!empty($allReqIds)) {
                    $q->orWhereIn('id_request', $allReqIds);
                }
            })->delete();

            if (!empty($allReqIds)) {
                $reqs = RentalRequest::with('items.unit')->whereIn('id_request', $allReqIds)->get();
                foreach ($reqs as $req) {
                    foreach ($req->items as $it) {
                        if ($it->unit && ($kontrak->status_kontrak === 'Aktif' || (int) $it->unit->stok_disewa > 0 || $it->unit->status_unit === 'Disewa')) {
                            $it->unit->kembalikanStok((int) $it->jumlah, $kontrak->tipe_transaksi ?? 'Sewa');
                            $it->unit->lepaskanDariMitra($req->nama_klien);
                        }
                    }
                    $req->items()->delete();
                    $req->penawaran()->delete();
                    $req->instalasi()->delete();
                }
                RentalRequest::whereIn('id_request', $allReqIds)->update(['id_kontrak' => null]);
            }

            $kontrak->update(['id_request' => null]);
            $kontrak->delete();

            if (!empty($allReqIds)) {
                RentalRequest::whereIn('id_request', $allReqIds)->delete();
            }

            DB::commit();
            return redirect()->route('admin.transaksi.index', ['tab' => $tab])
                ->with('success', 'Transaksi kontrak ' . $nomor . ' beserta tagihan & data terkait berhasil dihapus bersih dari database!');
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->route('admin.transaksi.index', ['tab' => $tab])
                ->with('error', 'Gagal menghapus transaksi: ' . $e->getMessage());
        }
    }

    /**
     * Menghapus permohonan sewa masuk (leads/online request).
     */
    public function destroyRequest($id)
    {
        $req = RentalRequest::with('items.unit')->findOrFail($id);
        $nomor = $req->nomor_request;

        DB::beginTransaction();
        try {
            $kontrakId = $req->id_kontrak;

            $invoices = PembayaranInvoice::with(['detailPembayaran', 'notificationLogs', 'dokumen'])
                ->where(function ($q) use ($req, $kontrakId) {
                    $q->where('id_request', $req->id_request);
                    if ($kontrakId) {
                        $q->orWhere('id_kontrak', $kontrakId);
                    }
                })->get();
            foreach ($invoices as $inv) {
                $inv->detailPembayaran()->delete();
                $inv->notificationLogs()->delete();
                $inv->dokumen()->delete();
                $inv->delete();
            }

            KontrakAddendum::where(function ($q) use ($req, $kontrakId) {
                $q->where('id_request', $req->id_request);
                if ($kontrakId) {
                    $q->orWhere('id_kontrak', $kontrakId);
                }
            })->delete();

            ProyekDokumen::where(function ($q) use ($req, $kontrakId) {
                $q->where('id_request', $req->id_request);
                if ($kontrakId) {
                    $q->orWhere('id_kontrak', $kontrakId);
                }
            })->delete();

            ActivityLog::where(function ($q) use ($req, $kontrakId) {
                $q->where('id_request', $req->id_request);
                if ($kontrakId) {
                    $q->orWhere('id_kontrak', $kontrakId);
                }
            })->delete();

            $reqWasAllocated = in_array($req->status, ['Menang', 'Instalasi', 'Aktif'], true) || (bool) $kontrakId;
            foreach ($req->items as $it) {
                if ($it->unit && ($reqWasAllocated || $it->unit->status_unit === 'Disewa') && (int) $it->unit->stok_disewa > 0) {
                    $it->unit->kembalikanStok((int) $it->jumlah, $req->tipe_transaksi ?: 'Sewa');
                    $it->unit->lepaskanDariMitra($req->nama_klien);
                }
            }

            $req->items()->delete();
            $req->penawaran()->delete();
            $req->instalasi()->delete();
            $req->update(['id_kontrak' => null]);

            if ($kontrakId) {
                $kontrak = KontrakSewa::find($kontrakId);
                if ($kontrak) {
                    $kontrak->update(['id_request' => null]);
                    $kontrak->delete();
                }
            }

            $req->delete();

            DB::commit();
            return redirect()->route('admin.transaksi.index')
                ->with('success', "Permohonan sewa {$nomor} berhasil dihapus permanen dari database.");
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->route('admin.transaksi.index')
                ->with('error', 'Gagal menghapus permohonan: ' . $e->getMessage());
        }
    }

    /**
     * Menolak permohonan sewa masuk.
     */
    public function tolakRequest(Request $request, $id)
    {
        $req = RentalRequest::with('items.unit')->findOrFail($id);

        if ($req->id_kontrak) {
            return redirect()->back()->with('error', 'Permohonan ini telah memiliki kontrak aktif dan tidak dapat ditolak langsung.');
        }

        DB::beginTransaction();
        try {
            $alasan = $request->input('alasan_penolakan') ?: $request->input('catatan') ?: 'Permohonan sewa ditolak oleh Admin.';

            $req->status = 'Dibatalkan';
            $req->tahap_proses = 'Permohonan Ditolak oleh Admin: ' . Str::limit($alasan, 50);
            $req->catatan_internal = ($req->catatan_internal ? $req->catatan_internal . "\n" : '') . '[Penolakan Admin ' . now()->format('d/m/Y H:i') . ']: ' . $alasan;
            $req->save();

            ActivityLog::catat(
                $req->id_request,
                null,
                'Permohonan Sewa Ditolak',
                "Permohonan sewa {$req->nomor_request} ditolak oleh Admin. Alasan: {$alasan}"
            );

            DB::commit();

            return redirect()->route('admin.transaksi.index', ['tab' => 'sewa'])
                ->with('success', "Permohonan sewa {$req->nomor_request} berhasil ditolak.");
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal menolak permohonan: ' . $e->getMessage());
        }
    }

    /**
     * Menetapkan Permohonan Sewa sebagai Pemenang dan otomatis menerbitkan Kontrak Sewa resmi.
     */
    public function jadikanPemenangRequest(ApproveRentalRequestRequest $request, $id)
    {
        $req = RentalRequest::with(['items.unit', 'pelanggan', 'penawaran', 'kontrak'])->findOrFail($id);
        $validated = $request->validated();
        $biayaOtc = max(0, (float) ($validated['biaya_otc'] ?? $req->biaya_otc ?? 0));

        DB::beginTransaction();
        try {
            $req->status = 'Aktif';
            $req->biaya_otc = $biayaOtc;
            $req->tahap_proses = $biayaOtc > 0
                ? 'Kontrak Aktif — Tagihan OTC Awal Diterbitkan'
                : 'Kontrak Sewa Aktif / Persiapan Instalasi';
            $req->save();

            if ($req->penawaran) {
                $req->penawaran->status_lelang = 'Menang';
                $req->penawaran->save();
            }

            $kontrak = $this->kontrakLifecycleService->pastikanKontrakUntukMenang($req);
            if ($kontrak) {
                $kontrak->biaya_otc = $biayaOtc;
                $kontrak->status_kontrak = 'Aktif';
                $kontrak->save();
                $this->kontrakLifecycleService->pastikanInvoiceOtc($kontrak, $req);
            }

            DB::commit();

            $noKontrak = $kontrak ? $kontrak->nomor_kontrak : '-';
            $otcMsg = $biayaOtc > 0
                ? ' Tagihan OTC awal Rp ' . number_format($biayaOtc, 0, ',', '.') . ' otomatis diterbitkan.'
                : '';

            return redirect()->route('admin.transaksi.index', ['tab' => 'sewa'])
                ->with('success', "Permohonan {$req->nomor_request} disetujui! Kontrak {$noKontrak} sekarang berstatus Aktif.{$otcMsg}");
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal menetapkan pemenang: ' . $e->getMessage());
        }
    }
}
