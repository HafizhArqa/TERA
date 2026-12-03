<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RecordPembayaranRequest;
use App\Http\Requests\Admin\StoreInvoiceDraftRequest;
use App\Http\Requests\Admin\StoreLegacyInvoiceRequest;
use App\Http\Requests\Admin\UpdateInvoiceRequest;
use App\Http\Requests\Admin\VerifyLegacyInvoiceRequest;
use App\Http\Requests\Admin\VerifyPembayaranRequest;
use App\Models\ActivityLog;
use App\Models\KontrakSewa;
use App\Models\PembayaranDetail;
use App\Models\PembayaranInvoice;
use App\Models\RentalRequest;
use App\Services\ProyekDocumentService;
use App\Services\SchemaCompatibilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProyekInvoiceController extends Controller
{
    public function __construct(
        private readonly ProyekDocumentService $documentService
    ) {}

    /**
     * Membuat draft tagihan invoice baru untuk proyek (Tab 5).
     */
    public function buatInvoiceDraft(StoreInvoiceDraftRequest $request, $id)
    {
        $proyek = RentalRequest::findOrFail($id);
        $validated = $request->validated();
        $cleanPeriode = $validated['periode_tagihan'];

        $dupInv = PembayaranInvoice::where(function ($q) use ($proyek) {
                $q->where('id_request', $proyek->id_request);
                if ($proyek->id_kontrak) {
                    $q->orWhere('id_kontrak', $proyek->id_kontrak);
                }
            })
            ->where('tipe', $validated['tipe'])
            ->whereRaw('LOWER(TRIM(periode_tagihan)) = ?', [strtolower($cleanPeriode)])
            ->where('status_bayar', '!=', 'Dibatalkan')
            ->first();
        if ($dupInv) {
            return redirect()->back()->withInput()
                ->with('error', "Data invoice duplikat terdeteksi! Tagihan {$validated['tipe']} untuk periode \"{$cleanPeriode}\" sudah terdaftar ({$dupInv->nomor_invoice}).");
        }

        SchemaCompatibilityService::ensureInvoiceTaxColumns();

        DB::beginTransaction();
        try {
            $nomorInvoice = PembayaranInvoice::generateNomorInvoice();

            $idKontrak = $proyek->id_kontrak;
            if (!$idKontrak && $proyek->kontrak) {
                $idKontrak = $proyek->kontrak->id_kontrak;
                $proyek->id_kontrak = $idKontrak;
                $proyek->save();
            }

            $jenisPajak = (string) ($validated['jenis_pajak'] ?? 'none');
            $dppBase = isset($validated['nominal_dasar']) && (float) $validated['nominal_dasar'] > 0
                ? (float) $validated['nominal_dasar']
                : (float) ($validated['total_tagihan'] ?? 0);
            $tax = PembayaranInvoice::calculateTaxPayload($dppBase, $jenisPajak);

            $payload = [
                'id_kontrak'      => $idKontrak,
                'id_request'      => $proyek->id_request,
                'nomor_invoice'   => $nomorInvoice,
                'tipe'            => $validated['tipe'],
                'periode_tagihan' => $validated['periode_tagihan'],
                'tgl_jatuh_tempo' => $validated['tgl_jatuh_tempo'],
                'nominal_dasar'   => $tax['nominal_dasar'],
                'total_tagihan'   => $tax['total_tagihan'],
                'status_bayar'    => 'Draft',
                'catatan'         => $validated['catatan'] ?? null,
            ];
            if (Schema::hasColumn('pembayaran_invoice', 'jenis_pajak')) {
                $payload['jenis_pajak']   = $tax['jenis_pajak'];
                $payload['ppn_persen']    = $tax['ppn_persen'];
                $payload['ppn_nominal']   = $tax['ppn_nominal'];
                $payload['pph23_persen']  = $tax['pph23_persen'];
                $payload['pph23_nominal'] = $tax['pph23_nominal'];
            }

            PembayaranInvoice::create($payload);

            $taxSummary = [];
            if ($tax['ppn_nominal'] > 0) {
                $taxSummary[] = '+PPN 11% Rp ' . number_format($tax['ppn_nominal'], 0, ',', '.');
            }
            if ($tax['pph23_nominal'] > 0) {
                $taxSummary[] = '-PPh 23 2% Rp ' . number_format($tax['pph23_nominal'], 0, ',', '.');
            }
            $taxNote = !empty($taxSummary) ? ' [' . implode(', ', $taxSummary) . ']' : '';

            ActivityLog::catat(
                $proyek->id_request,
                $proyek->id_kontrak,
                'Pembuatan Draft Invoice',
                "Draft tagihan {$nomorInvoice} ({$validated['tipe']} - {$validated['periode_tagihan']}) DPP Rp " . number_format($tax['nominal_dasar'], 0, ',', '.') . "{$taxNote} -> Total Rp " . number_format($tax['total_tagihan'], 0, ',', '.') . " berhasil dibuat."
            );

            DB::commit();

            return redirect()->route('admin.proyek.detail', ['id' => $proyek->id_request, 'tab' => 'tagihan'])
                ->with('success', "Draft invoice {$nomorInvoice} berhasil dibuat! Anda dapat memeriksanya sebelum diterbitkan.");
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->withInput()->with('error', 'Gagal membuat draft invoice: ' . $e->getMessage());
        }
    }

    /**
     * Menerbitkan invoice dari Draft menjadi Menunggu Pembayaran (Tab 5).
     */
    public function terbitkanInvoice(Request $request, $id, $inv)
    {
        $proyek = RentalRequest::findOrFail($id);
        $invoice = PembayaranInvoice::where(function ($q) use ($proyek) {
            $q->where('id_request', $proyek->id_request);
            if ($proyek->id_kontrak) {
                $q->orWhere('id_kontrak', $proyek->id_kontrak);
            }
        })->where('id_pembayaran', $inv)->firstOrFail();

        DB::beginTransaction();
        try {
            $invoice->status_bayar = 'Menunggu Pembayaran';
            $invoice->tanggal_kirim = now();
            $invoice->save();

            ActivityLog::catat(
                $proyek->id_request,
                $proyek->id_kontrak,
                'Penerbitan Invoice Tagihan',
                "Invoice {$invoice->nomor_invoice} telah resmi diterbitkan ke status Menunggu Pembayaran."
            );

            DB::commit();

            return redirect()->route('admin.proyek.detail', ['id' => $proyek->id_request, 'tab' => 'tagihan'])
                ->with('success', "Invoice {$invoice->nomor_invoice} resmi diterbitkan!");
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal menerbitkan invoice: ' . $e->getMessage());
        }
    }

    /**
     * Mencatat penerimaan pembayaran manual / transfer bank (Tab 6).
     */
    public function catatPembayaran(RecordPembayaranRequest $request, $id)
    {
        $proyek = RentalRequest::findOrFail($id);
        $validated = $request->validated();

        $invoice = PembayaranInvoice::findOrFail($validated['id_pembayaran']);

        if (in_array($invoice->status_bayar, ['Lunas', 'Dibatalkan'], true)) {
            return redirect()->back()->withInput()
                ->with('error', "Pembayaran tidak dapat dicatat karena invoice {$invoice->nomor_invoice} sudah berstatus {$invoice->status_bayar}.");
        }

        $cleanRef = trim((string) ($validated['referensi_transfer'] ?? ''));
        if ($cleanRef !== '' && PembayaranDetail::whereRaw('LOWER(TRIM(referensi_transfer)) = ?', [strtolower($cleanRef)])->exists()) {
            return redirect()->back()->withInput()
                ->with('error', "Data pembayaran duplikat! Nomor referensi transfer \"{$cleanRef}\" sudah pernah dicatat sebelumnya.");
        }

        $dupPay = PembayaranDetail::where('id_pembayaran', $invoice->id_pembayaran)
            ->whereDate('tanggal_bayar', $validated['tanggal_bayar'])
            ->where('nominal_diterima', (float) $validated['nominal_diterima'])
            ->whereRaw('LOWER(TRIM(nama_pengirim)) = ?', [strtolower(trim((string) $validated['nama_pengirim']))])
            ->where('created_at', '>=', now()->subMinutes(5))
            ->exists();
        if ($dupPay) {
            return redirect()->back()->withInput()
                ->with('error', "Pencatatan pembayaran ganda dicegah! Pembayaran identik untuk invoice {$invoice->nomor_invoice} baru saja dicatat.");
        }

        SchemaCompatibilityService::ensureInvoiceTaxColumns();

        DB::beginTransaction();
        try {
            $pathTransfer = null;
            if ($request->hasFile('file_bukti_transfer')) {
                $doc = $this->documentService->storePrivateDocument(
                    $request->file('file_bukti_transfer'),
                    'proyek/pembayaran',
                    [
                        'id_request'    => $proyek->id_request,
                        'id_kontrak'    => $proyek->id_kontrak,
                        'id_pembayaran' => $invoice->id_pembayaran,
                        'jenis_dokumen' => 'Bukti Transfer',
                        'keterangan'    => 'Bukti Transfer Bank - ' . $invoice->nomor_invoice,
                    ]
                );
                $pathTransfer = $doc->path_file;
            }

            // Potongan PPh 23 (2%) saat pembayaran apabila dipilih dan belum terpotong di faktur
            $pph23Potongan = 0.0;
            $applyPph23OnPay = $request->boolean('potong_pph23');
            if ($applyPph23OnPay) {
                $dppInv = $invoice->dpp_amount;
                if ((float) ($invoice->pph23_persen ?? 0) <= 0 && Schema::hasColumn('pembayaran_invoice', 'pph23_persen')) {
                    $newMode = ((float) ($invoice->ppn_persen ?? 0) > 0) ? 'ppn_11_pph23_2' : 'pph23_2';
                    $recalc = PembayaranInvoice::calculateTaxPayload($dppInv, $newMode);
                    $invoice->nominal_dasar = $recalc['nominal_dasar'];
                    $invoice->jenis_pajak   = $recalc['jenis_pajak'];
                    $invoice->ppn_persen    = $recalc['ppn_persen'];
                    $invoice->ppn_nominal   = $recalc['ppn_nominal'];
                    $invoice->pph23_persen  = $recalc['pph23_persen'];
                    $invoice->pph23_nominal = $recalc['pph23_nominal'];
                    $invoice->total_tagihan = $recalc['total_tagihan'];
                    $invoice->save();
                    $pph23Potongan = $recalc['pph23_nominal'];
                } else {
                    $pph23Potongan = (float) ($invoice->pph23_nominal ?? 0);
                }
            } elseif ((float) ($invoice->pph23_nominal ?? 0) > 0) {
                $pph23Potongan = (float) $invoice->pph23_nominal;
            }

            $detailPayload = [
                'id_pembayaran'        => $invoice->id_pembayaran,
                'tanggal_bayar'        => $validated['tanggal_bayar'],
                'nominal_diterima'     => $validated['nominal_diterima'],
                'nama_pengirim'        => $validated['nama_pengirim'],
                'bank_pengirim'        => $validated['bank_pengirim'] ?? 'Transfer Bank',
                'referensi_transfer'   => $validated['referensi_transfer'] ?? null,
                'catatan_admin'        => $validated['catatan_admin'] ?? null,
                'file_bukti_transfer'  => $pathTransfer,
                'status_verifikasi'    => 'Terverifikasi',
                'catatan_verifikasi'   => 'Diverifikasi oleh Admin ' . auth()->user()->displayName,
                'id_admin_verifikator' => auth()->id(),
                'tanggal_verifikasi'   => now(),
            ];
            if (Schema::hasColumn('pembayaran_detail', 'pph23_potongan_nominal')) {
                $detailPayload['pph23_potongan_nominal'] = $pph23Potongan;
            }

            PembayaranDetail::create($detailPayload);

            $totalTerbayar = $invoice->detailPembayaran()
                ->where('status_verifikasi', 'Terverifikasi')
                ->sum('nominal_diterima');

            if ($totalTerbayar >= $invoice->total_tagihan) {
                $invoice->status_bayar = 'Lunas';
                $invoice->tgl_bayar = $validated['tanggal_bayar'];
                $invoice->metode_bayar = 'Transfer ' . ($validated['bank_pengirim'] ?: 'Bank');
                $invoice->id_admin_verifikator = auth()->id();
                $invoice->catatan_verifikasi = 'Pembayaran terverifikasi lunas sepenuhnya.';
                $invoice->save();
            }

            ActivityLog::catat(
                $proyek->id_request,
                $proyek->id_kontrak,
                'Pencatatan Pembayaran',
                'Penerimaan pembayaran Rp ' . number_format($validated['nominal_diterima'], 0, ',', '.') . " untuk invoice {$invoice->nomor_invoice} dari {$validated['nama_pengirim']}."
            );

            DB::commit();

            return redirect()->route('admin.proyek.detail', ['id' => $proyek->id_request, 'tab' => 'pembayaran'])
                ->with('success', 'Pembayaran senilai Rp ' . number_format($validated['nominal_diterima'], 0, ',', '.') . ' berhasil dicatat dan diverifikasi!');
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->withInput()->with('error', 'Gagal mencatat pembayaran: ' . $e->getMessage());
        }
    }

    /**
     * Memverifikasi atau menolak mutasi pembayaran (Tab 6).
     */
    public function verifikasiPembayaran(VerifyPembayaranRequest $request, $id, $det)
    {
        $proyek = RentalRequest::findOrFail($id);
        $detail = PembayaranDetail::findOrFail($det);
        $validated = $request->validated();

        DB::beginTransaction();
        try {
            if ($validated['aksi'] === 'terima') {
                $detail->status_verifikasi = 'Terverifikasi';
                $detail->catatan_verifikasi = $validated['catatan_verifikasi'] ?: ('Diterima oleh ' . auth()->user()->displayName);
            } else {
                $detail->status_verifikasi = 'Ditolak';
                $detail->catatan_verifikasi = $validated['catatan_verifikasi'] ?: ('Ditolak oleh ' . auth()->user()->displayName);
            }

            $detail->id_admin_verifikator = auth()->id();
            $detail->tanggal_verifikasi = now();
            $detail->save();

            $invoice = $detail->pembayaran;
            $totalTerbayar = $invoice->detailPembayaran()
                ->where('status_verifikasi', 'Terverifikasi')
                ->sum('nominal_diterima');

            if ($totalTerbayar >= $invoice->total_tagihan) {
                $invoice->status_bayar = 'Lunas';
                $invoice->tgl_bayar = $detail->tanggal_bayar;
                $invoice->save();
            } elseif ($invoice->status_bayar === 'Lunas') {
                $invoice->status_bayar = 'Menunggu Pembayaran';
                $invoice->save();
            }

            ActivityLog::catat(
                $proyek->id_request,
                $proyek->id_kontrak,
                'Verifikasi Pembayaran',
                'Pembayaran Rp ' . number_format($detail->nominal_diterima, 0, ',', '.') . " diubah menjadi: {$detail->status_verifikasi}."
            );

            DB::commit();

            return redirect()->route('admin.proyek.detail', ['id' => $proyek->id_request, 'tab' => 'pembayaran'])
                ->with('success', "Status pembayaran berhasil diubah menjadi {$detail->status_verifikasi}.");
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal memverifikasi pembayaran: ' . $e->getMessage());
        }
    }

    /**
     * Menambahkan tagihan invoice baru untuk kontrak terkait (legacy route).
     */
    public function storeInvoice(StoreLegacyInvoiceRequest $request, $id)
    {
        $kontrak = KontrakSewa::findOrFail($id);
        $validated = $request->validated();

        $cleanPeriodeLegacy = preg_replace('/\s+/', ' ', trim((string) ($validated['periode_tagihan'] ?? '')));
        if ($cleanPeriodeLegacy !== '') {
            $dupLegacyInv = PembayaranInvoice::where('id_kontrak', $kontrak->id_kontrak)
                ->where('tipe', $validated['tipe'])
                ->whereRaw('LOWER(TRIM(periode_tagihan)) = ?', [strtolower($cleanPeriodeLegacy)])
                ->where('status_bayar', '!=', 'Dibatalkan')
                ->first();
            if ($dupLegacyInv) {
                return redirect()->back()->withInput()
                    ->with('error', "Data invoice duplikat terdeteksi! Tagihan {$validated['tipe']} periode \"{$cleanPeriodeLegacy}\" sudah ada ({$dupLegacyInv->nomor_invoice}).");
            }
            $validated['periode_tagihan'] = $cleanPeriodeLegacy;
        }

        DB::beginTransaction();
        try {
            $validated['id_kontrak'] = $kontrak->id_kontrak;
            $validated['id_request'] = $kontrak->id_request;
            $validated['nomor_invoice'] = PembayaranInvoice::generateNomorInvoice();
            $validated['status_bayar'] = 'Menunggu Pembayaran';

            PembayaranInvoice::create($validated);

            DB::commit();

            return redirect()->back()->with('success', 'Invoice baru berhasil diterbitkan untuk kontrak ' . $kontrak->nomor_kontrak);
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal menerbitkan invoice: ' . $e->getMessage());
        }
    }

    /**
     * Verifikasi pelunasan invoice (legacy route).
     */
    public function verifyInvoice(VerifyLegacyInvoiceRequest $request, $id, $inv_id)
    {
        $invoice = PembayaranInvoice::where('id_pembayaran', $inv_id)
            ->where('id_kontrak', $id)
            ->firstOrFail();

        $validated = $request->validated();

        DB::beginTransaction();
        try {
            $invoice->update([
                'status_bayar'         => 'Lunas',
                'tgl_bayar'            => now(),
                'metode_bayar'         => $validated['metode_bayar'] ?? 'Transfer Bank',
                'id_admin_verifikator' => auth()->id(),
                'catatan_verifikasi'   => $validated['catatan_verifikasi'] ?? 'Diverifikasi oleh admin',
            ]);

            ActivityLog::catat(
                $invoice->id_request,
                $invoice->id_kontrak,
                'Verifikasi Pelunasan Invoice',
                "Invoice {$invoice->nomor_invoice} diverifikasi Lunas oleh Admin."
            );

            DB::commit();

            return redirect()->back()->with('success', 'Invoice ' . $invoice->nomor_invoice . ' berhasil diverifikasi lunas!');
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal memverifikasi invoice: ' . $e->getMessage());
        }
    }

    /**
     * Memperbarui data tagihan invoice (nominal, periode, jatuh tempo, status bayar, catatan).
     */
    public function updateInvoice(UpdateInvoiceRequest $request, $id)
    {
        $invoice = PembayaranInvoice::findOrFail($id);
        $validated = $request->validated();
        $cleanPeriodeEdit = $validated['periode_tagihan'];

        if ($validated['status_bayar'] !== 'Dibatalkan') {
            $dupEditInv = PembayaranInvoice::where('id_pembayaran', '!=', $invoice->id_pembayaran)
                ->where(function ($q) use ($invoice) {
                    if ($invoice->id_kontrak) {
                        $q->where('id_kontrak', $invoice->id_kontrak);
                    } elseif ($invoice->id_request) {
                        $q->where('id_request', $invoice->id_request);
                    }
                })
                ->where('tipe', $validated['tipe'])
                ->whereRaw('LOWER(TRIM(periode_tagihan)) = ?', [strtolower($cleanPeriodeEdit)])
                ->where('status_bayar', '!=', 'Dibatalkan')
                ->first();
            if ($dupEditInv) {
                return redirect()->back()->withInput()
                    ->with('error', "Data invoice duplikat terdeteksi! Tagihan {$validated['tipe']} untuk periode \"{$cleanPeriodeEdit}\" sudah terdaftar ({$dupEditInv->nomor_invoice}).");
            }
        }

        SchemaCompatibilityService::ensureInvoiceTaxColumns();

        DB::beginTransaction();
        try {
            $nominalLama = $invoice->total_tagihan;
            $statusLama  = $invoice->status_bayar;

            $jenisPajak = $validated['jenis_pajak'] ?? ($invoice->jenis_pajak ?: 'none');
            $dppBase = array_key_exists('nominal_dasar', $validated) && $validated['nominal_dasar'] !== null
                ? (float) $validated['nominal_dasar']
                : (float) ($validated['total_tagihan'] ?? $invoice->dpp_amount);

            $tax = PembayaranInvoice::calculateTaxPayload($dppBase, (string) $jenisPajak);

            $updatePayload = [
                'tipe'            => $validated['tipe'],
                'periode_tagihan' => $validated['periode_tagihan'],
                'tgl_jatuh_tempo' => $validated['tgl_jatuh_tempo'],
                'nominal_dasar'   => $tax['nominal_dasar'],
                'total_tagihan'   => $tax['total_tagihan'],
                'status_bayar'    => $validated['status_bayar'],
                'catatan'         => $validated['catatan'] ?? null,
                'tgl_bayar'       => ($validated['status_bayar'] === 'Lunas' && !$invoice->tgl_bayar) ? now() : $invoice->tgl_bayar,
            ];
            if (Schema::hasColumn('pembayaran_invoice', 'jenis_pajak')) {
                $updatePayload['jenis_pajak']   = $tax['jenis_pajak'];
                $updatePayload['ppn_persen']    = $tax['ppn_persen'];
                $updatePayload['ppn_nominal']   = $tax['ppn_nominal'];
                $updatePayload['pph23_persen']  = $tax['pph23_persen'];
                $updatePayload['pph23_nominal'] = $tax['pph23_nominal'];
            }

            $invoice->update($updatePayload);

            $taxLog = ($tax['ppn_persen'] > 0 || $tax['pph23_persen'] > 0)
                ? " [Pajak: {$invoice->tax_label}]"
                : '';

            ActivityLog::catat(
                $invoice->id_request,
                $invoice->id_kontrak,
                'Pembaruan Tagihan Invoice',
                "Tagihan {$invoice->nomor_invoice} diperbarui oleh Admin (Nominal: Rp " . number_format($nominalLama, 0, ',', '.') . ' -> Rp ' . number_format($tax['total_tagihan'], 0, ',', '.') . "{$taxLog}, Status: {$statusLama} -> {$validated['status_bayar']})."
            );

            DB::commit();

            return redirect()->back()->with('success', "Tagihan {$invoice->nomor_invoice} berhasil diperbarui di database.");
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->withInput()->with('error', 'Gagal memperbarui tagihan: ' . $e->getMessage());
        }
    }

    /**
     * Menghapus tagihan invoice beserta file lampiran fisiknya secara aman.
     */
    public function destroyInvoice(Request $request, $id)
    {
        $invoice = PembayaranInvoice::with(['detailPembayaran', 'notificationLogs', 'dokumen'])->findOrFail($id);

        DB::beginTransaction();
        try {
            $nomorInvoice = $invoice->nomor_invoice;
            $idRequest    = $invoice->id_request;
            $idKontrak    = $invoice->id_kontrak;
            $nominal      = $invoice->total_tagihan;

            $filesToDelete = [];
            foreach ($invoice->dokumen as $dok) {
                if (!empty($dok->path_file)) {
                    $filesToDelete[] = $dok->path_file;
                }
            }
            foreach ($invoice->detailPembayaran as $det) {
                if (!empty($det->file_bukti_transfer)) {
                    $filesToDelete[] = $det->file_bukti_transfer;
                }
                if (!empty($det->file_bukti_mutasi)) {
                    $filesToDelete[] = $det->file_bukti_mutasi;
                }
            }

            $invoice->detailPembayaran()->delete();
            $invoice->notificationLogs()->delete();
            $invoice->dokumen()->delete();
            $invoice->delete();

            ActivityLog::catat(
                $idRequest,
                $idKontrak,
                'Hapus Tagihan Invoice',
                "Tagihan {$nomorInvoice} (Nominal: Rp " . number_format($nominal, 0, ',', '.') . ') telah dihapus dari sistem oleh Admin.'
            );

            DB::commit();

            $this->documentService->deleteFiles($filesToDelete);

            return redirect()->back()->with('success', "Faktur tagihan {$nomorInvoice} berhasil dihapus.");
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal menghapus tagihan: ' . $e->getMessage());
        }
    }
}

