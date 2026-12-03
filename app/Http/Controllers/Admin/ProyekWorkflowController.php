<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApproveAddendumRequest;
use App\Http\Requests\Admin\DecommissionProyekRequest;
use App\Http\Requests\Admin\ExtendKontrakRequest;
use App\Http\Requests\Admin\IssueKontrakRequest;
use App\Http\Requests\Admin\StoreAddendumRequest;
use App\Http\Requests\Admin\StoreInstalasiRequest;
use App\Http\Requests\Admin\StorePenawaranRequest;
use App\Http\Requests\Admin\UpdateProyekStatusRequest;
use App\Http\Requests\Admin\UploadProyekDokumenRequest;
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
use App\Models\Unit;
use App\Services\KontrakLifecycleService;
use App\Services\ProyekDocumentService;
use App\Services\SlaAutomationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class ProyekWorkflowController extends Controller
{
    public function __construct(
        private readonly KontrakLifecycleService $kontrakLifecycleService,
        private readonly ProyekDocumentService $documentService,
        private readonly SlaAutomationService $slaService
    ) {}

    /**
     * Menampilkan halaman detail proyek 8 tab lengkap (Pusat Kendali Proyek B2B).
     */
    public function showDetail($id)
    {
        $proyek = RentalRequest::with([
            'items.unit',
            'items.addendum',
            'pelanggan',
            'user',
            'penawaran.admin',
            'instalasi.admin',
            'kontrak.pelanggan',
            'kontrak.pembuat',
            'kontrak.pembayaranInvoice.detailPembayaran',
            'kontrak.addenda.items.unit',
            'addenda.items.unit',
            'invoices.detailPembayaran.verifikator',
            'dokumen.uploader',
            'activityLogs.user',
        ])->find($id);

        if (!$proyek) {
            $kontrak = KontrakSewa::find($id);
            if ($kontrak) {
                if ($kontrak->id_request) {
                    return redirect()->route('admin.proyek.detail', $kontrak->id_request);
                }
                $tipe = $kontrak->tipe_transaksi ?: 'Sewa';
                $generatedReq = $this->kontrakLifecycleService->generateNomorRequest($tipe);
                $durasiBulan = max(1, ($kontrak->durasi_tahun ?: 1) * 12);

                $newReq = RentalRequest::create([
                    'nomor_request'          => $generatedReq['nomor'],
                    'tipe_transaksi'         => $tipe,
                    'skema_pembayaran'       => $kontrak->skema_pembayaran,
                    'id_user'                => $kontrak->id_user ?: auth()->id(),
                    'id_pelanggan'           => $kontrak->id_pelanggan,
                    'status'                 => ($kontrak->status_kontrak === 'Aktif') ? 'Aktif' : 'Ditinjau',
                    'tahap_proses'           => ($kontrak->status_kontrak === 'Aktif') ? 'Operasional Transaksi Berjalan' : 'Menunggu Aktivasi',
                    'lokasi_site'            => $kontrak->lokasi_site,
                    'durasi_sewa_bulan'      => $durasiBulan,
                    'estimasi_nilai_bulanan' => ($durasiBulan > 0) ? round($kontrak->nilai_kontrak / $durasiBulan, 2) : $kontrak->nilai_kontrak,
                    'estimasi_total'         => $kontrak->nilai_kontrak,
                    'catatan_pelanggan'      => $kontrak->catatan,
                    'id_kontrak'             => $kontrak->id_kontrak,
                ]);

                $kontrak->id_request = $newReq->id_request;
                $kontrak->save();

                return redirect()->route('admin.proyek.detail', $newReq->id_request);
            }
            abort(404, 'Data proyek atau permohonan sewa tidak ditemukan.');
        }

        if (!$proyek->penawaran) {
            $proyek->penawaran()->create([
                'nomor_penawaran'   => 'QUO/' . date('Ym') . '/' . str_pad((string) $proyek->id_request, 4, '0', STR_PAD_LEFT),
                'tanggal_penawaran' => now(),
                'nilai_penawaran'   => $proyek->estimasi_total,
                'status_lelang'     => 'Menunggu',
            ]);
            $proyek->load('penawaran');
        }

        if (!$proyek->instalasi) {
            $proyek->instalasi()->create([
                'lokasi_instalasi' => $proyek->lokasi_site,
                'status_instalasi' => 'Belum Dimulai',
            ]);
            $proyek->load('instalasi');
        }

        $invoices = PembayaranInvoice::with(['detailPembayaran.verifikator', 'verifikator'])
            ->where(function ($q) use ($proyek) {
                $q->where('id_request', $proyek->id_request);
                if ($proyek->id_kontrak) {
                    $q->orWhere('id_kontrak', $proyek->id_kontrak);
                }
            })
            ->orderBy('tgl_jatuh_tempo', 'asc')
            ->get()
            ->unique('id_pembayaran');

        $dokumenList = ProyekDokumen::with('uploader')
            ->where(function ($q) use ($proyek) {
                $q->where('id_request', $proyek->id_request);
                if ($proyek->id_kontrak) {
                    $q->orWhere('id_kontrak', $proyek->id_kontrak);
                }
            })
            ->orderBy('created_at', 'desc')
            ->get();

        $activityLogs = ActivityLog::with('user')
            ->where(function ($q) use ($proyek) {
                $q->where('id_request', $proyek->id_request);
                if ($proyek->id_kontrak) {
                    $q->orWhere('id_kontrak', $proyek->id_kontrak);
                }
            })
            ->orderBy('created_at', 'desc')
            ->get();

        $totalNilaiProyek        = $proyek->kontrak ? $proyek->kontrak->nilai_kontrak : $proyek->estimasi_total;
        $totalTagihanDiterbitkan = $invoices->sum('total_tagihan');
        $totalTerbayar           = $invoices->sum(fn ($inv) => $inv->total_terbayar);
        $sisaTagihan             = max(0, $totalTagihanDiterbitkan - $totalTerbayar);
        $sisaNilaiKontrak        = max(0, $totalNilaiProyek - $totalTerbayar);

        $availablePelanggan = Pelanggan::where('status_aktif', 'Aktif')->orderBy('nama_perusahaan')->get();
        $availableUnits     = Unit::orderByRaw("CASE WHEN status_unit = 'Tersedia' THEN 1 ELSE 2 END")->orderBy('nama_unit')->get();
        $contractSlaFinancial = $proyek->kontrak
            ? $this->slaService->getContractSlaFinancials($proyek->kontrak)
            : null;

        return view('admin.transaksi.detail', compact(
            'proyek',
            'invoices',
            'dokumenList',
            'activityLogs',
            'totalNilaiProyek',
            'totalTagihanDiterbitkan',
            'totalTerbayar',
            'sisaTagihan',
            'sisaNilaiKontrak',
            'availablePelanggan',
            'availableUnits',
            'contractSlaFinancial'
        ));
    }

    /**
     * Menyimpan/memperbarui data penawaran harga & lelang proyek (Tab 2).
     */
    public function simpanPenawaran(StorePenawaranRequest $request, $id)
    {
        $proyek = RentalRequest::with(['items.unit', 'kontrak', 'pelanggan', 'penawaran'])->findOrFail($id);
        $validated = $request->validated();

        DB::beginTransaction();
        try {
            $penawaran = $proyek->penawaran ?: new ProyekPenawaran(['id_request' => $proyek->id_request]);

            $fileConfigs = [
                'file_penawaran'       => ['dir' => 'proyek/penawaran', 'jenis' => 'Penawaran', 'ket' => 'Dokumen Penawaran Harga'],
                'file_penawaran_resmi' => ['dir' => 'proyek/penawaran', 'jenis' => 'Penawaran', 'ket' => 'Surat Penawaran Resmi PT Utama Telekomindo'],
                'file_hasil_lelang'    => ['dir' => 'proyek/lelang',    'jenis' => 'Lelang',    'ket' => 'Bukti Penetapan Hasil Lelang/Tender'],
            ];

            foreach ($fileConfigs as $field => $cfg) {
                if ($request->hasFile($field)) {
                    $doc = $this->documentService->storePrivateDocument(
                        $request->file($field),
                        $cfg['dir'],
                        [
                            'id_request'    => $proyek->id_request,
                            'id_kontrak'    => $proyek->id_kontrak,
                            'jenis_dokumen' => $cfg['jenis'],
                            'keterangan'    => $cfg['ket'],
                        ]
                    );
                    $validated[$field] = $doc->path_file;
                }
            }

            $validated['id_admin'] = auth()->id();
            $biayaOtcInput = $request->has('biaya_otc') ? max(0, (float) $request->input('biaya_otc', 0)) : null;
            unset($validated['biaya_otc']);

            $nilaiBaru = !empty($validated['nilai_penawaran_resmi'])
                ? (float) $validated['nilai_penawaran_resmi']
                : (float) ($validated['nilai_penawaran'] ?? 0);
            $summaryParts = [];
            if ($nilaiBaru > 0) {
                $summaryParts[] = 'Nilai Rp ' . number_format($nilaiBaru, 0, ',', '.');
            }
            if (!empty($validated['status_lelang'])) {
                $summaryParts[] = 'Status: ' . $validated['status_lelang'];
            }
            if ($biayaOtcInput !== null && $biayaOtcInput > 0) {
                $summaryParts[] = 'OTC Rp ' . number_format($biayaOtcInput, 0, ',', '.');
            }
            if (!empty($validated['nomor_penawaran_resmi'])) {
                $summaryParts[] = 'No. ' . $validated['nomor_penawaran_resmi'];
            }

            $penawaran->fill($validated);
            if (Schema::hasColumn('proyek_penawaran', 'client_notif_unread')) {
                $penawaran->client_notif_unread  = true;
                $penawaran->client_notif_summary = !empty($summaryParts)
                    ? implode(' • ', $summaryParts)
                    : 'Detail penawaran diperbarui oleh Admin.';
                $penawaran->client_notif_at      = now();
            }
            $penawaran->save();

            if ($biayaOtcInput !== null) {
                $proyek->biaya_otc = $biayaOtcInput;
                $proyek->save();
            }

            if ($validated['status_lelang'] === 'Menang' && in_array($proyek->status, ['Baru', 'Ditinjau', 'Penawaran', 'Kalah', 'Dibatalkan'])) {
                $proyek->status = 'Aktif';
                $proyek->tahap_proses = 'Kontrak Sewa Aktif & Penagihan Awal';
                $proyek->save();

                if ($proyek->kontrak && $proyek->kontrak->status_kontrak === 'Dibatalkan') {
                    $this->kontrakLifecycleService->aktifkanKembaliKontrak($proyek);
                    $kontrakAktif = $proyek->kontrak->fresh();
                } else {
                    $kontrakAktif = $this->kontrakLifecycleService->pastikanKontrakUntukMenang($proyek);
                }
                if ($kontrakAktif && $biayaOtcInput !== null) {
                    $kontrakAktif->biaya_otc = $biayaOtcInput;
                    $kontrakAktif->status_kontrak = 'Aktif';
                    $kontrakAktif->save();
                    $this->kontrakLifecycleService->pastikanInvoiceOtc($kontrakAktif, $proyek);
                }
            } elseif ($proyek->kontrak && $biayaOtcInput !== null && $proyek->kontrak->status_kontrak === 'Aktif') {
                $proyek->kontrak->biaya_otc = $biayaOtcInput;
                $proyek->kontrak->save();
                $this->kontrakLifecycleService->pastikanInvoiceOtc($proyek->kontrak, $proyek);
            } elseif ($validated['status_lelang'] === 'Kalah') {
                $proyek->status = 'Kalah';
                $proyek->tahap_proses = 'Tender Tidak Berhasil (Dibatalkan)';
                $proyek->save();
                $this->kontrakLifecycleService->batalkanKontrakDanKembalikanStok($proyek);
            } elseif ($proyek->status === 'Baru' || $proyek->status === 'Ditinjau') {
                $proyek->status = 'Penawaran';
                $proyek->tahap_proses = 'Tahap Pengajuan Penawaran Harga';
                $proyek->save();
            }

            ActivityLog::catat(
                $proyek->id_request,
                $proyek->id_kontrak,
                'Pembaruan Penawaran & Lelang',
                "Penawaran {$penawaran->nomor_penawaran} diperbarui dengan status lelang: {$validated['status_lelang']}"
            );

            DB::commit();

            return redirect()->route('admin.proyek.detail', ['id' => $proyek->id_request, 'tab' => 'penawaran'])
                ->with('success', 'Data Penawaran Harga & Status Lelang berhasil disimpan ke database!');
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan penawaran: ' . $e->getMessage());
        }
    }

    /**
     * Menyimpan/memperbarui catatan pelaksanaan instalasi lapangan (Tab 3).
     */
    public function simpanInstalasi(StoreInstalasiRequest $request, $id)
    {
        $proyek = RentalRequest::findOrFail($id);
        $validated = $request->validated();

        DB::beginTransaction();
        try {
            $instalasi = $proyek->instalasi ?: new ProyekInstalasi(['id_request' => $proyek->id_request]);

            if ($request->hasFile('file_ba_instalasi')) {
                $this->documentService->storePrivateDocument(
                    $request->file('file_ba_instalasi'),
                    'proyek/instalasi',
                    [
                        'id_request'    => $proyek->id_request,
                        'id_kontrak'    => $proyek->id_kontrak,
                        'jenis_dokumen' => 'Instalasi',
                        'keterangan'    => 'Berita Acara Instalasi & Uji Terima Lapangan',
                    ]
                );
            }

            $validated['id_admin'] = auth()->id();
            unset($validated['file_ba_instalasi']);
            $instalasi->fill($validated)->save();

            if ($validated['status_instalasi'] === 'Sedang Berlangsung' && $proyek->status !== 'Aktif') {
                $proyek->status = 'Instalasi';
                $proyek->tahap_proses = 'Sedang Berlangsung Instalasi di Lokasi Site';
                $proyek->save();
            } elseif ($validated['status_instalasi'] === 'Selesai') {
                $proyek->tahap_proses = 'Instalasi Selesai (Perangkat Siap Operasional)';
                if ($proyek->kontrak && $proyek->kontrak->status_kontrak === 'Aktif') {
                    $proyek->status = 'Aktif';
                }
                $proyek->save();
            }

            ActivityLog::catat(
                $proyek->id_request,
                $proyek->id_kontrak,
                'Pembaruan Data Instalasi',
                "Status instalasi diubah menjadi {$validated['status_instalasi']}."
            );

            DB::commit();

            return redirect()->route('admin.proyek.detail', ['id' => $proyek->id_request, 'tab' => 'instalasi'])
                ->with('success', 'Catatan instalasi perangkat lapangan berhasil disimpan ke database!');
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan instalasi: ' . $e->getMessage());
        }
    }

    /**
     * Mengunggah file ke repository dokumen proyek (Tab 7).
     */
    public function uploadDokumen(UploadProyekDokumenRequest $request, $id)
    {
        $proyek = RentalRequest::findOrFail($id);
        $validated = $request->validated();

        DB::beginTransaction();
        try {
            $doc = $this->documentService->storePrivateDocument(
                $request->file('file_dokumen'),
                'proyek/dokumen',
                [
                    'id_request'    => $proyek->id_request,
                    'id_kontrak'    => $proyek->id_kontrak,
                    'id_pembayaran' => $validated['id_pembayaran'] ?? null,
                    'jenis_dokumen' => $validated['jenis_dokumen'],
                    'keterangan'    => $validated['keterangan'] ?? null,
                ]
            );

            ActivityLog::catat(
                $proyek->id_request,
                $proyek->id_kontrak,
                'Unggah Dokumen Proyek',
                "Dokumen {$doc->nama_file} ({$validated['jenis_dokumen']}) berhasil diunggah."
            );

            DB::commit();

            return redirect()->route('admin.proyek.detail', ['id' => $proyek->id_request, 'tab' => 'dokumen'])
                ->with('success', "Dokumen {$doc->nama_file} berhasil diunggah ke repository proyek!");
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal mengunggah dokumen: ' . $e->getMessage());
        }
    }

    /**
     * Mengunduh file dari repository dokumen (Tab 7).
     */
    public function downloadDokumen($id, $dok)
    {
        $proyek = RentalRequest::findOrFail($id);
        $dokumen = ProyekDokumen::where('id_dokumen', $dok)
            ->where(function ($q) use ($proyek) {
                $q->where('id_request', $proyek->id_request);
                if ($proyek->id_kontrak) {
                    $q->orWhere('id_kontrak', $proyek->id_kontrak);
                }
            })
            ->firstOrFail();

        $disk = Storage::disk('local')->exists($dokumen->path_file)
            ? 'local'
            : (Storage::disk('public')->exists($dokumen->path_file) ? 'public' : null);

        if (!$disk) {
            return redirect()->back()->with('error', 'File tidak ditemukan di penyimpanan server.');
        }

        $safeName = preg_replace('/[\r\n"\\\\\/]+/', '_', basename((string) $dokumen->nama_file)) ?: 'dokumen-tera';

        return Storage::disk($disk)->download($dokumen->path_file, $safeName, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control'          => 'private, no-store, max-age=0',
        ]);
    }

    /**
     * Memperbarui status tahapan proyek.
     */
    public function updateStatus(UpdateProyekStatusRequest $request, $id)
    {
        $proyek = RentalRequest::with(['items.unit', 'kontrak', 'pelanggan', 'penawaran'])->findOrFail($id);
        $validated = $request->validated();

        DB::beginTransaction();
        try {
            $statusLama = $proyek->status;
            $proyek->status = $validated['status'];
            if (!empty($validated['tahap_proses'])) {
                $proyek->tahap_proses = $validated['tahap_proses'];
            }
            if (!empty($validated['catatan'])) {
                $proyek->catatan_internal = $validated['catatan'];
            }
            $proyek->save();

            if ($proyek->penawaran) {
                if ($proyek->status === 'Kalah' && $proyek->penawaran->status_lelang !== 'Kalah') {
                    $proyek->penawaran->status_lelang = 'Kalah';
                    $proyek->penawaran->save();
                } elseif (in_array($proyek->status, ['Menang', 'Instalasi', 'Aktif']) && $proyek->penawaran->status_lelang !== 'Menang') {
                    $proyek->penawaran->status_lelang = 'Menang';
                    $proyek->penawaran->save();
                }
            }

            if (in_array($proyek->status, ['Menang', 'Instalasi', 'Aktif'])) {
                if ($proyek->kontrak && $proyek->kontrak->status_kontrak === 'Dibatalkan') {
                    $this->kontrakLifecycleService->aktifkanKembaliKontrak($proyek);
                } else {
                    $this->kontrakLifecycleService->pastikanKontrakUntukMenang($proyek);
                }
            }

            if ($proyek->status === 'Selesai') {
                $alreadyEnded = $proyek->kontrak && in_array($proyek->kontrak->status_kontrak, ['Berakhir', 'Dibatalkan']);
                if ($proyek->kontrak) {
                    $proyek->kontrak->status_kontrak = 'Berakhir';
                    $proyek->kontrak->save();
                }
                if (!$alreadyEnded && !in_array($statusLama, ['Selesai', 'Dibatalkan', 'Kalah'])) {
                    foreach ($proyek->items as $item) {
                        if ($item->unit) {
                            if ((int) $item->unit->stok_disewa > 0 || $item->unit->status_unit === 'Disewa') {
                                $item->unit->kembalikanStok((int) $item->jumlah, $proyek->tipe_transaksi ?: 'Sewa');
                            }
                            $item->unit->lepaskanDariMitra($proyek->nama_klien);
                        }
                    }
                }
            } elseif (in_array($proyek->status, ['Dibatalkan', 'Kalah'])) {
                $this->kontrakLifecycleService->batalkanKontrakDanKembalikanStok($proyek);
            }

            ActivityLog::catat(
                $proyek->id_request,
                $proyek->id_kontrak,
                'Pembaruan Status Proyek',
                "Status proyek diubah dari '{$statusLama}' ke '{$proyek->status}'."
            );

            DB::commit();

            return redirect()->route('admin.proyek.detail', $proyek->id_request)
                ->with('success', "Status proyek berhasil diperbarui ke '{$proyek->status}'!");
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal memperbarui status proyek: ' . $e->getMessage());
        }
    }

    /**
     * Menerbitkan Kontrak Resmi dari Permintaan Sewa (Tab 4).
     */
    public function terbitkanKontrak(IssueKontrakRequest $request, $id)
    {
        $proyek = RentalRequest::with(['items.unit', 'pelanggan'])->findOrFail($id);
        $validated = $request->validated();

        DB::beginTransaction();
        try {
            $kontrak = $proyek->kontrak;
            $wasActive = $kontrak && $kontrak->status_kontrak === 'Aktif';

            $durasiBulan = $request->filled('durasi_bulan')
                ? (int) $request->input('durasi_bulan')
                : ($request->filled('durasi_tahun') ? (int) round(((float) $request->input('durasi_tahun')) * 12) : ($proyek->durasi_sewa_bulan ?: 12));
            $durasiBulan = max(1, $durasiBulan);
            $durasiTahun = max(1, (int) round($durasiBulan / 12));

            if ($kontrak) {
                $updateData = [
                    'judul_proyek'   => $validated['judul_proyek'],
                    'lokasi_site'    => $validated['lokasi_site'],
                    'tgl_mulai'      => $validated['tgl_mulai'],
                    'tgl_selesai'    => $validated['tgl_selesai'],
                    'durasi_tahun'   => $durasiTahun,
                    'durasi_bulan'   => $durasiBulan,
                    'nilai_kontrak'  => $validated['nilai_kontrak'],
                    'biaya_otc'      => $validated['biaya_otc'] ?? 0,
                    'status_kontrak' => $validated['status_kontrak'],
                    'catatan'        => $validated['catatan'] ?? $kontrak->catatan,
                ];
                if ($request->filled('nomor_kontrak')) {
                    $updateData['nomor_kontrak'] = $request->input('nomor_kontrak');
                }
                $kontrak->update($updateData);
            } else {
                $autoNomor = $this->kontrakLifecycleService->generateNomorKontrak('TERA/KONT');
                $validated['nomor_kontrak']    = $request->filled('nomor_kontrak') ? $request->input('nomor_kontrak') : $autoNomor;
                $validated['id_pelanggan']     = $proyek->id_pelanggan;
                $validated['id_request']       = $proyek->id_request;
                $validated['durasi_tahun']     = $durasiTahun;
                $validated['durasi_bulan']     = $durasiBulan;
                $validated['unit_terpasang']   = $proyek->items->sum('jumlah') ?: 1;
                $validated['biaya_otc']        = $validated['biaya_otc'] ?? 0;
                $validated['sumber_transaksi'] = ($proyek->user && strtolower($proyek->user->role) === 'pelanggan') ? 'Pelanggan' : 'Admin';
                $validated['id_user']          = ($proyek->pelanggan && $proyek->pelanggan->id_user) ? $proyek->pelanggan->id_user : ($proyek->id_user ?: auth()->id());

                $kontrak = KontrakSewa::create($validated);
                $proyek->id_kontrak = $kontrak->id_kontrak;

                KontrakAddendum::where('id_request', $proyek->id_request)
                    ->whereNull('id_kontrak')
                    ->update(['id_kontrak' => $kontrak->id_kontrak]);
            }

            $proyek->durasi_sewa_bulan = $durasiBulan;
            $proyek->estimasi_total = $kontrak->nilai_kontrak;
            $proyek->estimasi_nilai_bulanan = round($kontrak->nilai_kontrak / max(1, $durasiBulan), 2);
            $proyek->biaya_otc = (float) ($kontrak->biaya_otc ?? 0);

            if ($kontrak->status_kontrak === 'Aktif') {
                $proyek->status = 'Aktif';
                $proyek->tahap_proses = 'Kontrak Sewa Operasional Berjalan';
                $this->kontrakLifecycleService->pastikanInvoiceOtc($kontrak, $proyek);
            }
            $proyek->save();

            $namaMitraPinjam = $proyek->pelanggan->nama_perusahaan ?? ($proyek->nama_klien ?: 'Mitra');
            foreach ($proyek->items as $item) {
                if ($item->unit && $kontrak->status_kontrak === 'Aktif') {
                    if (!$wasActive) {
                        $item->unit->kurangiStok((int) $item->jumlah, $proyek->tipe_transaksi ?: 'Sewa');
                    }
                    $item->unit->tandaiDipinjamMitra($namaMitraPinjam, $kontrak->lokasi_site ?: 'Site Pelanggan', $kontrak->tgl_selesai);
                    $item->update(['nama_unit_snapshot' => $item->unit->nama_unit]);
                }
            }

            ActivityLog::catat(
                $proyek->id_request,
                $kontrak->id_kontrak,
                'Penerbitan Kontrak Sewa',
                "Kontrak resmi {$kontrak->nomor_kontrak} berhasil diterbitkan."
            );

            DB::commit();

            return redirect()->route('admin.proyek.detail', ['id' => $proyek->id_request, 'tab' => 'kontrak'])
                ->with('success', "Kontrak sewa {$kontrak->nomor_kontrak} resmi diterbitkan!");
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->withInput()->with('error', 'Gagal menerbitkan kontrak: ' . $e->getMessage());
        }
    }

    /**
     * Menambahkan unit perangkat di tengah masa kontrak berjalan (Addendum Kontrak).
     */
    public function tambahAddendum(StoreAddendumRequest $request, $id)
    {
        $proyek = RentalRequest::with(['kontrak', 'pelanggan', 'addenda'])->findOrFail($id);
        $kontrak = $proyek->kontrak;

        if (!$kontrak) {
            return redirect()->back()->with('error', 'Kontrak belum diterbitkan. Terbitkan kontrak resmi terlebih dahulu sebelum membuat addendum.');
        }

        $validated = $request->validated();

        $tglEfektif = Carbon::parse($validated['tgl_efektif']);
        $tglSelesai = $kontrak->tgl_selesai ? Carbon::parse($kontrak->tgl_selesai) : now()->addMonths(12);
        $sisaBulan = $tglEfektif->greaterThan($tglSelesai) ? 1 : max(1, $tglEfektif->diffInMonths($tglSelesai));

        $countAdd = KontrakAddendum::where('id_kontrak', $kontrak->id_kontrak)->count() + 1;
        $autoNomor = $kontrak->nomor_kontrak . '/ADD-' . str_pad((string) $countAdd, 2, '0', STR_PAD_LEFT);
        $nomorAddendum = $request->filled('nomor_addendum') ? $request->input('nomor_addendum') : $autoNomor;
        $judulAddendum = $request->filled('judul_addendum') ? $request->input('judul_addendum') : ("Adendum No. {$countAdd} - Penambahan Unit Operasional");

        $itemsToAdd = [];
        if ($request->filled('items_json')) {
            $decoded = json_decode($request->input('items_json'), true);
            if (is_array($decoded) && count($decoded) > 0) {
                $itemsToAdd = $decoded;
            }
        }

        if (empty($itemsToAdd) && $request->has('items') && is_array($request->input('items'))) {
            foreach ($request->input('items') as $raw) {
                $q = intval($raw['qty'] ?? 1);
                $h = floatval($raw['harga'] ?? 0);
                $uId = (!empty($raw['id_unit']) && $raw['id_unit'] !== 'manual') ? intval($raw['id_unit']) : null;
                $u = $uId ? Unit::find($uId) : null;
                $nama = $u ? $u->nama_unit : (!empty($raw['nama']) ? $raw['nama'] : 'Perangkat Radio Tambahan');
                $kode = $u ? $u->kode_unit : (!empty($raw['kode']) ? $raw['kode'] : ('ADD-' . random_int(100, 999)));
                if ($q > 0) {
                    $itemsToAdd[] = [
                        'id_unit'  => $uId,
                        'nama'     => $nama,
                        'kode'     => $kode,
                        'harga'    => $h,
                        'qty'      => $q,
                        'subtotal' => $q * $h,
                        'spek'     => $raw['spek'] ?? 'Unit tambahan via Addendum',
                    ];
                }
            }
        }

        if (empty($itemsToAdd)) {
            $qty = intval($validated['jumlah'] ?? 1);
            $tarif = floatval($validated['tarif_sewa'] ?? 0);
            $unit = !empty($validated['id_unit']) ? Unit::find($validated['id_unit']) : null;
            $itemsToAdd[] = [
                'id_unit'  => $unit ? $unit->id_unit : null,
                'nama'     => $unit ? $unit->nama_unit : ($validated['nama_unit'] ?: 'Perangkat Radio Tambahan (Addendum)'),
                'kode'     => $unit ? $unit->kode_unit : ('ADD-' . date('ym') . '-' . random_int(100, 999)),
                'harga'    => $tarif,
                'qty'      => $qty,
                'subtotal' => $tarif * $qty,
                'spek'     => $validated['catatan'] ?? 'Unit tambahan via Addendum',
            ];
        }

        $totalUnitBaru = 0;
        $totalTarifBulanan = 0;
        foreach ($itemsToAdd as $it) {
            $q = intval($it['qty'] ?? 1);
            $h = floatval($it['harga'] ?? 0);
            $totalUnitBaru += $q;
            $totalTarifBulanan += ($q * $h);
        }

        $totalNilaiAddendum = $totalTarifBulanan * $sisaBulan;

        DB::beginTransaction();
        try {
            $addendum = KontrakAddendum::create([
                'id_kontrak'           => $kontrak->id_kontrak,
                'id_request'           => $proyek->id_request,
                'nomor_addendum'       => $nomorAddendum,
                'judul_addendum'       => $judulAddendum,
                'tanggal_efektif'      => $tglEfektif,
                'tanggal_selesai'      => $tglSelesai,
                'durasi_bulan'         => $sisaBulan,
                'total_unit'           => $totalUnitBaru,
                'tambahan_bulanan'     => $totalTarifBulanan,
                'total_nilai_addendum' => $totalNilaiAddendum,
                'status_addendum'      => 'Aktif',
                'catatan'              => $validated['catatan'] ?? null,
                'id_user'              => auth()->id(),
            ]);

            foreach ($itemsToAdd as $it) {
                $q = intval($it['qty'] ?? 1);
                $h = floatval($it['harga'] ?? 0);
                $unitId = !empty($it['id_unit']) ? $it['id_unit'] : null;

                $unit = $unitId ? Unit::find($unitId) : null;
                $namaUnit = $unit ? $unit->nama_unit : ($it['nama'] ?? 'Perangkat Radio Tambahan');
                $kodeUnit = $unit ? $unit->kode_unit : ($it['kode'] ?? ('ADD-' . random_int(100, 999)));

                RentalRequestItem::create([
                    'id_request'          => $proyek->id_request,
                    'id_addendum'         => $addendum->id_addendum,
                    'id_unit'             => $unitId,
                    'nama_unit_snapshot'  => $namaUnit,
                    'kode_unit_snapshot'  => $kodeUnit,
                    'harga_sewa_snapshot' => $h,
                    'jumlah'              => $q,
                    'subtotal_per_bulan'  => $h * $q,
                    'catatan'             => 'Adendum: ' . ($it['spek'] ?? $judulAddendum),
                ]);

                if ($unit) {
                    $unit->kurangiStok((int) $q, 'Sewa');
                    $unit->tandaiDipinjamMitra($proyek->nama_klien, $kontrak->lokasi_site ?: 'Site Operasional Klien', $kontrak->tgl_selesai);
                    $namaUnit = $unit->nama_unit;
                }

                RentalRequestItem::where('id_request', $proyek->id_request)
                    ->where('id_addendum', $addendum->id_addendum)
                    ->where('kode_unit_snapshot', $kodeUnit)
                    ->update(['nama_unit_snapshot' => $namaUnit]);
            }

            $kontrak->unit_terpasang += $totalUnitBaru;
            $kontrak->nilai_kontrak += $totalNilaiAddendum;
            $kontrak->save();

            $proyek->estimasi_total += $totalNilaiAddendum;
            $proyek->save();

            PembayaranInvoice::create([
                'id_kontrak'      => $kontrak->id_kontrak,
                'id_request'      => $proyek->id_request,
                'nomor_invoice'   => PembayaranInvoice::generateNomorInvoice(),
                'tipe'            => 'Bulanan',
                'periode_tagihan' => mb_strimwidth("ADD {$nomorAddendum} (" . $tglEfektif->format('M Y') . ')', 0, 100, ''),
                'tgl_jatuh_tempo' => date('Y-m-d', strtotime('+14 days')),
                'total_tagihan'   => round($totalTarifBulanan, 2),
                'status_bayar'    => 'Menunggu Pembayaran',
                'catatan'         => "Tagihan awal addendum penambahan {$totalUnitBaru} unit perangkat",
            ]);

            ActivityLog::catat(
                $proyek->id_request,
                $kontrak->id_kontrak,
                'Penerbitan Adendum Kontrak',
                "Adendum {$nomorAddendum} berhasil disahkan: Penambahan {$totalUnitBaru} unit perangkat dengan nilai Rp " . number_format($totalNilaiAddendum, 0, ',', '.') . ' (Tambahan Rp ' . number_format($totalTarifBulanan, 0, ',', '.') . "/bln, {$sisaBulan} bulan)."
            );

            DB::commit();

            return redirect()->route('admin.proyek.detail', ['id' => $proyek->id_request, 'tab' => 'kontrak'])
                ->with('success', "Adendum {$nomorAddendum} berhasil diterapkan! Penambahan {$totalUnitBaru} unit dicatat terpisah mengacu pada kontrak utama {$kontrak->nomor_kontrak}. Nilai kontrak bertambah Rp " . number_format($totalNilaiAddendum, 0, ',', '.') . '.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal memproses Adendum: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Memproses Perpanjangan Kontrak / Renewal.
     */
    public function perpanjangKontrak(ExtendKontrakRequest $request, $id)
    {
        $proyek = RentalRequest::with(['kontrak', 'pelanggan', 'items.unit'])->findOrFail($id);
        $kontrak = $proyek->kontrak;

        if (!$kontrak) {
            return redirect()->back()->with('error', 'Kontrak belum tersedia untuk diperpanjang.');
        }

        $validated = $request->validated();

        DB::beginTransaction();
        try {
            $durasiBulanBaru = $validated['durasi_tahun'] * 12;
            $nilaiBaru = floatval($validated['nilai_kontrak_baru']);
            $tarifBulananBaru = !empty($validated['tarif_bulanan_baru']) && $validated['tarif_bulanan_baru'] > 0
                ? floatval($validated['tarif_bulanan_baru'])
                : round($nilaiBaru / $durasiBulanBaru, 2);

            $kontrak->tgl_mulai = $validated['tgl_mulai'];
            $kontrak->tgl_selesai = $validated['tgl_selesai'];
            $kontrak->durasi_tahun = $validated['durasi_tahun'];
            $kontrak->nilai_kontrak += $nilaiBaru;
            $kontrak->status_kontrak = 'Aktif';
            if (!empty($validated['catatan'])) {
                $kontrak->catatan = ($kontrak->catatan ? $kontrak->catatan . "\n" : '') . '[Renewal ' . date('d/m/Y') . ']: ' . $validated['catatan'];
            }
            $kontrak->save();

            $proyek->status = 'Aktif';
            $proyek->tahap_proses = 'Operasional Transaksi Berjalan (Kontrak Diperpanjang / Renewal)';
            $proyek->durasi_sewa_bulan += $durasiBulanBaru;
            $proyek->estimasi_total += $nilaiBaru;
            $proyek->save();

            foreach ($proyek->items as $it) {
                if ($it->unit) {
                    $it->unit->tandaiDipinjamMitra($proyek->nama_klien, null, $kontrak->tgl_selesai);
                    $it->update(['nama_unit_snapshot' => $it->unit->nama_unit]);
                }
            }

            PembayaranInvoice::create([
                'id_kontrak'      => $kontrak->id_kontrak,
                'id_request'      => $proyek->id_request,
                'nomor_invoice'   => PembayaranInvoice::generateNomorInvoice(),
                'tipe'            => 'Bulanan',
                'periode_tagihan' => 'Bulan Ke-1 Renewal (' . Carbon::parse($validated['tgl_mulai'])->format('F Y') . ')',
                'tgl_jatuh_tempo' => date('Y-m-d', strtotime('+14 days')),
                'total_tagihan'   => round($tarifBulananBaru, 2),
                'status_bayar'    => 'Menunggu Pembayaran',
            ]);

            ActivityLog::catat(
                $proyek->id_request,
                $kontrak->id_kontrak,
                'Kontrak Ulang / Renewal',
                "Kontrak resmi diperpanjang {$validated['durasi_tahun']} tahun hingga " . Carbon::parse($validated['tgl_selesai'])->format('d/m/Y') . ' dengan penyesuaian harga baru Rp ' . number_format($nilaiBaru, 0, ',', '.') . ' (Tarif Rp ' . number_format($tarifBulananBaru, 0, ',', '.') . '/bln).'
            );

            DB::commit();

            return redirect()->route('admin.proyek.detail', ['id' => $proyek->id_request, 'tab' => 'ringkasan'])
                ->with('success', 'Kontrak ulang (Renewal) berhasil diaktifkan! Masa sewa diperpanjang hingga ' . Carbon::parse($validated['tgl_selesai'])->format('d/m/Y') . ' dengan nilai baru Rp ' . number_format($nilaiBaru, 0, ',', '.') . '.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->withInput()->with('error', 'Gagal memperpanjang kontrak: ' . $e->getMessage());
        }
    }

    /**
     * Memproses penyelesaian masa sewa, pembongkaran & perhitungan kondisi kontrak (Normal / Rusak / Hilang) (Tab 8).
     */
    public function bongkarDanSelesaikan(DecommissionProyekRequest $request, $id)
    {
        \App\Services\SchemaCompatibilityService::ensureKontrakRevisionColumns();
        \App\Services\SchemaCompatibilityService::ensureInvoiceTaxColumns();

        $proyek = RentalRequest::with(['items.unit', 'kontrak'])->findOrFail($id);
        $validated = $request->validated();

        $kondisi = trim((string) $validated['kondisi_perangkat']);
        $totalUnitProyek = max(1, (int) ($proyek->items->sum('jumlah') ?: ($proyek->kontrak?->unit_terpasang ?: 1)));

        // Hitung nilai penggantian default per unit dari harga jual unit proyek (fallback 12x sewa bulanan)
        $unitHargaRefs = $proyek->items->map(function ($it) {
            if ($it->unit && (float) ($it->unit->harga_jual ?? 0) > 0) {
                return (float) $it->unit->harga_jual;
            }
            return max(0.0, (float) ($it->harga_per_bulan ?? 0) * 12);
        })->filter(fn ($v) => $v > 0);
        $defaultHargaPenggantian = $unitHargaRefs->isNotEmpty() ? round((float) $unitHargaRefs->avg(), 2) : 0.0;

        $hargaUnit = isset($validated['harga_penggantian_unit']) && (float) $validated['harga_penggantian_unit'] > 0
            ? (float) $validated['harga_penggantian_unit']
            : $defaultHargaPenggantian;

        $jumlahRusak  = max(0, (int) ($validated['jumlah_unit_rusak'] ?? 0));
        $jumlahHilang = max(0, (int) ($validated['jumlah_unit_hilang'] ?? 0));

        // Default otomatis jika kondisi Rusak/Hilang dipilih namun jumlah unit belum diisi
        if (str_contains(strtolower($kondisi), 'hilang') && $jumlahHilang === 0 && !str_contains(strtolower($kondisi), 'sebagian')) {
            $jumlahHilang = $totalUnitProyek;
        }
        if (str_contains(strtolower($kondisi), 'rusak') && $jumlahRusak === 0 && !str_contains(strtolower($kondisi), 'sebagian')) {
            $jumlahRusak = max(0, $totalUnitProyek - $jumlahHilang);
        }

        // Batasi agar rusak + hilang tidak melebihi total unit kontrak
        $jumlahHilang = min($totalUnitProyek, $jumlahHilang);
        $jumlahRusak  = min(max(0, $totalUnitProyek - $jumlahHilang), $jumlahRusak);

        $defaultPersenRusak = str_contains(strtolower($kondisi), 'berat') ? 50.0 : (str_contains(strtolower($kondisi), 'rusak') || str_contains(strtolower($kondisi), 'perawatan') ? 25.0 : 0.0);
        $persenRusak = array_key_exists('persen_denda_rusak', $validated) && $validated['persen_denda_rusak'] !== null
            ? max(0.0, min(100.0, (float) $validated['persen_denda_rusak']))
            : $defaultPersenRusak;

        $biayaRusak  = round($jumlahRusak * $hargaUnit * ($persenRusak / 100.0), 2);
        $biayaHilang = round($jumlahHilang * $hargaUnit, 2);
        $totalDenda  = round($biayaRusak + $biayaHilang, 2);

        DB::beginTransaction();
        try {
            if ($request->hasFile('file_ba_bongkar')) {
                $this->documentService->storePrivateDocument(
                    $request->file('file_ba_bongkar'),
                    'proyek/pembongkaran',
                    [
                        'id_request'    => $proyek->id_request,
                        'id_kontrak'    => $proyek->id_kontrak,
                        'jenis_dokumen' => 'Pembongkaran',
                        'keterangan'    => "Berita Acara Pembongkaran & Pengembalian ({$kondisi})",
                    ]
                );
            }

            $proyek->status = 'Selesai';
            $proyek->tahap_proses = $totalDenda > 0
                ? "Selesai / Kondisi: {$kondisi} (Ganti Rugi Rp " . number_format($totalDenda, 0, ',', '.') . ')'
                : 'Selesai / Perangkat Telah Dibongkar & Dikembalikan ke Gudang';
            $proyek->save();

            if ($proyek->kontrak) {
                $proyek->kontrak->status_kontrak = 'Berakhir';
                if (\Illuminate\Support\Facades\Schema::hasColumn('kontrak_sewa', 'kondisi_pengembalian')) {
                    $proyek->kontrak->kondisi_pengembalian    = $kondisi;
                    $proyek->kontrak->jumlah_unit_rusak       = $jumlahRusak;
                    $proyek->kontrak->jumlah_unit_hilang      = $jumlahHilang;
                    $proyek->kontrak->biaya_ganti_rugi_rusak  = $biayaRusak;
                    $proyek->kontrak->biaya_ganti_rugi_hilang = $biayaHilang;
                    $proyek->kontrak->total_denda_kerusakan   = $totalDenda;
                    $proyek->kontrak->catatan_kondisi_kontrak = $validated['catatan_bongkar'] ?? null;
                }
                $proyek->kontrak->save();
            }

            // Kembalikan stok unit yang tidak hilang; unit hilang dikurangi dari stok_disewa & stok_total
            $sisaHilangAlokasi = $jumlahHilang;
            foreach ($proyek->items as $item) {
                if (!$item->unit) {
                    continue;
                }
                $qtyItem = max(0, (int) $item->jumlah);
                $hilangItem = min($qtyItem, $sisaHilangAlokasi);
                $sisaHilangAlokasi = max(0, $sisaHilangAlokasi - $hilangItem);
                $kembaliItem = max(0, $qtyItem - $hilangItem);

                if ($kembaliItem > 0) {
                    $item->unit->kembalikanStok($kembaliItem, 'Sewa');
                }
                if ($hilangItem > 0) {
                    $item->unit->stok_disewa = max(0, (int) ($item->unit->stok_disewa ?? 0) - $hilangItem);
                    $item->unit->stok_total  = max(0, (int) ($item->unit->stok_total ?? 0) - $hilangItem);
                    $item->unit->save();
                }
                $item->unit->lepaskanDariMitra($proyek->nama_klien);
            }

            // Otomatis terbitkan Invoice Ganti Rugi apabila ada biaya kerusakan/kehilangan dan dicentang
            $invoiceGantiRugiNo = null;
            if ($totalDenda > 0 && $request->boolean('terbitkan_invoice_denda', true)) {
                $invoiceGantiRugiNo = PembayaranInvoice::generateNomorInvoice();
                $invPayload = [
                    'id_kontrak'      => $proyek->id_kontrak,
                    'id_request'      => $proyek->id_request,
                    'nomor_invoice'   => $invoiceGantiRugiNo,
                    'tipe'            => 'Ganti Rugi',
                    'periode_tagihan' => mb_strimwidth("Ganti Rugi Kontrak ({$kondisi})", 0, 100, ''),
                    'tgl_jatuh_tempo' => date('Y-m-d', strtotime('+14 days')),
                    'nominal_dasar'   => $totalDenda,
                    'total_tagihan'   => $totalDenda,
                    'status_bayar'    => 'Menunggu Pembayaran',
                    'catatan'         => "Perhitungan Kondisi Kontrak: {$kondisi} | Unit Rusak: {$jumlahRusak} (Rp " . number_format($biayaRusak, 0, ',', '.') . ") | Unit Hilang: {$jumlahHilang} (Rp " . number_format($biayaHilang, 0, ',', '.') . ')' . (!empty($validated['catatan_bongkar']) ? ' | Catatan: ' . $validated['catatan_bongkar'] : ''),
                ];
                if (\Illuminate\Support\Facades\Schema::hasColumn('pembayaran_invoice', 'jenis_pajak')) {
                    $invPayload['jenis_pajak']   = 'none';
                    $invPayload['ppn_persen']    = 0;
                    $invPayload['ppn_nominal']   = 0;
                    $invPayload['pph23_persen']  = 0;
                    $invPayload['pph23_nominal'] = 0;
                }
                PembayaranInvoice::create($invPayload);
            }

            $detailDendaLog = $totalDenda > 0
                ? " Rincian Ganti Rugi: {$jumlahRusak} unit rusak (Rp " . number_format($biayaRusak, 0, ',', '.') . "), {$jumlahHilang} unit hilang (Rp " . number_format($biayaHilang, 0, ',', '.') . "), Total Denda Rp " . number_format($totalDenda, 0, ',', '.') . ($invoiceGantiRugiNo ? " — Invoice {$invoiceGantiRugiNo} diterbitkan." : '.')
                : ' Seluruh unit dikembalikan dalam kondisi baik ke Gudang Pusat.';

            ActivityLog::catat(
                $proyek->id_request,
                $proyek->id_kontrak,
                'Pembongkaran & Kondisi Kontrak',
                "Perangkat diselesaikan pada {$validated['tanggal_bongkar']} dengan kondisi '{$kondisi}'.{$detailDendaLog}"
            );

            DB::commit();

            $flashMsg = $totalDenda > 0
                ? "Penyelesaian kontrak dicatat ({$kondisi}) dengan total ganti rugi Rp " . number_format($totalDenda, 0, ',', '.') . ($invoiceGantiRugiNo ? " dan invoice {$invoiceGantiRugiNo} otomatis diterbitkan." : '.')
                : 'Penyewaan telah diselesaikan! Unit perangkat telah dikembalikan statusnya menjadi Tersedia di gudang.';

            return redirect()->route('admin.proyek.detail', ['id' => $proyek->id_request, 'tab' => 'akhir-kontrak'])
                ->with('success', $flashMsg);
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal memproses pembongkaran: ' . $e->getMessage());
        }
    }

    /**
     * Admin menyetujui pengajuan Adendum Kontrak dari klien.
     */
    public function setujuiAddendumKlien(ApproveAddendumRequest $request, $id, $add_id)
    {
        $proyek = RentalRequest::with(['kontrak', 'pelanggan'])->findOrFail($id);
        $kontrak = $proyek->kontrak;
        $addendum = KontrakAddendum::where('id_addendum', $add_id)
            ->where(function ($q) use ($proyek, $kontrak) {
                $q->where('id_request', $proyek->id_request);
                if ($kontrak) {
                    $q->orWhere('id_kontrak', $kontrak->id_kontrak);
                }
            })->firstOrFail();

        $validated = $request->validated();

        DB::beginTransaction();
        try {
            $durasiBulan        = (int) ($validated['durasi_bulan'] ?? $addendum->durasi_bulan);
            $totalUnit          = (int) ($validated['total_unit'] ?? $addendum->total_unit);
            $tambahanBulanan    = (float) $validated['tambahan_bulanan'];
            $totalNilaiAddendum = $tambahanBulanan * $durasiBulan;

            $catatanFinal = $addendum->catatan;
            if (!empty($validated['catatan_admin'])) {
                $catatanFinal = ($catatanFinal ? $catatanFinal . "\n\n" : '') . '[Persetujuan Admin]: ' . $validated['catatan_admin'];
            }

            $addendum->update([
                'id_kontrak'           => $kontrak ? $kontrak->id_kontrak : $addendum->id_kontrak,
                'status_addendum'      => 'Aktif',
                'durasi_bulan'         => $durasiBulan,
                'total_unit'           => $totalUnit,
                'tambahan_bulanan'     => $tambahanBulanan,
                'total_nilai_addendum' => $totalNilaiAddendum,
                'catatan'              => $catatanFinal,
            ]);

            $namaMitraAdd = $proyek->pelanggan ? $proyek->pelanggan->nama_perusahaan : $proyek->nama_klien;
            $items = RentalRequestItem::where('id_addendum', $addendum->id_addendum)->get();
            foreach ($items as $it) {
                if ($it->unit) {
                    $it->unit->kurangiStok((int) $it->jumlah, 'Sewa');
                    $it->unit->tandaiDipinjamMitra($namaMitraAdd, $kontrak ? $kontrak->lokasi_site : $proyek->lokasi_site, $kontrak ? $kontrak->tgl_selesai : null);
                    $it->update([
                        'nama_unit_snapshot' => $it->unit->nama_unit,
                        'catatan'            => 'Adendum Disetujui: ' . $addendum->judul_addendum,
                    ]);
                } else {
                    $it->update([
                        'catatan' => 'Adendum Disetujui: ' . $addendum->judul_addendum,
                    ]);
                }
            }

            if ($kontrak) {
                $kontrak->unit_terpasang += $totalUnit;
                $kontrak->nilai_kontrak += $totalNilaiAddendum;
                $kontrak->save();
            }

            $proyek->estimasi_total += $totalNilaiAddendum;
            $proyek->save();

            $terbitkanInv = $request->boolean('terbitkan_invoice', true);
            if ($terbitkanInv && $tambahanBulanan > 0) {
                PembayaranInvoice::create([
                    'id_kontrak'      => $kontrak ? $kontrak->id_kontrak : $proyek->id_kontrak,
                    'id_request'      => $proyek->id_request,
                    'nomor_invoice'   => PembayaranInvoice::generateNomorInvoice(),
                    'tipe'            => 'Bulanan',
                    'periode_tagihan' => mb_strimwidth("ADD {$addendum->nomor_addendum} (" . date('M Y') . ')', 0, 100, ''),
                    'tgl_jatuh_tempo' => date('Y-m-d', strtotime('+14 days')),
                    'total_tagihan'   => round($tambahanBulanan, 2),
                    'status_bayar'    => 'Menunggu Pembayaran',
                    'catatan'         => "Tagihan awal Adendum: {$addendum->judul_addendum} (+{$totalUnit} Unit)",
                ]);
            }

            ActivityLog::catat(
                $proyek->id_request,
                $kontrak ? $kontrak->id_kontrak : null,
                'Persetujuan Adendum Klien',
                "Admin menyetujui pengajuan Adendum {$addendum->nomor_addendum} dari klien. Penambahan {$totalUnit} unit senilai Rp " . number_format($totalNilaiAddendum, 0, ',', '.') . ' diaktifkan.'
            );

            DB::commit();

            return redirect()->route('admin.proyek.detail', ['id' => $proyek->id_request, 'tab' => 'kontrak'])
                ->with('success', "Adendum {$addendum->nomor_addendum} berhasil disetujui dan diberlakukan pada kontrak!");
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal menyetujui Adendum: ' . $e->getMessage());
        }
    }

    /**
     * Admin menolak pengajuan Adendum Kontrak dari klien.
     */
    public function tolakAddendumKlien(Request $request, $id, $add_id)
    {
        $proyek = RentalRequest::with(['kontrak'])->findOrFail($id);
        $addendum = KontrakAddendum::where('id_addendum', $add_id)
            ->where(function ($q) use ($proyek) {
                $q->where('id_request', $proyek->id_request);
                if ($proyek->id_kontrak) {
                    $q->orWhere('id_kontrak', $proyek->id_kontrak);
                }
            })->firstOrFail();

        $alasan = $request->input('alasan_penolakan', 'Tidak memenuhi kualifikasi atau stok tidak tersedia');

        $addendum->update([
            'status_addendum' => 'Ditolak',
            'catatan'         => ($addendum->catatan ? $addendum->catatan . "\n\n" : '') . '[Ditolak Admin]: ' . $alasan,
        ]);

        ActivityLog::catat(
            $proyek->id_request,
            $proyek->id_kontrak,
            'Penolakan Adendum Klien',
            "Pengajuan Adendum {$addendum->nomor_addendum} ditolak oleh Admin. Alasan: {$alasan}"
        );

        return redirect()->route('admin.proyek.detail', ['id' => $proyek->id_request, 'tab' => 'kontrak'])
            ->with('success', "Pengajuan Adendum {$addendum->nomor_addendum} telah ditolak.");
    }
}

