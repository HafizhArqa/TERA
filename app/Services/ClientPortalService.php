<?php

namespace App\Services;

use App\Models\Pelanggan;
use App\Models\RentalRequest;
use App\Models\KontrakSewa;
use App\Models\PembayaranInvoice;
use App\Models\PembayaranDetail;
use App\Models\InvoiceNotificationLog;
use App\Models\ProyekPenawaran;
use App\Models\SlaTicket;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class ClientPortalService
{
    /** @var array<string, bool> */
    private static array $schemaCache = [];

    private static function cachedHasTable(string $table): bool
    {
        $key = 't:' . $table;
        return self::$schemaCache[$key] ??= Schema::hasTable($table);
    }

    private static function cachedHasColumn(string $table, string $column): bool
    {
        $key = 'c:' . $table . '.' . $column;
        return self::$schemaCache[$key] ??= Schema::hasColumn($table, $column);
    }

    /**
     * Dapatkan daftar perusahaan aktif yang HANYA dimiliki oleh user yang sedang login.
     * Mencegah kebocoran profil mitra antar-pelanggan.
     */
    public static function getDaftarPerusahaan(): Collection
    {
        $user = auth()->user();
        if (!$user) {
            return collect();
        }

        $attrKey = '_tera_daftar_pt_' . $user->id_user . '_' . strtolower((string) $user->role);
        $req = app()->bound('request') ? request() : null;
        if ($req && $req->attributes->has($attrKey)) {
            return $req->attributes->get($attrKey);
        }

        $result = strtolower((string) $user->role) === 'admin'
            ? Pelanggan::where('status_aktif', 'Aktif')->orderBy('id_pelanggan', 'asc')->get()
            : Pelanggan::where('id_user', $user->id_user)->where('status_aktif', 'Aktif')->orderBy('id_pelanggan', 'asc')->get();

        if ($req) {
            $req->attributes->set($attrKey, $result);
        }

        return $result;
    }

    /**
     * Cek apakah session switcher perusahaan valid & masih dimiliki oleh user yang sedang login.
     */
    protected static function getValidSessionPelangganId(): ?int
    {
        $user = auth()->user();
        if (!$user) {
            return null;
        }

        $sessionPelangganId = session('client_active_pelanggan_id');
        $sessionUserId      = session('client_active_user_id');

        if ($sessionPelangganId === null || $sessionPelangganId === 'all' || !is_numeric($sessionPelangganId)) {
            if ($sessionPelangganId !== null) {
                session()->forget(['client_active_pelanggan_id', 'client_active_user_id']);
            }
            return null;
        }

        if ((int) $sessionUserId !== (int) $user->id_user) {
            session()->forget(['client_active_pelanggan_id', 'client_active_user_id']);
            return null;
        }

        return (int) $sessionPelangganId;
    }

    /**
     * Resolusi entitas Pelanggan aktif bagi user yang sedang login.
     * STRICT ISOLATION: Hanya mengembalikan Pelanggan milik user ini sendiri (id_user cocok).
     * TIDAK PERNAH melakukan fallback ke Pelanggan milik akun/perusahaan lain.
     */
    public static function getActivePelanggan(): ?Pelanggan
    {
        $user = auth()->user();
        if (!$user) {
            return null;
        }

        // 1. Cek jika user memilih salah satu entitas perusahaan miliknya sendiri di session
        $sessionPelangganId = self::getValidSessionPelangganId();
        $attrKey = '_tera_active_pel_' . $user->id_user . '_' . ($sessionPelangganId ?? 'default');
        $req = app()->bound('request') ? request() : null;
        if ($req && $req->attributes->has($attrKey)) {
            return $req->attributes->get($attrKey);
        }

        $resolved = null;
        if ($sessionPelangganId) {
            $selected = Pelanggan::where('id_pelanggan', $sessionPelangganId)
                ->where('id_user', $user->id_user)
                ->where('status_aktif', 'Aktif')
                ->first();

            if ($selected) {
                $resolved = $selected;
            } else {
                // Jika record sudah dihapus admin / tidak lagi milik user ini / nonaktif, hapus dari session
                session()->forget(['client_active_pelanggan_id', 'client_active_user_id']);
            }
        }

        if (!$resolved) {
            // 2. Cari pelanggan yang tertaut langsung ke id_user ini
            $resolved = Pelanggan::where('id_user', $user->id_user)
                ->orderByRaw("CASE WHEN status_aktif = 'Aktif' THEN 0 ELSE 1 END")
                ->orderBy('id_pelanggan', 'asc')
                ->first();
        }

        if ($req) {
            $req->attributes->set($attrKey, $resolved);
        }

        return $resolved;
    }

    /**
     * Dapatkan ID pelanggan yang dimiliki oleh user saat ini untuk query data portal klien.
     * Mengembalikan array kosong [] jika user belum memiliki entitas Pelanggan (TIDAK bocor ke pelanggan lain).
     */
    public static function getRelevantPelangganIds(): array
    {
        $user = auth()->user();
        if (!$user) {
            return [];
        }

        $active = self::getActivePelanggan();
        if ($active) {
            return [(int) $active->id_pelanggan];
        }

        return Pelanggan::where('id_user', $user->id_user)
            ->pluck('id_pelanggan')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    /**
     * Memeriksa apakah user login saat ini adalah pemilik sah dari RentalRequest tertentu.
     */
    public static function ownsRentalRequest(RentalRequest $req): bool
    {
        $user = auth()->user();
        if (!$user) {
            return false;
        }
        if (strtolower((string) $user->role) === 'admin') {
            return true;
        }

        $ownedPelangganIds = Pelanggan::where('id_user', $user->id_user)
            ->pluck('id_pelanggan')
            ->map(fn ($v) => (int) $v)
            ->all();

        if ($req->id_pelanggan && in_array((int) $req->id_pelanggan, $ownedPelangganIds, true)) {
            return true;
        }

        if (is_null($req->id_pelanggan) && (int) $req->id_user === (int) $user->id_user) {
            return true;
        }

        return false;
    }

    /**
     * Query builder RentalRequest yang terhubung dengan pelanggan aktif / user login.
     * Terisolasi ketat per akun & PT/Mitra.
     */
    public static function getClientRequestsQuery()
    {
        $user = auth()->user();
        $query = RentalRequest::with([
            'items.unit',
            'pelanggan',
            'penawaran',
            'instalasi',
            'kontrak.pembayaranInvoice.detailPembayaran',
            'invoices.detailPembayaran',
            'dokumen',
        ]);

        if (!$user) {
            return $query->whereRaw('1 = 0');
        }

        $pelangganIds = self::getRelevantPelangganIds();

        return $query->where(function ($q) use ($user, $pelangganIds) {
            if (!empty($pelangganIds)) {
                $q->whereIn('id_pelanggan', $pelangganIds)
                  ->orWhere(function ($sub) use ($user) {
                      $sub->whereNull('id_pelanggan')->where('id_user', $user->id_user);
                  });
            } else {
                $q->whereNull('id_pelanggan')->where('id_user', $user->id_user);
            }
        });
    }

    /**
     * Query builder KontrakSewa yang terhubung dengan pelanggan aktif.
     * Terisolasi ketat per akun & PT/Mitra.
     */
    public static function getClientContractsQuery()
    {
        $user = auth()->user();
        $query = KontrakSewa::with([
            'pelanggan',
            'rentalRequest.items.unit',
            'pembayaranInvoice.detailPembayaran',
            'addenda.items.unit',
        ]);

        if (!$user) {
            return $query->whereRaw('1 = 0');
        }

        $pelangganIds = self::getRelevantPelangganIds();
        if (empty($pelangganIds)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn('id_pelanggan', $pelangganIds);
    }

    /**
     * Query builder PembayaranInvoice yang terhubung dengan pelanggan aktif.
     * Terisolasi ketat per akun & PT/Mitra (tidak pernah mengembalikan invoice milik mitra lain).
     */
    public static function getClientInvoicesQuery()
    {
        $user = auth()->user();
        $query = PembayaranInvoice::with([
            'kontrakSewa.pelanggan',
            'rentalRequest.pelanggan',
            'detailPembayaran.verifikator',
            'notificationLogs',
        ]);

        if (!$user) {
            return $query->whereRaw('1 = 0');
        }

        $pelangganIds = self::getRelevantPelangganIds();
        if (empty($pelangganIds)) {
            return $query->whereHas('rentalRequest', function ($rq) use ($user) {
                $rq->whereNull('id_pelanggan')->where('id_user', $user->id_user);
            });
        }

        return $query->where(function ($q) use ($pelangganIds) {
            $q->whereHas('kontrakSewa', function ($kq) use ($pelangganIds) {
                $kq->whereIn('id_pelanggan', $pelangganIds);
            })->orWhereHas('rentalRequest', function ($rq) use ($pelangganIds) {
                $rq->whereIn('id_pelanggan', $pelangganIds);
            });
        });
    }

    /**
     * Dapatkan ringkasan data untuk Top Navbar Klien (badge keranjang, badge tagihan, notifikasi).
     */
    public static function getNavbarSummary(): array
    {
        $cart = session('cart', []);
        $cartCount = 0;
        foreach ($cart as $c) {
            $cartCount += (int) ($c['jumlah'] ?? 1);
        }

        $unpaidInvoices = self::getClientInvoicesQuery()
            ->whereNotIn('status_bayar', ['Lunas', 'Dibatalkan', 'Draft'])
            ->orderBy('tgl_jatuh_tempo', 'asc')
            ->get();

        $dueSoonCount = $unpaidInvoices->filter(function ($inv) {
            return $inv->tgl_jatuh_tempo && $inv->tgl_jatuh_tempo->lte(now()->addDays(7));
        })->count();

        $recentNotifLogs = $unpaidInvoices->isEmpty()
            ? collect()
            : InvoiceNotificationLog::with('invoice')
                ->whereIn('id_pembayaran', $unpaidInvoices->pluck('id_pembayaran'))
                ->latest('created_at')
                ->take(5)
                ->get();

        // Sinkronisasi tiket SLA klien agar notifikasi lonceng klien selalu real-time (throttled per 5 menit via lock file)
        $activeSlaTickets = collect();
        $activeSlaCount   = 0;
        if (self::cachedHasTable('sla_tickets')) {
            $pelIds = self::getRelevantPelangganIds();
            if (!empty($pelIds)) {
                $slaLockFile = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'tera-sla-auto-sync.lock';
                if (!file_exists($slaLockFile) || (time() - (int) @filemtime($slaLockFile)) >= 300) {
                    @file_put_contents($slaLockFile, (string) time());
                    SlaAutomationService::syncAllOpenTickets();
                }
                $slaQuery = SlaTicket::whereIn('id_pelanggan', $pelIds)
                    ->where(function ($q) {
                        $q->whereNotIn('status', ['Ditutup'])
                          ->orWhere('updated_at', '>=', now()->subDay());
                    })
                    ->orderByRaw("CASE WHEN status = 'Ditutup' THEN 1 ELSE 0 END")
                    ->orderBy('updated_at', 'desc');
                $activeSlaTickets = $slaQuery->take(4)->get();
                $activeSlaCount   = $activeSlaTickets->where('status', '!=', 'Ditutup')->count();
            }
        }

        // Notifikasi perubahan bagian Penawaran oleh Admin khusus milik pelanggan ini
        $penawaranNotifs = collect();
        if (self::cachedHasTable('proyek_penawaran') && self::cachedHasColumn('proyek_penawaran', 'client_notif_unread')) {
            $clientRequestIds = self::getClientRequestsQuery()->pluck('id_request');
            if ($clientRequestIds->isNotEmpty()) {
                $penawaranNotifs = ProyekPenawaran::with(['rentalRequest.kontrak'])
                    ->whereIn('id_request', $clientRequestIds)
                    ->where('client_notif_unread', true)
                    ->orderByDesc('client_notif_at')
                    ->orderByDesc('updated_at')
                    ->take(5)
                    ->get();
            }
        }

        return [
            'activePelanggan'         => $activePel = self::getActivePelanggan(),
            'daftarPerusahaan'        => self::getDaftarPerusahaan(),
            'cartItemsCount'          => count($cart),
            'cartTotalUnits'          => $cartCount,
            'unpaidCount'             => $unpaidInvoices->count(),
            'dueSoonCount'            => $dueSoonCount,
            'unpaidInvoices'          => $unpaidInvoices->take(5),
            'recentNotifLogs'         => $recentNotifLogs,
            'activeSlaCount'          => $activeSlaCount,
            'activeSlaTickets'        => $activeSlaTickets,
            'penawaranNotifs'         => $penawaranNotifs,
            'penawaranNotifCount'     => $penawaranNotifs->count(),
            'missingProfileFields'    => $missingFields = self::getIncompleteProfileFields($activePel),
            'isProfileComplete'       => count($missingFields) === 0,
        ];
    }

    /**
     * Memeriksa kelengkapan data akun & profil perusahaan pelanggan sebelum ajukan sewa.
     * Wajib melengkapi: Nama Perusahaan, NPWP, Nama PIC, No. Telepon/WA, dan Alamat Kantor.
     */
    public static function getIncompleteProfileFields(?Pelanggan $pelanggan = null): array
    {
        $user = auth()->user();
        if (!$user || strtolower((string) $user->role) === 'admin') {
            return [];
        }

        $pel = $pelanggan ?? self::getActivePelanggan();
        $isBlank = static function ($val): bool {
            $t = trim((string) $val);
            return $t === '' || $t === '-' || $t === '—';
        };

        if (!$pel) {
            return [
                'Nama Perusahaan (PT/CV)',
                'NPWP Badan Usaha',
                'Nama PIC',
                'No. Telepon / WhatsApp',
                'Alamat Kantor',
            ];
        }

        $missing = [];
        if ($isBlank($pel->nama_perusahaan)) {
            $missing[] = 'Nama Perusahaan (PT/CV)';
        }
        if ($isBlank($pel->npwp)) {
            $missing[] = 'NPWP Badan Usaha';
        }
        if ($isBlank($pel->pic_nama ?: $user->nama)) {
            $missing[] = 'Nama PIC';
        }
        if ($isBlank($pel->pic_telepon)) {
            $missing[] = 'No. Telepon / WhatsApp';
        }
        if ($isBlank($pel->alamat_kantor)) {
            $missing[] = 'Alamat Kantor';
        }

        return $missing;
    }

    /**
     * Apakah profil perusahaan pelanggan sudah lengkap untuk mengajukan sewa.
     */
    public static function isProfileCompleteForRental(?Pelanggan $pelanggan = null): bool
    {
        return count(self::getIncompleteProfileFields($pelanggan)) === 0;
    }

    /**
     * Menghasilkan Kode Referensi Transfer otomatis unik berformat TRF-YYYYMMDD-XXXX.
     */
    public static function generateTransferCode(?int $invoiceId = null): string
    {
        $prefix = 'TRF-' . date('Ymd') . '-';
        $last = PembayaranDetail::where('referensi_transfer', 'like', $prefix . '%')
            ->orderByDesc('id_detail')
            ->first();

        $nextSeq = 1;
        if ($last && preg_match('/(\d+)$/', (string) $last->referensi_transfer, $m)) {
            $nextSeq = (int) $m[1] + 1;
        }

        $candidate = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
        while (PembayaranDetail::where('referensi_transfer', $candidate)->exists()) {
            $nextSeq++;
            $candidate = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
        }

        return $candidate;
    }

    /**
     * Buat URL WhatsApp konfirmasi pengajuan transaksi baru dari Keranjang ke Admin PT Utama Telekomindo.
     */
    public static function generateOrderWhatsAppUrl(RentalRequest $req): string
    {
        $adminWa = config('tera.admin_wa_number', '+62 815-9507-569');
        $pelanggan = $req->pelanggan;

        $namaPt  = $pelanggan ? $pelanggan->nama_perusahaan : $req->nama_klien;
        $picNama = $pelanggan ? ($pelanggan->pic_nama ?: 'PIC Klien') : 'PIC Klien';
        $picTelp = $pelanggan ? ($pelanggan->pic_telepon ?: '-') : '-';
        $picMail = $pelanggan ? ($pelanggan->pic_email ?: '-') : '-';

        $tipeTransaksi = $req->tipe_transaksi ?: 'Sewa';
        $skemaBayar    = $req->skema_pembayaran ?: 'Bulanan';

        $msg  = "*PENGAJUAN TRANSAKSI BARU - TERA CLIENT PORTAL*\n";
        $msg .= "*PT UTAMA TELEKOMINDO*\n";
        $msg .= "--------------------------------------------------\n\n";
        $msg .= "Yth. Bapak/Ibu *Direktur / CEO PT Utama Telekomindo*,\n";
        $msg .= "Kami telah mengajukan permohonan *{$tipeTransaksi}* perangkat melalui Portal Klien TERA dengan rincian berikut:\n\n";
        $msg .= "• *No. Pengajuan* : {$req->nomor_request}\n";
        $msg .= "• *Perusahaan*    : {$namaPt}\n";
        $msg .= "• *Nama PIC*      : {$picNama} ({$picTelp})\n";
        $msg .= "• *Email Resmi*   : {$picMail}\n";
        $msg .= "• *Lokasi Site*   : {$req->lokasi_site}\n";
        $msg .= "• *Tipe & Skema*  : {$tipeTransaksi} ({$skemaBayar})\n";
        if ($tipeTransaksi !== 'Jual Lepas') {
            $msg .= "• *Durasi Sewa*   : {$req->durasi_sewa_bulan} Bulan\n";
        }
        $msg .= "\n*Daftar Perangkat yang Diajukan:*\n";

        foreach ($req->items as $idx => $item) {
            $no = $idx + 1;
            $sub = number_format($item->subtotal_per_bulan, 0, ',', '.');
            $satuan = ($tipeTransaksi === 'Jual Lepas') ? 'Total' : '/bln';
            $msg .= "{$no}. *{$item->nama_unit_snapshot}* ({$item->jumlah} Unit) — Rp {$sub} {$satuan}\n";
        }

        $totalEst = number_format($req->estimasi_total, 0, ',', '.');
        $msg .= "\n• *Total Estimasi Nilai*: *Rp {$totalEst}*\n";

        if (!empty($req->catatan_pelanggan)) {
            $msg .= "• *Catatan Khusus*: {$req->catatan_pelanggan}\n";
        }

        $msg .= "\nMohon kiranya pengajuan kami dapat ditinjau untuk proses Penawaran Resmi (Quotation) & Kontrak. Terima kasih.\n\n";
        $msg .= "Hormat kami,\n";
        $msg .= "*{$picNama}*\n";
        $msg .= "*{$namaPt}*";

        return WhatsAppNotificationService::getClickToChatUrl($adminWa, $msg);
    }

    /**
     * Buat URL WhatsApp konfirmasi pembayaran invoice dari Klien ke Admin PT Utama Telekomindo.
     */
    public static function generatePaymentWhatsAppUrl(PembayaranInvoice $invoice, ?PembayaranDetail $detail = null): string
    {
        $adminWa = config('tera.admin_wa_number', '+62 815-9507-569');
        $kontrak = $invoice->kontrakSewa;
        $req = $invoice->rentalRequest;
        $pelanggan = $kontrak ? $kontrak->pelanggan : ($req ? $req->pelanggan : null);

        $namaPt  = $pelanggan ? $pelanggan->nama_perusahaan : 'Mitra Pelanggan';
        $picNama = $pelanggan ? ($pelanggan->pic_nama ?: 'Bagian Keuangan') : 'Bagian Keuangan';
        $noKontrak = $kontrak ? $kontrak->nomor_kontrak : ($req ? $req->nomor_request : '-');

        $nominal = $detail ? number_format($detail->nominal_diterima, 0, ',', '.') : number_format($invoice->sisa_tagihan ?: $invoice->total_tagihan, 0, ',', '.');
        $bank    = $detail ? ($detail->bank_pengirim ?: 'Transfer Bank') : 'Transfer Bank';
        $tgl     = $detail && $detail->tanggal_bayar ? $detail->tanggal_bayar->format('d/m/Y') : now()->format('d/m/Y');
        $ref     = $detail && $detail->referensi_transfer ? $detail->referensi_transfer : '-';

        $msg  = "*KONFIRMASI PEMBAYARAN INVOICE - TERA PORTAL*\n";
        $msg .= "*PT UTAMA TELEKOMINDO*\n";
        $msg .= "--------------------------------------------------\n\n";
        $msg .= "Yth. Bapak/Ibu *Direktur / CEO PT Utama Telekomindo*,\n";
        $msg .= "Kami mengonfirmasi telah melakukan pembayaran tagihan dengan rincian berikut:\n\n";
        $msg .= "• *No. Invoice*      : {$invoice->nomor_invoice}\n";
        $msg .= "• *No. Kontrak/Req*  : {$noKontrak}\n";
        $msg .= "• *Perusahaan Mitra* : {$namaPt}\n";
        $msg .= "• *Periode Tagihan*  : " . ($invoice->periode_tagihan ?: $invoice->tipe) . "\n";
        if ((float) ($invoice->ppn_persen ?? 0) > 0 || (float) ($invoice->pph23_persen ?? 0) > 0) {
            $msg .= "• *DPP (Dasar)*      : Rp " . number_format($invoice->dpp_amount, 0, ',', '.') . "\n";
            if ((float) ($invoice->ppn_persen ?? 0) > 0) {
                $msg .= "• *PPN 11%*          : +Rp " . number_format((float) $invoice->ppn_nominal, 0, ',', '.') . "\n";
            }
            if ((float) ($invoice->pph23_persen ?? 0) > 0) {
                $msg .= "• *Potongan PPh 23 (2%)* : -Rp " . number_format((float) $invoice->pph23_nominal, 0, ',', '.') . "\n";
            }
        }
        $msg .= "• *Nominal Dibayar*  : *Rp {$nominal}*\n";
        $msg .= "• *Metode / Bank*    : {$bank}\n";
        $msg .= "• *Tanggal Bayar*    : {$tgl}\n";
        $msg .= "• *No. Referensi*    : {$ref}\n\n";
        $msg .= "Bukti transfer juga telah kami unggah melalui *Portal Klien TERA (Menu Tracking Angsuran)*. Mohon dapat diverifikasi. Terima kasih.\n\n";
        $msg .= "Hormat kami,\n";
        $msg .= "*{$picNama}*\n";
        $msg .= "*{$namaPt}*";

        return WhatsAppNotificationService::getClickToChatUrl($adminWa, $msg);
    }

    /**
     * Buat URL WhatsApp notifikasi evaluasi kinerja SLA PT dari Mitra Klien ke Direktur / CEO U-TEL (+62 815-9507-569).
     */
    public static function generateSlaEvaluationWhatsAppUrl(KontrakSewa $kontrak, array $fin, ?string $catatan = null): string
    {
        $directorWa = config('tera.admin_wa_number', '+62 815-9507-569');
        $pelanggan = $kontrak->pelanggan;
        $namaPt = $pelanggan ? $pelanggan->nama_perusahaan : 'Mitra Pelanggan';
        $picNama = $pelanggan ? ($pelanggan->pic_nama ?: 'PIC Mitra') : 'PIC Mitra';

        $slaPct = number_format((float) ($fin['sla_persen'] ?? 100), 1);
        $targetPct = number_format((float) ($fin['sla_target_persen'] ?? 97), 1);
        $penaltiPct = number_format((float) ($fin['penalti_persen'] ?? 0), 1);
        $potonganBln = number_format((float) ($fin['potongan_bulanan'] ?? 0), 0, ',', '.');
        $efektifBln = number_format((float) ($fin['sewa_bulanan_efektif'] ?? 0), 0, ',', '.');
        $statusDenda = !empty($fin['kena_denda'])
            ? "KENA SANKSI DENDA SLA (-{$penaltiPct}% / -Rp {$potonganBln} per bulan)"
            : "MEMENUHI KONTRAK (Toleransi <= 3%, Denda Rp 0)";

        $msg  = "*NOTIFIKASI EVALUASI KINERJA SLA KONTRAK - TERA*\n";
        $msg .= "*PT UTAMA TELEKOMINDO*\n";
        $msg .= "--------------------------------------------------\n\n";
        $msg .= "Yth. Bapak/Ibu *Direktur / CEO PT Utama Telekomindo*,\n";
        $msg .= "Mitra *{$namaPt}* telah mengirimkan penilaian kinerja layanan SLA berdasarkan standar kontrak:\n\n";
        $msg .= "• *No. Kontrak*      : {$kontrak->nomor_kontrak}\n";
        $msg .= "• *Standar Kontrak*  : Minimal {$targetPct}% (Toleransi 3%)\n";
        $msg .= "• *Penilaian Klien*  : *{$slaPct}%*\n";
        $msg .= "• *Status Sanksi*    : *{$statusDenda}*\n";
        $msg .= "• *Sewa Efektif/Bln* : Rp {$efektifBln}\n";
        if (!empty($catatan)) {
            $msg .= "• *Catatan Mitra*    : {$catatan}\n";
        }
        $msg .= "\nSilakan tinjau detailnya pada menu *Transaksi -> Monitoring SLA* di Admin TERA.\n\n";
        $msg .= "Hormat kami,\n";
        $msg .= "*{$picNama}* ({$namaPt})";

        return WhatsAppNotificationService::getClickToChatUrl($directorWa, $msg);
    }
}
