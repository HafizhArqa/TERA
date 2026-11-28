<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pelanggan\ConfirmClientSlaRequest;
use App\Http\Requests\Pelanggan\StoreClientSlaRequest;
use App\Models\KontrakSewa;
use App\Models\SlaTicket;
use App\Services\ClientPortalService;
use App\Services\SlaAutomationService;
use Illuminate\Http\Request;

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
}
