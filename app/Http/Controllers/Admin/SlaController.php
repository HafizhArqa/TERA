<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSlaTicketRequest;
use App\Http\Requests\Admin\UpdateContractSlaRequest;
use App\Http\Requests\Admin\UpdateSlaPolicyRequest;
use App\Http\Requests\Admin\UpdateSlaTicketRequest;
use App\Models\ActivityLog;
use App\Models\KontrakSewa;
use App\Models\SlaPolicy;
use App\Models\SlaTicket;
use App\Services\SlaAutomationService;
use Illuminate\Http\Request;

class SlaController extends Controller
{
    public function __construct(
        private readonly SlaAutomationService $slaService
    ) {}

    public function index(Request $request)
    {
        return redirect()->route('admin.transaksi.index', array_merge(['tab' => 'sla'], $request->query()));
    }

    public function store(StoreSlaTicketRequest $request)
    {
        $validated = $request->validated();

        try {
            $ticket = $this->slaService->createTicket($validated, auth()->user(), 'Admin');
            return redirect()->route('admin.transaksi.index', ['tab' => 'sla'])
                ->with('success', "Tiket SLA {$ticket->nomor_tiket} berhasil dibuat! Target selesai otomatis: {$ticket->batas_selesai_at->format('d M Y H:i')}.");
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function update(UpdateSlaTicketRequest $request, $id)
    {
        $ticket = SlaTicket::with('kontrak')->findOrFail($id);
        $validated = $request->validated();

        try {
            $this->slaService->updateByAdmin($ticket, $validated, auth()->user());
            return redirect()->route('admin.transaksi.index', ['tab' => 'sla'])
                ->with('success', "Tiket SLA {$ticket->nomor_tiket} berhasil diperbarui ke status {$validated['status']} dan tersinkronisasi ke Portal Klien.");
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', 'Gagal memperbarui tiket SLA: ' . $e->getMessage());
        }
    }

    public function updatePolicy(UpdateSlaPolicyRequest $request, $id)
    {
        $policy = SlaPolicy::findOrFail($id);
        $validated = $request->validated();

        try {
            $policy->update([
                'label_layanan'        => trim($validated['label_layanan']),
                'target_respon_menit'  => (int) $validated['target_respon_menit'],
                'target_selesai_jam'   => (int) $validated['target_selesai_jam'],
                'target_uptime_persen' => (float) $validated['target_uptime_persen'],
                'auto_tukar_unit'      => $request->boolean('auto_tukar_unit'),
                'deskripsi'            => trim((string) ($validated['deskripsi'] ?? '')),
            ]);

            return redirect()->route('admin.transaksi.index', ['tab' => 'sla'])
                ->with('success', "Kebijakan SLA prioritas {$policy->prioritas} berhasil diperbarui (Respon {$policy->target_respon_menit} mnt / Selesai {$policy->target_selesai_jam} jam) dan otomatis berlaku untuk Admin & Klien.");
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', 'Gagal memperbarui kebijakan SLA: ' . $e->getMessage());
        }
    }

    public function syncNow()
    {
        $res = $this->slaService->syncAllOpenTickets();
        return redirect()->route('admin.transaksi.index', ['tab' => 'sla'])
            ->with('success', "Sinkronisasi SLA selesai: {$res['checked']} tiket aktif dievaluasi ({$res['warned']} peringatan baru, {$res['breached']} eskalasi breach).");
    }

    /**
     * Atur persentase SLA aktual per kontrak (atau reset ke perhitungan otomatis dari tiket),
     * lalu langsung hitung ulang biaya potongan penalti SLA, tarif sewa, dan tagihan belum lunas.
     */
    public function updateContractSla(UpdateContractSlaRequest $request, $id)
    {
        $kontrak = KontrakSewa::with('pelanggan')->findOrFail($id);
        if ($kontrak->status_kontrak !== 'Aktif' || $kontrak->tipe_transaksi === 'Jual Lepas') {
            return redirect()->back()->with('error', 'Penyesuaian biaya & persentase SLA hanya berlaku untuk kontrak sewa berstatus Aktif.');
        }

        if ($request->boolean('reset_auto')) {
            $updated = $this->slaService->syncContractSlaPricing((int) $kontrak->id_kontrak, null, true);
            $fin = $this->slaService->getContractSlaFinancials($updated ?: $kontrak->fresh());
            ActivityLog::catat(
                $kontrak->id_request,
                $kontrak->id_kontrak,
                'Reset SLA Kontrak ke Perhitungan Tiket',
                "Admin mereset persentase SLA kontrak {$kontrak->nomor_kontrak} ke perhitungan tiket ({$fin['sla_persen']}%, potongan Rp " . number_format($fin['potongan_bulanan'], 0, ',', '.') . "/bln)."
            );

            return redirect()->route('admin.transaksi.index', ['tab' => 'sla'])
                ->with('success', "SLA kontrak {$kontrak->nomor_kontrak} dikembalikan ke perhitungan tiket ({$fin['sla_persen']}% · Sewa Efektif Rp " . number_format($fin['sewa_bulanan_efektif'], 0, ',', '.') . "/bln).");
        }

        $validated = $request->validated();

        \App\Services\SchemaCompatibilityService::ensureKontrakRevisionColumns();
        if (isset($validated['sla_target_persen']) && \Illuminate\Support\Facades\Schema::hasColumn('kontrak_sewa', 'sla_target_persen')) {
            $kontrak->sla_target_persen = max(80.0, min(100.0, round((float) $validated['sla_target_persen'], 2)));
            $kontrak->save();
        }

        $updated = $this->slaService->syncContractSlaPricing((int) $kontrak->id_kontrak, (float) $validated['sla_persen'], false);
        $fin = $this->slaService->getContractSlaFinancials($updated ?: $kontrak->fresh());

        $catatan = trim((string) ($validated['catatan'] ?? ''));
        ActivityLog::catat(
            $kontrak->id_request,
            $kontrak->id_kontrak,
            'Penyesuaian Persentase & Biaya SLA Kontrak',
            "Admin menetapkan SLA kontrak {$kontrak->nomor_kontrak} menjadi {$fin['sla_persen']}% (Penalti -{$fin['penalti_persen']}% · Potongan -Rp " . number_format($fin['potongan_bulanan'], 0, ',', '.') . "/bln · Sewa Efektif Rp " . number_format($fin['sewa_bulanan_efektif'], 0, ',', '.') . "/bln)." . ($catatan ? " Catatan: {$catatan}" : '')
        );

        return redirect()->route('admin.transaksi.index', ['tab' => 'sla'])
            ->with('success', "SLA kontrak {$kontrak->nomor_kontrak} diperbarui ke {$fin['sla_persen']}% (Potongan -Rp " . number_format($fin['potongan_bulanan'], 0, ',', '.') . "/bln · Sewa Efektif Rp " . number_format($fin['sewa_bulanan_efektif'], 0, ',', '.') . "/bln).");
    }

    public function destroy($id)
    {
        $ticket = SlaTicket::findOrFail($id);
        $nomor = $ticket->nomor_tiket;
        $idKontrak = $ticket->id_kontrak;
        $ticket->delete();

        if ($idKontrak) {
            $this->slaService->syncContractSlaPricing((int) $idKontrak);
        }

        return redirect()->route('admin.transaksi.index', ['tab' => 'sla'])
            ->with('success', "Tiket SLA {$nomor} berhasil dihapus dan perhitungan SLA kontrak telah diperbarui.");
    }
}

