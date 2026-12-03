<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\KontrakSewa;
use App\Models\PembayaranInvoice;
use App\Models\SlaLog;
use App\Models\SlaPolicy;
use App\Models\SlaTicket;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SlaAutomationService
{
    public const KATEGORI_LIST = [
        'Repeater / Base Station Down'       => 'Kritis',
        'Perangkat Rusak / Mati Total'       => 'Tinggi',
        'Permintaan Tukar Unit 1x24 Jam'     => 'Tinggi',
        'Gangguan Sinyal / Frekuensi'        => 'Normal',
        'Kerusakan Baterai / Antena / Kabel' => 'Normal',
        'Maintenance Berkala / Kalibrasi'    => 'Rendah',
    ];

    public const DEFAULT_SLA_TARGET_PERSEN = 97.0;

    /**
     * Pilihan penilaian kinerja layanan PT oleh Klien berbasis standar kontrak (bukan kustomisasi bebas).
     * Batas toleransi default PT Utama Telekomindo: 3% (Target kontrak >= 97.0%).
     * Contoh: 97.6% -> dalam toleransi (0% denda), 96.0% -> kena denda (-4%), 95.0% -> kena denda (-5%).
     */
    public const CLIENT_SLA_EVALUATION_TIERS = [
        '100.0' => [
            'skor'  => 100.0,
            'label' => 'Sangat Baik (100% — Tanpa Gangguan)',
            'desc'  => 'Perangkat beroperasi penuh 100% sesuai kontrak (Denda Rp 0).',
        ],
        '98.5' => [
            'skor'  => 98.5,
            'label' => 'Baik (98.5% — Gangguan Minor, Respon Cepat)',
            'desc'  => 'Penurunan 1.5% masih di bawah batas toleransi 3% kontrak (Denda Rp 0).',
        ],
        '97.6' => [
            'skor'  => 97.6,
            'label' => 'Cukup / Dalam Toleransi (97.6% — Terkendali)',
            'desc'  => 'Penurunan 2.4% masih memenuhi batas toleransi < 3% kontrak (Denda Rp 0).',
        ],
        '96.0' => [
            'skor'  => 96.0,
            'label' => 'Kurang (96.0% — Melewati Batas Toleransi 3%)',
            'desc'  => 'Di bawah standar kontrak 97% -> Kena sanksi denda SLA (-4%).',
        ],
        '95.0' => [
            'skor'  => 95.0,
            'label' => 'Buruk (95.0% — Gangguan Berat)',
            'desc'  => 'Di bawah standar kontrak 97% -> Kena sanksi denda SLA (-5%).',
        ],
        '90.0' => [
            'skor'  => 90.0,
            'label' => 'Kritis / Sangat Buruk (90.0% — Downtime Berkepanjangan)',
            'desc'  => 'Jauh di bawah standar kontrak 97% -> Kena sanksi denda SLA (-10%).',
        ],
    ];

    public const PRIORITY_PENALTY_WEIGHTS = [
        'Kritis' => 10.0,
        'Tinggi' => 5.0,
        'Normal' => 3.0,
        'Rendah' => 2.0,
    ];

    /**
     * Daftar kategori gangguan SLA beserta prioritas bawaannya.
     *
     * @return array<string, string>
     */
    public function getKategoriList(): array
    {
        return self::KATEGORI_LIST;
    }

    /**
     * Pastikan 4 kebijakan SLA dinamis selalu tersedia di database.
     */
    public static function ensureDefaultPolicies(): Collection
    {
        if (!Schema::hasTable('sla_policies')) {
            return collect();
        }

        if (SlaPolicy::count() === 0) {
            $defaults = [
                ['prioritas' => 'Kritis', 'label_layanan' => 'Gangguan Repeater / Base Station Down', 'target_respon_menit' => 30, 'target_selesai_jam' => 6, 'target_uptime_persen' => 99.80, 'auto_tukar_unit' => true, 'deskripsi' => 'Prioritas tertinggi untuk gangguan infrastruktur utama site.'],
                ['prioritas' => 'Tinggi', 'label_layanan' => 'Garansi Tukar Unit 1x24 Jam (Perangkat Rusak)', 'target_respon_menit' => 60, 'target_selesai_jam' => 24, 'target_uptime_persen' => 99.50, 'auto_tukar_unit' => true, 'deskripsi' => 'Perangkat rusak berat dengan jaminan tukar unit maksimal 1x24 jam.'],
                ['prioritas' => 'Normal', 'label_layanan' => 'Gangguan Sinyal, Frekuensi & Kalibrasi RF', 'target_respon_menit' => 120, 'target_selesai_jam' => 24, 'target_uptime_persen' => 99.50, 'auto_tukar_unit' => false, 'deskripsi' => 'Interferensi frekuensi, audio, atau penggantian aksesoris.'],
                ['prioritas' => 'Rendah', 'label_layanan' => 'Maintenance Berkala & Konsultasi Site', 'target_respon_menit' => 240, 'target_selesai_jam' => 48, 'target_uptime_persen' => 99.00, 'auto_tukar_unit' => false, 'deskripsi' => 'Preventive maintenance dan konsultasi teknis terjadwal.'],
            ];

            foreach ($defaults as $d) {
                SlaPolicy::firstOrCreate(['prioritas' => $d['prioritas']], $d);
            }
        }

        return SlaPolicy::orderByRaw("CASE prioritas WHEN 'Kritis' THEN 1 WHEN 'Tinggi' THEN 2 WHEN 'Normal' THEN 3 WHEN 'Rendah' THEN 4 ELSE 5 END")->get();
    }

    /**
     * Tentukan prioritas otomatis berdasarkan kategori gangguan.
     */
    public static function resolvePriorityByCategory(string $kategori): string
    {
        return self::KATEGORI_LIST[$kategori] ?? 'Normal';
    }

    /**
     * Hasilkan nomor tiket SLA unik (format: SLA/YYYYMM/0001).
     */
    public static function generateNomorTiket(): string
    {
        $prefix = 'SLA/' . now()->format('Ym') . '/';
        $latest = SlaTicket::where('nomor_tiket', 'like', $prefix . '%')
            ->orderBy('id_sla', 'desc')
            ->first();

        $next = 1;
        if ($latest) {
            $parts = explode('/', $latest->nomor_tiket);
            $next = ((int) end($parts)) + 1;
        }

        $code = $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
        while (SlaTicket::where('nomor_tiket', $code)->exists()) {
            $next++;
            $code = $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
        }

        return $code;
    }

    /**
     * Buat tiket SLA baru (dari Klien maupun Admin) dengan anti-redundansi & perhitungan tenggat otomatis.
     */
    public static function createTicket(array $data, $actorUser, string $actorRole = 'Klien'): SlaTicket
    {
        self::ensureDefaultPolicies();

        $cleanJudul = preg_replace('/\s+/', ' ', trim((string) ($data['judul'] ?? '')));
        $kategori   = trim((string) ($data['kategori_gangguan'] ?? 'Gangguan Sinyal / Frekuensi'));
        $prioritas  = !empty($data['prioritas']) ? $data['prioritas'] : self::resolvePriorityByCategory($kategori);

        // Validasi kontrak aktif: layanan SLA hanya berlaku untuk kontrak sewa yang sudah disetujui & Aktif oleh Admin
        if (!empty($data['id_kontrak'])) {
            $kontrakCheck = KontrakSewa::find((int) $data['id_kontrak']);
            if (!$kontrakCheck || $kontrakCheck->status_kontrak !== 'Aktif') {
                throw new \RuntimeException('Layanan SLA hanya tersedia untuk kontrak sewa yang sudah disetujui dan berstatus Aktif oleh Admin.');
            }
        } elseif ($actorRole === 'Klien') {
            throw new \RuntimeException('Pilih kontrak sewa yang berstatus Aktif terlebih dahulu untuk mengajukan tiket SLA.');
        }

        // Anti-redundansi: cegah tiket SLA aktif ganda untuk kontrak + unit + kategori yang sama
        $dupQuery = SlaTicket::where('id_pelanggan', (int) $data['id_pelanggan'])
            ->whereNotIn('status', ['Selesai', 'Ditutup'])
            ->where(function ($q) use ($data, $kategori, $cleanJudul) {
                $q->where(function ($sub) use ($data, $kategori) {
                    if (!empty($data['id_kontrak'])) {
                        $sub->where('id_kontrak', (int) $data['id_kontrak']);
                    }
                    if (!empty($data['id_unit'])) {
                        $sub->where('id_unit', (int) $data['id_unit']);
                    }
                    $sub->where('kategori_gangguan', $kategori);
                })->orWhereRaw('LOWER(TRIM(judul)) = ?', [strtolower($cleanJudul)]);
            });

        $existingDup = $dupQuery->first();
        if ($existingDup) {
            throw new \RuntimeException("Tiket SLA aktif yang sama sudah terdaftar ({$existingDup->nomor_tiket} - {$existingDup->status}). Pengajuan duplikat dicegah oleh sistem.");
        }

        $policy = SlaPolicy::where('prioritas', $prioritas)->first()
            ?: SlaPolicy::orderBy('id_policy', 'asc')->first();

        $responMenit = $policy ? max(5, (int) $policy->target_respon_menit) : 60;
        $selesaiJam  = $policy ? max(1, (int) $policy->target_selesai_jam) : 24;
        $butuhTukar  = isset($data['butuh_tukar_unit'])
            ? (bool) $data['butuh_tukar_unit']
            : ($policy ? (bool) $policy->auto_tukar_unit : false);

        return DB::transaction(function () use ($data, $actorUser, $actorRole, $cleanJudul, $kategori, $prioritas, $policy, $responMenit, $selesaiJam, $butuhTukar) {
            $now = now();
            $kontrak = !empty($data['id_kontrak']) ? KontrakSewa::find((int) $data['id_kontrak']) : null;
            $lokasiSite = trim((string) ($data['lokasi_site'] ?? '')) ?: ($kontrak?->lokasi_site ?: 'Site Operasional');

            $ticket = SlaTicket::create([
                'nomor_tiket'           => self::generateNomorTiket(),
                'id_kontrak'            => $kontrak?->id_kontrak,
                'id_pelanggan'          => (int) $data['id_pelanggan'],
                'id_unit'               => !empty($data['id_unit']) ? (int) $data['id_unit'] : null,
                'id_policy'             => $policy?->id_policy,
                'id_user_pelapor'       => $actorUser?->id_user,
                'id_admin_penangan'     => $actorRole === 'Admin' ? $actorUser?->id_user : null,
                'kategori_gangguan'     => $kategori,
                'prioritas'             => $prioritas,
                'judul'                 => $cleanJudul,
                'deskripsi'             => trim((string) $data['deskripsi']),
                'lokasi_site'           => $lokasiSite,
                'jumlah_unit_terdampak' => max(1, (int) ($data['jumlah_unit_terdampak'] ?? 1)),
                'butuh_tukar_unit'      => $butuhTukar,
                'status'                => $actorRole === 'Admin' ? 'Direspon' : 'Terbuka',
                'batas_respon_at'       => $now->copy()->addMinutes($responMenit),
                'batas_selesai_at'      => $now->copy()->addHours($selesaiJam),
                'direspon_at'           => $actorRole === 'Admin' ? $now : null,
                'sla_respon_status'     => $actorRole === 'Admin' ? 'Tepat Waktu' : 'Berjalan',
                'sla_selesai_status'    => 'Berjalan',
                'eskalasi_level'        => 0,
            ]);

            $actorName = $actorUser?->displayName ?: ($actorUser?->nama ?: $actorRole);

            SlaLog::create([
                'id_sla'     => $ticket->id_sla,
                'id_user'    => $actorUser?->id_user,
                'aktor_role' => $actorRole,
                'aktor_nama' => $actorName,
                'aksi'       => 'Tiket SLA Dibuat',
                'keterangan' => "Laporan \"{$ticket->judul}\" ({$ticket->kategori_gangguan}, Prioritas {$ticket->prioritas}) tercatat. Tenggat respon otomatis: {$ticket->batas_respon_at->format('d M Y H:i')}, target selesai: {$ticket->batas_selesai_at->format('d M Y H:i')}.",
                'created_at' => $now,
            ]);

            if ($kontrak) {
                ActivityLog::catat(
                    $kontrak->id_request,
                    $kontrak->id_kontrak,
                    'Tiket SLA ' . $ticket->nomor_tiket,
                    "{$actorRole} ({$actorName}) membuka tiket SLA {$ticket->nomor_tiket}: {$ticket->judul} (Prioritas: {$ticket->prioritas}, Target selesai {$selesaiJam} jam)."
                );
            }

            return $ticket;
        });
    }

    /**
     * Evaluasi & sinkronisasi otomatis satu tiket SLA (deteksi mendekati batas, breach, eskalasi otomatis).
     */
    public static function syncTicket(SlaTicket $ticket): array
    {
        $warned = false;
        $breached = false;

        if (!$ticket->is_open) {
            return ['warned' => false, 'breached' => false];
        }

        $now = now();
        $dirty = false;

        // 1. Evaluasi SLA Respon
        if (!$ticket->direspon_at && $ticket->batas_respon_at && $now->gt($ticket->batas_respon_at)) {
            if ($ticket->sla_respon_status !== 'Terlewat') {
                $ticket->sla_respon_status = 'Terlewat';
                $dirty = true;
                $breached = true;
                if ($ticket->eskalasi_level < 1) {
                    $ticket->eskalasi_level = 1;
                    SlaLog::create([
                        'id_sla'     => $ticket->id_sla,
                        'aktor_role' => 'Sistem',
                        'aktor_nama' => 'Otomatisasi SLA TERA',
                        'aksi'       => 'Eskalasi Otomatis (Respon Terlewat)',
                        'keterangan' => "Batas waktu respon ({$ticket->batas_respon_at->format('d M Y H:i')}) telah terlewati. Notifikasi eskalasi otomatis dikirim ke Admin.",
                        'created_at' => $now,
                    ]);
                }
            }
        }

        // 2. Evaluasi SLA Penyelesaian
        if ($ticket->batas_selesai_at) {
            $totalSpanMinutes = max(1, (int) $ticket->created_at->diffInMinutes($ticket->batas_selesai_at));
            $warningThresholdMinutes = max(30, (int) round($totalSpanMinutes * 0.25));

            if ($now->gt($ticket->batas_selesai_at)) {
                if ($ticket->sla_selesai_status !== 'Terlewat') {
                    $ticket->sla_selesai_status = 'Terlewat';
                    $dirty = true;
                    $breached = true;
                }
                if ($ticket->eskalasi_level < 2) {
                    $ticket->eskalasi_level = 2;
                    $dirty = true;
                    SlaLog::create([
                        'id_sla'     => $ticket->id_sla,
                        'aktor_role' => 'Sistem',
                        'aktor_nama' => 'Otomatisasi SLA TERA',
                        'aksi'       => 'Eskalasi Kritis (SLA Breach)',
                        'keterangan' => "Batas penyelesaian SLA ({$ticket->batas_selesai_at->format('d M Y H:i')}) telah terlewati! Tiket dinaikkan ke Eskalasi Level 2.",
                        'created_at' => $now,
                    ]);
                }
            } elseif ($now->diffInMinutes($ticket->batas_selesai_at) <= $warningThresholdMinutes) {
                if ($ticket->sla_selesai_status === 'Berjalan') {
                    $ticket->sla_selesai_status = 'Mendekati Batas';
                    $dirty = true;
                    $warned = true;
                }
                if ($ticket->eskalasi_level < 1) {
                    $ticket->eskalasi_level = 1;
                    $dirty = true;
                    SlaLog::create([
                        'id_sla'     => $ticket->id_sla,
                        'aktor_role' => 'Sistem',
                        'aktor_nama' => 'Otomatisasi SLA TERA',
                        'aksi'       => 'Peringatan Otomatis SLA (< 25% Sisa Waktu)',
                        'keterangan' => "Sisa waktu penyelesaian SLA mendekati batas ({$ticket->batas_selesai_at->format('d M Y H:i')}). Mohon segera tindak lanjuti.",
                        'created_at' => $now,
                    ]);
                }
            }
        }

        if ($dirty) {
            $ticket->save();
            if ($ticket->id_kontrak) {
                self::syncContractSlaPricing((int) $ticket->id_kontrak);
            }
        }

        return ['warned' => $warned, 'breached' => $breached];
    }

    /**
     * Sinkronkan semua tiket SLA yang masih aktif secara otomatis.
     */
    public static function syncAllOpenTickets(): array
    {
        if (!Schema::hasTable('sla_tickets')) {
            return ['checked' => 0, 'warned' => 0, 'breached' => 0];
        }

        $openTickets = SlaTicket::whereNotIn('status', ['Selesai', 'Ditutup'])->get();
        $warned = 0;
        $breached = 0;

        foreach ($openTickets as $t) {
            $res = self::syncTicket($t);
            if ($res['warned']) {
                $warned++;
            }
            if ($res['breached']) {
                $breached++;
            }
        }

        // Pastikan harga sewa kontrak aktif dengan tiket SLA selalu tersinkronisasi dengan persentase SLA aktual
        $kontrakIds = SlaTicket::whereNotNull('id_kontrak')->distinct()->pluck('id_kontrak');
        foreach ($kontrakIds as $kid) {
            self::syncContractSlaPricing((int) $kid);
        }

        return [
            'checked'  => $openTickets->count(),
            'warned'   => $warned,
            'breached' => $breached,
        ];
    }

    /**
     * Hitung rincian finansial biaya & penalti SLA untuk 1 kontrak sewa berdasarkan standar kontrak (toleransi 3% -> target default 97%).
     * Jika SLA >= target kontrak (mis. 97.6% >= 97%), penalti = 0%.
     * Jika SLA < target kontrak (mis. 96% atau 95%), penalti = (100% - SLA%) x tarif sewa dasar.
     */
    public static function getContractSlaFinancials(KontrakSewa $kontrak): array
    {
        $durasiBulan = max(1, (int) ($kontrak->durasi_bulan ?: (($kontrak->durasi_tahun ?: 1) * 12)));
        $baseNilai = ($kontrak->nilai_kontrak_dasar !== null && (float) $kontrak->nilai_kontrak_dasar > 0)
            ? (float) $kontrak->nilai_kontrak_dasar
            : (float) $kontrak->nilai_kontrak;
        $baseBulanan = ($kontrak->angsuran_bulanan_dasar !== null && (float) $kontrak->angsuran_bulanan_dasar > 0)
            ? (float) $kontrak->angsuran_bulanan_dasar
            : ((float) $kontrak->angsuran_bulanan > 0 ? (float) $kontrak->angsuran_bulanan : round($baseNilai / $durasiBulan, 2));

        $slaTarget = ($kontrak->sla_target_persen !== null && (float) $kontrak->sla_target_persen > 0)
            ? max(50.0, min(100.0, round((float) $kontrak->sla_target_persen, 2)))
            : self::DEFAULT_SLA_TARGET_PERSEN;
        $toleransiPersen = round(max(0.0, 100.0 - $slaTarget), 2);

        $slaPersen = $kontrak->sla_persen_manual !== null
            ? (float) $kontrak->sla_persen_manual
            : (float) ($kontrak->sla_persen_aktual ?? 100.0);
        $slaPersen = max(0.0, min(100.0, round($slaPersen, 2)));

        $kenaDenda     = $slaPersen < $slaTarget;
        $penaltiPersen = $kenaDenda ? round(max(0.0, 100.0 - $slaPersen), 2) : 0.0;
        $factor        = $kenaDenda ? ($slaPersen / 100.0) : 1.0;

        $efektifBulanan  = round($baseBulanan * $factor, 2);
        $potonganBulanan = round(max(0.0, $baseBulanan - $efektifBulanan), 2);
        $efektifNilai    = round($baseNilai * $factor, 2);
        $potonganTotal   = round(max(0.0, $baseNilai - $efektifNilai), 2);

        return [
            'durasi_bulan'          => $durasiBulan,
            'sla_persen'            => $slaPersen,
            'sla_target_persen'     => $slaTarget,
            'toleransi_persen'      => $toleransiPersen,
            'kena_denda'            => $kenaDenda,
            'penalti_persen'        => $penaltiPersen,
            'sewa_bulanan_dasar'    => $baseBulanan,
            'potongan_bulanan'      => $potonganBulanan,
            'sewa_bulanan_efektif'  => $efektifBulanan,
            'nilai_kontrak_dasar'   => $baseNilai,
            'potongan_total'        => $potonganTotal,
            'nilai_kontrak_efektif' => $efektifNilai,
            'is_manual'             => $kontrak->sla_persen_manual !== null,
        ];
    }

    /**
     * Hitung dampak biaya / penalti SLA dalam rupiah untuk satu tiket SLA terhadap kontrak terkait.
     */
    public static function getTicketSlaCostImpact(SlaTicket $ticket): array
    {
        $weight = (float) (self::PRIORITY_PENALTY_WEIGHTS[$ticket->prioritas] ?? 3.0);
        $kontrak = $ticket->kontrak;
        if (!$kontrak) {
            return [
                'bobot_persen'     => $weight,
                'potongan_bulanan' => 0.0,
                'potongan_total'   => 0.0,
                'applied'          => $ticket->is_breached,
            ];
        }

        $fin = self::getContractSlaFinancials($kontrak);
        $potonganBulanan = round($fin['sewa_bulanan_dasar'] * ($weight / 100.0), 2);
        $potonganTotal   = round($fin['nilai_kontrak_dasar'] * ($weight / 100.0), 2);

        return [
            'bobot_persen'     => $weight,
            'potongan_bulanan' => $potonganBulanan,
            'potongan_total'   => $potonganTotal,
            'applied'          => $ticket->is_breached,
        ];
    }

    /**
     * Sesuaikan harga sewa kontrak & invoice belum lunas berdasarkan persentase SLA aktual (otomatis atau override Admin per kontrak).
     * Ketika SLA berkurang (< 100%), nilai sewa bulanan, nilai kontrak, dan tagihan belum lunas otomatis terpotong proporsional.
     */
    public static function syncContractSlaPricing(int $idKontrak, ?float $manualPersen = null, bool $clearManual = false): ?KontrakSewa
    {
        if (!Schema::hasTable('kontrak_sewa') || !Schema::hasColumn('kontrak_sewa', 'sla_persen_aktual')) {
            return null;
        }

        $kontrak = KontrakSewa::find($idKontrak);
        if (!$kontrak || $kontrak->tipe_transaksi === 'Jual Lepas' || $kontrak->status_kontrak !== 'Aktif') {
            return $kontrak;
        }

        $hasManualCol = Schema::hasColumn('kontrak_sewa', 'sla_persen_manual');
        if ($hasManualCol) {
            if ($clearManual) {
                $kontrak->sla_persen_manual = null;
            } elseif ($manualPersen !== null) {
                $kontrak->sla_persen_manual = max(0.0, min(100.0, round($manualPersen, 2)));
            }
        }

        $tickets = SlaTicket::where('id_kontrak', $idKontrak)->get();
        $metrics = self::computeMetrics($tickets);
        $slaPersen = ($hasManualCol && $kontrak->sla_persen_manual !== null)
            ? (float) $kontrak->sla_persen_manual
            : (float) $metrics['compliance_persen'];

        $durasiBulan = max(1, (int) ($kontrak->durasi_bulan ?: (($kontrak->durasi_tahun ?: 1) * 12)));
        // Simpan harga dasar awal satu kali agar perubahan SLA naik/turun selalu presisi tanpa double-deduction
        $baseNilai   = ($kontrak->nilai_kontrak_dasar !== null && (float) $kontrak->nilai_kontrak_dasar > 0)
            ? (float) $kontrak->nilai_kontrak_dasar
            : (float) $kontrak->nilai_kontrak;
        $baseBulanan = ($kontrak->angsuran_bulanan_dasar !== null && (float) $kontrak->angsuran_bulanan_dasar > 0)
            ? (float) $kontrak->angsuran_bulanan_dasar
            : ((float) $kontrak->angsuran_bulanan > 0 ? (float) $kontrak->angsuran_bulanan : round($baseNilai / $durasiBulan, 2));

        $slaTarget = (Schema::hasColumn('kontrak_sewa', 'sla_target_persen') && $kontrak->sla_target_persen !== null && (float) $kontrak->sla_target_persen > 0)
            ? max(50.0, min(100.0, round((float) $kontrak->sla_target_persen, 2)))
            : self::DEFAULT_SLA_TARGET_PERSEN;
        $kenaDenda     = $slaPersen < $slaTarget;
        $factor        = $kenaDenda ? max(0.0, min(1.0, $slaPersen / 100.0)) : 1.0;
        $newBulanan    = round($baseBulanan * $factor, 2);
        $newNilai      = round($baseNilai * $factor, 2);
        $potonganTotal = round(max(0.0, $baseNilai - $newNilai), 2);

        $kontrak->nilai_kontrak_dasar    = $baseNilai;
        $kontrak->angsuran_bulanan_dasar = $baseBulanan;
        $kontrak->sla_persen_aktual      = round($slaPersen, 2);
        $kontrak->potongan_sla_nominal   = $potonganTotal;
        $kontrak->angsuran_bulanan       = $newBulanan;
        $kontrak->nilai_kontrak          = $newNilai;
        $kontrak->save();

        // Sesuaikan nominal invoice bulanan yang belum dibayar / belum terverifikasi
        if (Schema::hasTable('pembayaran_invoice') && Schema::hasColumn('pembayaran_invoice', 'nominal_dasar')) {
            $unpaidInvoices = PembayaranInvoice::where('id_kontrak', $idKontrak)
                ->where('status_bayar', '!=', 'Lunas')
                ->where(function ($q) {
                    $q->whereNull('tipe')->orWhereNotIn('tipe', ['Pelunasan', 'OTC', 'Ganti Rugi']);
                })
                ->get();

            $hasTaxCols = Schema::hasColumn('pembayaran_invoice', 'jenis_pajak');
            foreach ($unpaidInvoices as $inv) {
                $hasVerified = $inv->detailPembayaran()->where('status_verifikasi', 'Terverifikasi')->exists();
                if ($hasVerified) {
                    continue;
                }
                $baseInv = ($inv->nominal_dasar !== null && (float) $inv->nominal_dasar > 0)
                    ? (float) $inv->nominal_dasar
                    : (float) $inv->total_tagihan;

                $adjustedDpp = round($baseInv * $factor, 2);
                $inv->nominal_dasar = $baseInv;
                if ($hasTaxCols && !empty($inv->jenis_pajak) && $inv->jenis_pajak !== 'none') {
                    $tax = PembayaranInvoice::calculateTaxPayload($adjustedDpp, (string) $inv->jenis_pajak);
                    $inv->ppn_nominal   = $tax['ppn_nominal'];
                    $inv->pph23_nominal = $tax['pph23_nominal'];
                    $inv->total_tagihan = $tax['total_tagihan'];
                } else {
                    $inv->total_tagihan = $adjustedDpp;
                }
                $inv->save();
            }
        }

        return $kontrak;
    }

    /**
     * Tindak lanjut & pembaruan status tiket SLA oleh Admin (otomatis catat waktu respon/selesai & kepatuhan SLA).
     */
    public static function updateByAdmin(SlaTicket $ticket, array $data, $adminUser): SlaTicket
    {
        return DB::transaction(function () use ($ticket, $data, $adminUser) {
            $now = now();
            $oldStatus = $ticket->status;
            $newStatus = $data['status'] ?? $oldStatus;

            // Jika prioritas diubah saat tiket masih terbuka, hitung ulang tenggat SLA dinamis
            if (!empty($data['prioritas']) && $data['prioritas'] !== $ticket->prioritas && $ticket->is_open) {
                $newPolicy = SlaPolicy::where('prioritas', $data['prioritas'])->first();
                $ticket->prioritas = $data['prioritas'];
                if ($newPolicy) {
                    $ticket->id_policy = $newPolicy->id_policy;
                    $baseTime = $ticket->created_at ?: $now;
                    $ticket->batas_respon_at  = $baseTime->copy()->addMinutes((int) $newPolicy->target_respon_menit);
                    $ticket->batas_selesai_at = $baseTime->copy()->addHours((int) $newPolicy->target_selesai_jam);
                }
            }

            $ticket->status               = $newStatus;
            $ticket->id_admin_penangan    = $adminUser?->id_user ?: $ticket->id_admin_penangan;
            $ticket->tindakan_teknisi     = array_key_exists('tindakan_teknisi', $data) ? $data['tindakan_teknisi'] : $ticket->tindakan_teknisi;
            $ticket->unit_pengganti_info  = array_key_exists('unit_pengganti_info', $data) ? $data['unit_pengganti_info'] : $ticket->unit_pengganti_info;
            $ticket->catatan_penyelesaian = array_key_exists('catatan_penyelesaian', $data) ? $data['catatan_penyelesaian'] : $ticket->catatan_penyelesaian;

            // Otomatis catat waktu respon pertama
            if (!$ticket->direspon_at && $newStatus !== 'Terbuka') {
                $ticket->direspon_at = $now;
                $ticket->sla_respon_status = ($ticket->batas_respon_at && $now->gt($ticket->batas_respon_at))
                    ? 'Terlewat'
                    : 'Tepat Waktu';
            }

            // Otomatis catat waktu penyelesaian & kunci status SLA
            if (in_array($newStatus, ['Selesai', 'Ditutup'], true)) {
                if (!$ticket->selesai_at) {
                    $ticket->selesai_at = $now;
                }
                if (!$ticket->direspon_at) {
                    $ticket->direspon_at = $now;
                    $ticket->sla_respon_status = ($ticket->batas_respon_at && $now->gt($ticket->batas_respon_at)) ? 'Terlewat' : 'Tepat Waktu';
                }
                $ticket->sla_selesai_status = ($ticket->batas_selesai_at && $ticket->selesai_at->gt($ticket->batas_selesai_at))
                    ? 'Terlewat'
                    : 'Tepat Waktu';
            }

            // Opsi evaluasi SLA manual oleh Admin (misal menandai breach untuk penerapan penalti sewa)
            $manualSlaEval = $data['sla_selesai_status'] ?? null;
            if (in_array($manualSlaEval, ['Tepat Waktu', 'Terlewat'], true)) {
                $ticket->sla_selesai_status = $manualSlaEval;
                if ($manualSlaEval === 'Terlewat') {
                    $ticket->eskalasi_level = max(2, (int) $ticket->eskalasi_level);
                } else {
                    $ticket->sla_respon_status = 'Tepat Waktu';
                    $ticket->eskalasi_level = 0;
                }
            }

            $ticket->save();

            // Terapkan penyesuaian harga sewa kontrak jika persentase SLA berubah
            if ($ticket->id_kontrak) {
                self::syncContractSlaPricing((int) $ticket->id_kontrak);
            }

            $adminName = $adminUser?->displayName ?: ($adminUser?->nama ?: 'Administrator');
            $details = ["Status: {$oldStatus} -> {$newStatus}"];
            if (!empty($data['tindakan_teknisi'])) {
                $details[] = 'Tindakan: ' . trim((string) $data['tindakan_teknisi']);
            }
            if (!empty($data['unit_pengganti_info'])) {
                $details[] = 'Unit Pengganti: ' . trim((string) $data['unit_pengganti_info']);
            }
            if (!empty($data['catatan_penyelesaian'])) {
                $details[] = 'Penyelesaian: ' . trim((string) $data['catatan_penyelesaian']);
            }

            SlaLog::create([
                'id_sla'     => $ticket->id_sla,
                'id_user'    => $adminUser?->id_user,
                'aktor_role' => 'Admin',
                'aktor_nama' => $adminName,
                'aksi'       => 'Pembaruan Penanganan Admin',
                'keterangan' => implode(' | ', $details),
                'created_at' => $now,
            ]);

            if ($ticket->kontrak) {
                ActivityLog::catat(
                    $ticket->kontrak->id_request,
                    $ticket->kontrak->id_kontrak,
                    'Update SLA ' . $ticket->nomor_tiket,
                    "Admin ({$adminName}) memperbarui tiket SLA {$ticket->nomor_tiket}: " . implode(' | ', $details)
                );
            }

            return $ticket;
        });
    }

    /**
     * Konfirmasi penyelesaian & ulasan layanan SLA oleh Klien.
     */
    public static function confirmByClient(SlaTicket $ticket, int $rating, ?string $ulasan, $clientUser): SlaTicket
    {
        return DB::transaction(function () use ($ticket, $rating, $ulasan, $clientUser) {
            $now = now();
            $ticket->status       = 'Ditutup';
            $ticket->rating_klien = max(1, min(5, $rating));
            $ticket->ulasan_klien = trim((string) $ulasan) ?: null;
            if (!$ticket->selesai_at) {
                $ticket->selesai_at = $now;
                $ticket->sla_selesai_status = ($ticket->batas_selesai_at && $now->gt($ticket->batas_selesai_at))
                    ? 'Terlewat'
                    : 'Tepat Waktu';
            }
            $ticket->save();

            if ($ticket->id_kontrak) {
                self::syncContractSlaPricing((int) $ticket->id_kontrak);
            }

            $clientName = $clientUser?->displayName ?: ($clientUser?->nama ?: 'Pelanggan');
            SlaLog::create([
                'id_sla'     => $ticket->id_sla,
                'id_user'    => $clientUser?->id_user,
                'aktor_role' => 'Klien',
                'aktor_nama' => $clientName,
                'aksi'       => 'Konfirmasi & Penutupan Klien',
                'keterangan' => "Klien mengonfirmasi penanganan selesai dengan rating {$ticket->rating_klien}/5" . ($ticket->ulasan_klien ? " — \"{$ticket->ulasan_klien}\"" : '.'),
                'created_at' => $now,
            ]);

            return $ticket;
        });
    }

    /**
     * Hitung KPI performa SLA secara dinamis dari koleksi tiket.
     */
    public static function computeMetrics(Collection $tickets): array
    {
        $total = $tickets->count();
        $open  = $tickets->filter(fn ($t) => $t->is_open)->count();
        $closed = $total - $open;
        $breachedTickets = $tickets->filter(fn ($t) => $t->is_breached);
        $breached = $breachedTickets->count();
        $atRisk   = $tickets->filter(fn ($t) => $t->is_open && $t->is_at_risk)->count();

        // Hitung persentase SLA berdasarkan bobot penalti per prioritas tiket yang lewat SLA (floor 50%)
        $totalPenalty = 0.0;
        foreach ($breachedTickets as $bt) {
            $totalPenalty += (float) (self::PRIORITY_PENALTY_WEIGHTS[$bt->prioritas] ?? 3.0);
        }
        $totalPenalty = min(50.0, round($totalPenalty, 1));
        $compliance   = max(50.0, round(100.0 - $totalPenalty, 1));

        $responDurations = $tickets->map(fn ($t) => $t->waktu_respon_menit)->filter(fn ($v) => $v !== null);
        $avgResponMenit = $responDurations->isNotEmpty() ? (int) round($responDurations->avg()) : 0;

        $selesaiDurations = $tickets->map(fn ($t) => $t->waktu_selesai_jam)->filter(fn ($v) => $v !== null);
        $avgSelesaiJam = $selesaiDurations->isNotEmpty() ? round($selesaiDurations->avg(), 1) : 0.0;

        // Estimasi uptime berdasarkan akumulasi penalti SLA & tiket kritis aktif
        $openKritisOnly = $tickets->where('prioritas', 'Kritis')->filter(fn ($t) => $t->is_open && !$t->is_breached)->count();
        $uptimePenalty  = ($totalPenalty * 0.1) + ($openKritisOnly * 0.15);
        $uptimePersen   = max(90.0, round(100.0 - $uptimePenalty, 2));

        return [
            'total'             => $total,
            'aktif'             => $open,
            'selesai'           => $closed,
            'terlewat'          => $breached,
            'mendekati_batas'   => $atRisk,
            'compliance_persen' => $compliance,
            'potongan_persen'   => round(max(0.0, 100.0 - $compliance), 1),
            'avg_respon_menit'  => $avgResponMenit,
            'avg_selesai_jam'   => $avgSelesaiJam,
            'uptime_persen'     => $uptimePersen,
        ];
    }
}

