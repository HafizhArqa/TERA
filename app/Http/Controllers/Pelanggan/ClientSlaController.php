<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pelanggan\ConfirmClientSlaRequest;
use App\Http\Requests\Pelanggan\EvaluateContractSlaRequest;
use App\Http\Requests\Pelanggan\StoreClientSlaRequest;
use App\Models\ActivityLog;
use App\Models\KontrakSewa;
use App\Models\SlaTicket;
use App\Services\ClientPortalService;
use App\Services\SchemaCompatibilityService;
use App\Services\SlaAutomationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ClientSlaController extends Controller
{
    public function __construct(
        private readonly ClientPortalService $clientPortalService,
        private readonly SlaAutomationService $slaService
    ) {}

    public function index(Request $request)
    {
        return redirect()->to(route('pelanggan.penyewaan.history', $request->query()) . '#sectionSlaPelanggan');
    }

    public function store(StoreClientSlaRequest $request)
    {
        $activePelanggan = $this->clientPortalService->getActivePelanggan();
        if (!$activePelanggan) {
            return redirect()->route('profile.edit')
                ->with('warning', 'Lengkapi profil perusahaan Anda terlebih dahulu sebelum membuat tiket layanan SLA.');
        }

        $validated = $request->validated();

        // Validasi isolasi kepemilikan & status kontrak harus Aktif (disetujui Admin)
        $pelangganIds = $this->clientPortalService->getRelevantPelangganIds();
        $idKontrak = (int) $validated['id_kontrak'];
        $ownedKontrak = KontrakSewa::where('id_kontrak', $idKontrak)
            ->whereIn('id_pelanggan', $pelangganIds)
            ->first();
        if (!$ownedKontrak) {
            return redirect()->back()->withInput()
                ->with('error', 'Kontrak yang dipilih tidak valid atau bukan milik perusahaan Anda.');
        }
        if ($ownedKontrak->status_kontrak !== 'Aktif') {
            return redirect()->back()->withInput()
                ->with('error', 'Layanan SLA hanya tersedia untuk kontrak sewa yang sudah disetujui dan berstatus Aktif oleh Admin.');
        }

        $validated['id_pelanggan']     = $ownedKontrak->id_pelanggan;
        $validated['prioritas']        = $this->slaService->resolvePriorityByCategory($validated['kategori_gangguan']);
        $validated['butuh_tukar_unit'] = $request->boolean('butuh_tukar_unit');

        try {
            $ticket = $this->slaService->createTicket($validated, auth()->user(), 'Klien');
            return redirect()->back()
                ->with('success', "Tiket SLA {$ticket->nomor_tiket} berhasil dikirim ke Tim Teknis Admin! Estimasi respon maksimal {$ticket->batas_respon_at->format('d M Y H:i')}, target selesai {$ticket->batas_selesai_at->format('d M Y H:i')}.");
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function konfirmasi(ConfirmClientSlaRequest $request, $id)
    {
        $pelangganIds = $this->clientPortalService->getRelevantPelangganIds();
        $ticket = SlaTicket::where('id_sla', $id)
            ->whereIn('id_pelanggan', $pelangganIds)
            ->firstOrFail();

        if ($ticket->status === 'Ditutup') {
            return redirect()->back()->with('warning', "Tiket SLA {$ticket->nomor_tiket} sudah dikonfirmasi dan ditutup sebelumnya.");
        }

        $validated = $request->validated();

        try {
            $this->slaService->confirmByClient($ticket, (int) $validated['rating_klien'], $validated['ulasan_klien'] ?? null, auth()->user());
            return redirect()->back()
                ->with('success', "Terima kasih! Tiket SLA {$ticket->nomor_tiket} telah dikonfirmasi selesai dengan rating {$validated['rating_klien']}/5.");
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Gagal mengonfirmasi tiket SLA: ' . $e->getMessage());
        }
    }

    /**
     * Penilaian kinerja layanan PT Utama Telekomindo dari sisi Klien berbasis standar kontrak (toleransi 3%).
     * Klien memilih tingkat evaluasi resmi kontrak (bukan ketik persen bebas), lalu otomatis menghitung sanksi denda jika < target kontrak.
     */
    public function evaluasiKontrak(EvaluateContractSlaRequest $request, $id)
    {
        SchemaCompatibilityService::ensureKontrakRevisionColumns();

        $pelangganIds = $this->clientPortalService->getRelevantPelangganIds();
        $kontrak = KontrakSewa::with('pelanggan')
            ->where('id_kontrak', $id)
            ->whereIn('id_pelanggan', $pelangganIds)
            ->firstOrFail();

        if ($kontrak->status_kontrak !== 'Aktif' || $kontrak->tipe_transaksi === 'Jual Lepas') {
            return redirect()->back()
                ->with('error', 'Evaluasi kinerja SLA hanya tersedia untuk kontrak sewa yang berstatus Aktif.');
        }

        $validated = $request->validated();
        $tierKey = $validated['tingkat_kinerja'];
        $tier = SlaAutomationService::CLIENT_SLA_EVALUATION_TIERS[$tierKey];
        $skor = (float) $tier['skor'];
        $catatan = trim((string) ($validated['catatan_evaluasi'] ?? ''));

        $updated = $this->slaService->syncContractSlaPricing((int) $kontrak->id_kontrak, $skor, false) ?: $kontrak->fresh();

        if (Schema::hasColumn('kontrak_sewa', 'sla_evaluasi_klien_catatan')) {
            $updated->sla_evaluasi_klien_catatan = $catatan !== '' ? $catatan : $tier['label'];
            $updated->sla_evaluasi_klien_at = now();
            $updated->save();
        }

        $fin = $this->slaService->getContractSlaFinancials($updated);
        $statusRingkas = $fin['kena_denda']
            ? "KENA DENDA SLA (-{$fin['penalti_persen']}% / -Rp " . number_format($fin['potongan_bulanan'], 0, ',', '.') . '/bln)'
            : "Memenuhi standar kontrak (>= {$fin['sla_target_persen']}%, toleransi {$fin['toleransi_persen']}%, Denda Rp 0)";

        ActivityLog::catat(
            $updated->id_request,
            $updated->id_kontrak,
            'Evaluasi Kinerja SLA oleh Klien',
            "Mitra ({$updated->pelanggan?->nama_perusahaan}) menilai kinerja PT untuk kontrak {$updated->nomor_kontrak}: {$tier['label']} -> {$statusRingkas}." . ($catatan !== '' ? " Catatan: {$catatan}" : '')
        );

        $waUrl = ClientPortalService::generateSlaEvaluationWhatsAppUrl($updated, $fin, $catatan !== '' ? $catatan : $tier['label']);

        return redirect()->back()
            ->with('success', "Penilaian kinerja SLA kontrak {$updated->nomor_kontrak} ({$fin['sla_persen']}%) tersimpan: {$statusRingkas}.")
            ->with('wa_redirect_url', $waUrl)
            ->with('wa_redirect_label', 'Kirim Notif WA Direktur U-TEL');
    }
}
