<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pelanggan\StoreClientPaymentRequest;
use App\Models\PembayaranDetail;
use App\Models\ActivityLog;
use App\Services\ClientPortalService;
use App\Services\ProyekDocumentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClientAngsuranController extends Controller
{
    public function __construct(
        private readonly ClientPortalService $clientPortalService,
        private readonly ProyekDocumentService $documentService
    ) {}

    /**
     * Menampilkan halaman Tracking Angsuran & Tagihan Invoice milik pelanggan.
     */
    public function index(Request $request)
    {
        $statusFilter = $request->input('status', 'Semua');
        $tipeFilter   = $request->input('tipe', 'Semua');
        $search       = trim($request->input('search', ''));

        $allInvoices = $this->clientPortalService->getClientInvoicesQuery()
            ->where('status_bayar', '!=', 'Dibatalkan')
            ->orderBy('tgl_jatuh_tempo', 'asc')
            ->get();

        // Hitung KPI Ringkasan Angsuran Klien
        $totalNilaiTagihan = $allInvoices->sum('total_tagihan');
        $totalTerbayar     = $allInvoices->sum(fn($inv) => $inv->total_terbayar);
        $totalSisaTagihan  = $allInvoices->sum(fn($inv) => $inv->sisa_tagihan);

        $tagihanMendekatiAtauLewat = $allInvoices->filter(function ($inv) {
            return $inv->status_bayar !== 'Lunas'
                && $inv->tgl_jatuh_tempo
                && $inv->tgl_jatuh_tempo->lte(now()->addDays(7));
        })->count();

        // Terapkan filter pada koleksi
        $invoices = $allInvoices->filter(function ($inv) use ($statusFilter, $tipeFilter, $search) {
            if ($statusFilter !== 'Semua') {
                if ($statusFilter === 'Belum Lunas') {
                    if ($inv->status_bayar === 'Lunas') {
                        return false;
                    }
                } elseif ($statusFilter === 'Menunggu Verifikasi') {
                    $hasPending = $inv->detailPembayaran->where('status_verifikasi', 'Menunggu Verifikasi')->isNotEmpty();
                    if (!$hasPending) {
                        return false;
                    }
                } elseif ($inv->status_bayar !== $statusFilter) {
                    return false;
                }
            }

            if ($tipeFilter !== 'Semua' && $inv->tipe !== $tipeFilter) {
                return false;
            }

            if (!empty($search)) {
                $haystack = strtolower(
                    $inv->nomor_invoice . ' ' .
                    ($inv->periode_tagihan ?? '') . ' ' .
                    ($inv->kontrakSewa->nomor_kontrak ?? '') . ' ' .
                    ($inv->kontrakSewa->judul_proyek ?? '') . ' ' .
                    ($inv->rentalRequest->nomor_request ?? '')
                );
                if (!str_contains($haystack, strtolower($search))) {
                    return false;
                }
            }

            return true;
        });

        $activePelanggan = $this->clientPortalService->getActivePelanggan();
        $autoTrfCode = $this->clientPortalService->generateTransferCode();

        return view('pelanggan.angsuran', compact(
            'invoices',
            'allInvoices',
            'totalNilaiTagihan',
            'totalTerbayar',
            'totalSisaTagihan',
            'tagihanMendekatiAtauLewat',
            'statusFilter',
            'tipeFilter',
            'search',
            'activePelanggan',
            'autoTrfCode'
        ));
    }

    /**
     * Menyimpan konfirmasi pembayaran & bukti transfer dari Pelanggan.
     * Terhubung langsung ke Admin (Tab Pembayaran Proyek & Monitoring Angsuran Admin).
     */
    public function bayar(StoreClientPaymentRequest $request, $id)
    {
        $invoice = $this->clientPortalService->getClientInvoicesQuery()
            ->where('id_pembayaran', $id)
            ->firstOrFail();

        if (in_array($invoice->status_bayar, ['Lunas', 'Dibatalkan'], true)) {
            return redirect()->back()
                ->with('error', "Pembayaran tidak dapat diproses karena invoice {$invoice->nomor_invoice} sudah berstatus {$invoice->status_bayar}.");
        }

        $validated = $request->validated();

        // Anti-redundansi: cegah duplikasi referensi transfer yang sama atau pembayaran pending identik
        $manualRef = trim((string) ($validated['referensi_transfer'] ?? ''));
        if ($manualRef !== '' && PembayaranDetail::whereRaw('LOWER(TRIM(referensi_transfer)) = ?', [strtolower($manualRef)])->exists()) {
            return redirect()->back()->withInput()
                ->with('error', "Data duplikat terdeteksi! Nomor referensi transfer \"{$manualRef}\" sudah pernah dikirim sebelumnya.");
        }

        $dupPendingPay = PembayaranDetail::where('id_pembayaran', $invoice->id_pembayaran)
            ->where('status_verifikasi', 'Menunggu Verifikasi')
            ->whereDate('tanggal_bayar', $validated['tanggal_bayar'])
            ->where('nominal_diterima', (float) $validated['nominal_diterima'])
            ->whereRaw('LOWER(TRIM(bank_pengirim)) = ?', [strtolower(trim((string) $validated['bank_pengirim']))])
            ->exists();
        if ($dupPendingPay) {
            return redirect()->back()->withInput()
                ->with('error', "Pembayaran duplikat dicegah! Konfirmasi pembayaran identik untuk invoice {$invoice->nomor_invoice} saat ini masih menunggu verifikasi Admin.");
        }

        $targetReqId     = $invoice->id_request ?: ($invoice->kontrakSewa ? $invoice->kontrakSewa->id_request : null);
        $targetKontrakId = $invoice->id_kontrak ?: ($invoice->rentalRequest ? $invoice->rentalRequest->id_kontrak : null);

        DB::beginTransaction();
        try {
            $pathTransfer = null;
            if ($request->hasFile('file_bukti_transfer')) {
                $doc = $this->documentService->storePrivateDocument(
                    $request->file('file_bukti_transfer'),
                    'proyek/pembayaran',
                    [
                        'id_request'    => $targetReqId,
                        'id_kontrak'    => $targetKontrakId,
                        'id_pembayaran' => $invoice->id_pembayaran,
                        'jenis_dokumen' => 'Bukti Transfer',
                        'keterangan'    => 'Bukti Transfer Klien - Invoice ' . $invoice->nomor_invoice,
                    ]
                );
                $pathTransfer = $doc->path_file;
            }

            // Auto-generate kode TRF unik dari sistem apabila kosong atau bentrok
            $refTransfer = trim((string) ($validated['referensi_transfer'] ?? ''));
            if ($refTransfer === '' || PembayaranDetail::where('referensi_transfer', $refTransfer)->exists()) {
                $refTransfer = $this->clientPortalService->generateTransferCode($invoice->id_pembayaran);
            }

            // Buat record rincian pembayaran dengan status 'Menunggu Verifikasi' agar Admin dapat memverifikasi
            $detail = PembayaranDetail::create([
                'id_pembayaran'       => $invoice->id_pembayaran,
                'tanggal_bayar'       => $validated['tanggal_bayar'],
                'nominal_diterima'    => $validated['nominal_diterima'],
                'nama_pengirim'       => $validated['nama_pengirim'],
                'bank_pengirim'       => $validated['bank_pengirim'],
                'referensi_transfer'  => $refTransfer,
                'catatan_admin'       => !empty($validated['catatan']) ? ('Catatan Klien: ' . $validated['catatan']) : 'Diunggah melalui Portal Klien TERA',
                'file_bukti_transfer' => $pathTransfer,
                'status_verifikasi'   => 'Menunggu Verifikasi',
            ]);

            // Update metadata pada invoice induk
            $invoice->tgl_bayar    = $validated['tanggal_bayar'];
            $invoice->metode_bayar = $validated['bank_pengirim'];
            if ($pathTransfer) {
                $invoice->bukti_bayar = $pathTransfer;
            }
            $invoice->save();

            // Catat di ActivityLog agar Admin langsung melihat di lini masa proyek
            ActivityLog::catat(
                $targetReqId,
                $targetKontrakId,
                'Konfirmasi Pembayaran Klien',
                "Pelanggan ({$validated['nama_pengirim']}) mengirimkan bukti pembayaran Rp " . number_format($validated['nominal_diterima'], 0, ',', '.') . " via {$validated['bank_pengirim']} (Kode Ref: {$refTransfer}) untuk Invoice {$invoice->nomor_invoice} (Menunggu Verifikasi Admin)."
            );

            DB::commit();

            // Siapkan URL WhatsApp Konfirmasi ke Admin PT Utama Telekomindo
            $waUrl = $this->clientPortalService->generatePaymentWhatsAppUrl($invoice, $detail);

            return redirect()->back()
                ->with('success', "Bukti bayar {$invoice->nomor_invoice} terkirim (Ref: {$refTransfer}).")
                ->with('wa_redirect_url', $waUrl)
                ->with('wa_redirect_label', 'Konfirmasi WA');
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan konfirmasi pembayaran: ' . $e->getMessage());
        }
    }
}

