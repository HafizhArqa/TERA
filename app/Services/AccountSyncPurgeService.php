<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\InvoiceNotificationLog;
use App\Models\KontrakAddendum;
use App\Models\KontrakSewa;
use App\Models\Pelanggan;
use App\Models\PembayaranDetail;
use App\Models\PembayaranInvoice;
use App\Models\ProyekDokumen;
use App\Models\ProyekInstalasi;
use App\Models\ProyekPenawaran;
use App\Models\RentalRequest;
use App\Models\RentalRequestItem;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AccountSyncPurgeService
{
    /**
     * Menghapus permanen data pelanggan beserta SELURUH jejak transaksi, kontrak, permohonan,
     * tagihan, rincian pembayaran, adendum, penawaran, instalasi, dokumen (termasuk file fisik),
     * log aktivitas, log notifikasi, OTP/token, mengembalikan unit ke inventaris,
     * memutus sesi aktif, dan menghapus akun login user pelanggan terkait.
     */
    public static function purgePelanggan(Pelanggan $pelanggan, bool $deleteLinkedUser = true): array
    {
        return DB::transaction(function () use ($pelanggan, $deleteLinkedUser) {
            $pelangganId    = (int) $pelanggan->id_pelanggan;
            $namaPerusahaan = trim((string) $pelanggan->nama_perusahaan);
            $picEmail       = strtolower(trim((string) $pelanggan->pic_email));

            $emails = [];
            if ($picEmail !== '') {
                $emails[] = $picEmail;
            }

            // Identifikasi akun user bertipe Pelanggan yang terkait dengan entitas pelanggan ini
            $candidateUsers = collect();
            if ($pelanggan->id_user) {
                $u = User::find($pelanggan->id_user);
                if ($u && strtolower((string) $u->role) === 'pelanggan') {
                    $candidateUsers->push($u);
                }
            }
            if ($picEmail !== '') {
                $uByEmail = User::whereRaw('LOWER(email) = ?', [$picEmail])
                    ->whereRaw('LOWER(role) = ?', ['pelanggan'])
                    ->first();
                if ($uByEmail && !$candidateUsers->contains('id_user', $uByEmail->id_user)) {
                    $linkedElsewhere = Pelanggan::where('id_user', $uByEmail->id_user)
                        ->where('id_pelanggan', '!=', $pelangganId)
                        ->exists();
                    if (!$linkedElsewhere) {
                        $candidateUsers->push($uByEmail);
                    }
                }
            }

            // Tentukan user mana saja yang hanya milik pelanggan ini (aman dihapus jika $deleteLinkedUser = true)
            $usersToDelete = collect();
            foreach ($candidateUsers as $candUser) {
                $otherPelangganExists = Pelanggan::where('id_user', $candUser->id_user)
                    ->where('id_pelanggan', '!=', $pelangganId)
                    ->exists();
                if (!$otherPelangganExists) {
                    $usersToDelete->push($candUser);
                    $uEmail = strtolower(trim((string) $candUser->email));
                    if ($uEmail !== '' && !in_array($uEmail, $emails, true)) {
                        $emails[] = $uEmail;
                    }
                }
            }
            $usersToDeleteIds = $usersToDelete->pluck('id_user')->map(fn ($v) => (int) $v)->all();

            // 1. Kumpulkan seluruh KontrakSewa & RentalRequest yang terkait (via id_pelanggan, id_user pelanggan, maupun tautan sirkular)
            $kontraks = KontrakSewa::where(function ($q) use ($pelangganId, $usersToDeleteIds) {
                $q->where('id_pelanggan', $pelangganId);
                if (!empty($usersToDeleteIds)) {
                    $q->orWhereIn('id_user', $usersToDeleteIds);
                }
            })->get();
            $kontrakIds = $kontraks->pluck('id_kontrak')->map(fn ($v) => (int) $v)->all();

            $linkedReqIdsFromKontrak = $kontraks->pluck('id_request')->filter()->map(fn ($v) => (int) $v)->all();

            $requests = RentalRequest::with(['items.unit', 'penawaran', 'kontrak'])
                ->where(function ($q) use ($pelangganId, $kontrakIds, $linkedReqIdsFromKontrak, $usersToDeleteIds) {
                    $q->where('id_pelanggan', $pelangganId);
                    if (!empty($kontrakIds)) {
                        $q->orWhereIn('id_kontrak', $kontrakIds);
                    }
                    if (!empty($linkedReqIdsFromKontrak)) {
                        $q->orWhereIn('id_request', $linkedReqIdsFromKontrak);
                    }
                    if (!empty($usersToDeleteIds)) {
                        $q->orWhereIn('id_user', $usersToDeleteIds);
                    }
                })->get();
            $requestIds = $requests->pluck('id_request')->map(fn ($v) => (int) $v)->all();

            // Pastikan kontrak yang hanya tertaut lewat id_request juga tertangkap
            if (!empty($requestIds)) {
                $extraKontraks = KontrakSewa::whereIn('id_request', $requestIds)
                    ->whereNotIn('id_kontrak', $kontrakIds ?: [0])
                    ->get();
                if ($extraKontraks->isNotEmpty()) {
                    $kontraks = $kontraks->concat($extraKontraks);
                    $kontrakIds = $kontraks->pluck('id_kontrak')->unique()->map(fn ($v) => (int) $v)->all();
                }
            }

            $nomorKontraks = $kontraks->pluck('nomor_kontrak')->filter()->values()->all();
            $nomorRequests = $requests->pluck('nomor_request')->filter()->values()->all();

            // 2. Hapus seluruh PembayaranInvoice, PembayaranDetail, InvoiceNotificationLog, dan dokumen faktur
            $invoiceIds = [];
            $nomorInvoices = [];
            if (!empty($kontrakIds) || !empty($requestIds)) {
                $invoices = PembayaranInvoice::with(['detailPembayaran', 'notificationLogs', 'dokumen'])
                    ->where(function ($q) use ($kontrakIds, $requestIds) {
                        if (!empty($kontrakIds)) {
                            $q->whereIn('id_kontrak', $kontrakIds);
                        }
                        if (!empty($requestIds)) {
                            $q->orWhereIn('id_request', $requestIds);
                        }
                    })->get();

                $invoiceIds = $invoices->pluck('id_pembayaran')->map(fn ($v) => (int) $v)->all();
                $nomorInvoices = $invoices->pluck('nomor_invoice')->filter()->values()->all();

                foreach ($invoices as $inv) {
                    foreach ($inv->detailPembayaran as $det) {
                        self::deletePublicFile($det->file_bukti_transfer);
                        self::deletePublicFile($det->file_bukti_mutasi);
                    }
                    $inv->detailPembayaran()->delete();
                    $inv->notificationLogs()->delete();

                    foreach ($inv->dokumen as $dok) {
                        self::deletePublicFile($dok->path_file);
                    }
                    $inv->dokumen()->delete();

                    self::deletePublicFile($inv->bukti_bayar);
                    $inv->delete();
                }
            }

            // Bersihkan sisa log notifikasi yang merujuk ke email klien ini
            if (!empty($emails)) {
                InvoiceNotificationLog::whereIn(DB::raw('LOWER(email_klien)'), $emails)->delete();
            }

            // 3. Kumpulkan seluruh KontrakAddendum terkait
            $addendumIds = [];
            if (!empty($kontrakIds) || !empty($requestIds) || !empty($usersToDeleteIds)) {
                $addenda = KontrakAddendum::where(function ($q) use ($kontrakIds, $requestIds, $usersToDeleteIds) {
                    if (!empty($kontrakIds)) {
                        $q->whereIn('id_kontrak', $kontrakIds);
                    }
                    if (!empty($requestIds)) {
                        $q->orWhereIn('id_request', $requestIds);
                    }
                    if (!empty($usersToDeleteIds)) {
                        $q->orWhereIn('id_user', $usersToDeleteIds);
                    }
                })->get();

                foreach ($addenda as $add) {
                    self::deletePublicFile($add->file_dokumen);
                }
                $addendumIds = $addenda->pluck('id_addendum')->map(fn ($v) => (int) $v)->all();
            }

            // 4. Kembalikan stok unit yang pernah dialokasikan pada request/adendum milik pelanggan ini
            $itemsToRemove = collect();
            if (!empty($requestIds) || !empty($addendumIds)) {
                $itemsToRemove = RentalRequestItem::with(['unit', 'rentalRequest.kontrak'])
                    ->where(function ($q) use ($requestIds, $addendumIds) {
                        if (!empty($requestIds)) {
                            $q->whereIn('id_request', $requestIds);
                        }
                        if (!empty($addendumIds)) {
                            $q->orWhereIn('id_addendum', $addendumIds);
                        }
                    })->get();

                foreach ($itemsToRemove as $item) {
                    if (!$item->id_unit) {
                        continue;
                    }
                    $unit = Unit::find($item->id_unit);
                    if (!$unit) {
                        continue;
                    }
                    $parentReq = $item->rentalRequest;
                    $tipe = $parentReq ? ($parentReq->tipe_transaksi ?: 'Sewa') : 'Sewa';
                    $reqAllocated = $parentReq && (
                        in_array($parentReq->status, ['Menang', 'Instalasi', 'Aktif'], true)
                        || ($parentReq->kontrak && $parentReq->kontrak->status_kontrak === 'Aktif')
                    );
                    $unitTaggedToClient = $namaPerusahaan !== '' && strcasecmp(trim((string) $unit->klien_aktif), $namaPerusahaan) === 0;

                    if ($tipe === 'Jual Lepas') {
                        if ($reqAllocated && (int) $unit->stok_terjual > 0) {
                            $qtyRestore = min((int) $unit->stok_terjual, max(1, (int) $item->jumlah));
                            $unit->kembalikanStok($qtyRestore, 'Jual Lepas');
                        }
                    } else {
                        if (($reqAllocated || $unitTaggedToClient) && (int) $unit->stok_disewa > 0) {
                            $qtyRestore = min((int) $unit->stok_disewa, max(1, (int) $item->jumlah));
                            $unit->kembalikanStok($qtyRestore, 'Sewa');
                        }
                    }
                }

                RentalRequestItem::whereIn('id_item', $itemsToRemove->pluck('id_item'))->delete();
            }

            if (!empty($addendumIds)) {
                KontrakAddendum::whereIn('id_addendum', $addendumIds)->delete();
            }

            // 5. Hapus seluruh ProyekDokumen (beserta file fisik), ProyekPenawaran, ProyekInstalasi
            if (!empty($kontrakIds) || !empty($requestIds) || !empty($invoiceIds) || !empty($usersToDeleteIds)) {
                $dokumens = ProyekDokumen::where(function ($q) use ($kontrakIds, $requestIds, $invoiceIds, $usersToDeleteIds) {
                    if (!empty($kontrakIds)) {
                        $q->whereIn('id_kontrak', $kontrakIds);
                    }
                    if (!empty($requestIds)) {
                        $q->orWhereIn('id_request', $requestIds);
                    }
                    if (!empty($invoiceIds)) {
                        $q->orWhereIn('id_pembayaran', $invoiceIds);
                    }
                    if (!empty($usersToDeleteIds)) {
                        $q->orWhereIn('id_uploader', $usersToDeleteIds);
                    }
                })->get();

                foreach ($dokumens as $dok) {
                    self::deletePublicFile($dok->path_file);
                    $dok->delete();
                }
            }

            if (!empty($requestIds)) {
                $penawarans = ProyekPenawaran::whereIn('id_request', $requestIds)->get();
                foreach ($penawarans as $pen) {
                    self::deletePublicFile($pen->file_penawaran);
                    self::deletePublicFile($pen->file_penawaran_resmi);
                    self::deletePublicFile($pen->file_hasil_lelang);
                    $pen->delete();
                }

                ProyekInstalasi::whereIn('id_request', $requestIds)->delete();
            }

            // 6. Hapus seluruh ActivityLog terkait (termasuk log aksi user ini & log yatim yang menyebut referensi kontrak/request/invoice/PT ini)
            if (!empty($kontrakIds) || !empty($requestIds) || !empty($usersToDeleteIds)) {
                ActivityLog::where(function ($q) use ($kontrakIds, $requestIds, $usersToDeleteIds) {
                    if (!empty($kontrakIds)) {
                        $q->whereIn('id_kontrak', $kontrakIds);
                    }
                    if (!empty($requestIds)) {
                        $q->orWhereIn('id_request', $requestIds);
                    }
                    if (!empty($usersToDeleteIds)) {
                        $q->orWhereIn('id_user', $usersToDeleteIds);
                    }
                })->delete();
            }

            $searchTokens = array_values(array_filter(array_unique(array_merge(
                $nomorKontraks,
                $nomorRequests,
                $nomorInvoices,
                mb_strlen($namaPerusahaan) >= 4 ? [$namaPerusahaan] : []
            ))));
            if (!empty($searchTokens)) {
                ActivityLog::whereNull('id_request')
                    ->whereNull('id_kontrak')
                    ->where(function ($q) use ($searchTokens) {
                        foreach ($searchTokens as $tok) {
                            $q->orWhere('deskripsi', 'like', '%' . $tok . '%');
                        }
                    })->delete();
            }

            // 7. Putuskan tautan sirkular id_kontrak <-> id_request, lalu hapus KontrakSewa dan RentalRequest
            if (!empty($requestIds)) {
                RentalRequest::whereIn('id_request', $requestIds)->update(['id_kontrak' => null]);
            }
            if (!empty($kontrakIds)) {
                KontrakSewa::whereIn('id_kontrak', $kontrakIds)->update(['id_request' => null]);
                KontrakSewa::whereIn('id_kontrak', $kontrakIds)->delete();
            }
            if (!empty($requestIds)) {
                RentalRequest::whereIn('id_request', $requestIds)->delete();
            }

            // 8. Lepaskan metadata mitra dari seluruh Unit fisik yang masih menyebut pelanggan ini
            if ($namaPerusahaan !== '') {
                $unitsRented = Unit::where('klien_aktif', 'like', '%' . $namaPerusahaan . '%')
                    ->orWhere('nama_unit', 'like', '% - ' . $namaPerusahaan . '%')
                    ->get();

                foreach ($unitsRented as $unit) {
                    self::releaseUnitFromDeletedMitra($unit, $namaPerusahaan);
                }
            }

            // 9. Hapus record pelanggan utama
            $pelanggan->delete();

            // 10. Hapus akun login user pelanggan terkait + putuskan seluruh sesi aktifnya
            $deletedUserLabels = [];
            if ($deleteLinkedUser && $usersToDelete->isNotEmpty()) {
                foreach ($usersToDelete as $uDel) {
                    if (strtolower((string) $uDel->role) !== 'pelanggan') {
                        continue;
                    }
                    $stillLinked = Pelanggan::where('id_user', $uDel->id_user)->exists();
                    if (!$stillLinked) {
                        $deletedUserLabels[] = "@{$uDel->username} ({$uDel->email})";
                        self::invalidateUserSessions((int) $uDel->id_user);
                        $uDel->delete();
                    }
                }
            }

            // 11. Hapus sisa kode OTP & token reset password untuk email terkait
            self::purgeAuthTokensByEmails($emails);

            return [
                'nama_perusahaan'  => $namaPerusahaan,
                'deleted_users'    => $deletedUserLabels,
                'deleted_kontrak'  => count($kontrakIds),
                'deleted_requests' => count($requestIds),
                'deleted_invoices' => count($invoiceIds),
            ];
        });
    }

    /**
     * Menghapus permanen akun user (beserta seluruh profil Pelanggan dan seluruh data transaksinya jika bertipe Pelanggan).
     */
    public static function purgeUser(User $user): array
    {
        return DB::transaction(function () use ($user) {
            $userId = (int) $user->id_user;
            $email  = strtolower(trim((string) $user->email));
            $role   = strtolower((string) $user->role);

            $summary = [
                'username'          => $user->username,
                'email'             => $user->email,
                'deleted_pelanggan' => 0,
                'deleted_kontrak'   => 0,
                'deleted_requests'  => 0,
                'deleted_invoices'  => 0,
            ];

            if ($role === 'pelanggan') {
                // 1. Hapus semua profil Pelanggan milik user ini (termasuk yg belum tertaut tapi email sama)
                $pelanggans = Pelanggan::where('id_user', $userId)
                    ->when($email !== '', function ($q) use ($email) {
                        $q->orWhere(function ($sub) use ($email) {
                            $sub->whereNull('id_user')
                                ->whereRaw('LOWER(pic_email) = ?', [$email]);
                        });
                    })
                    ->get();

                foreach ($pelanggans as $pel) {
                    $res = self::purgePelanggan($pel, false);
                    $summary['deleted_pelanggan']++;
                    $summary['deleted_kontrak']  += $res['deleted_kontrak'];
                    $summary['deleted_requests'] += $res['deleted_requests'];
                    $summary['deleted_invoices'] += $res['deleted_invoices'];
                }

                // 2. Bersihkan sisa data yang mungkin langsung menempel ke id_user tanpa id_pelanggan
                $kontraks = KontrakSewa::where('id_user', $userId)->get();
                $kontrakIds = $kontraks->pluck('id_kontrak')->map(fn ($v) => (int) $v)->all();

                $requests = RentalRequest::with(['items.unit', 'penawaran', 'kontrak'])
                    ->where(function ($q) use ($userId, $kontrakIds) {
                        $q->where('id_user', $userId);
                        if (!empty($kontrakIds)) {
                            $q->orWhereIn('id_kontrak', $kontrakIds);
                        }
                    })->get();
                $requestIds = $requests->pluck('id_request')->map(fn ($v) => (int) $v)->all();

                if (!empty($kontrakIds) || !empty($requestIds)) {
                    $invoices = PembayaranInvoice::with(['detailPembayaran', 'notificationLogs', 'dokumen'])
                        ->where(function ($q) use ($kontrakIds, $requestIds) {
                            if (!empty($kontrakIds)) {
                                $q->whereIn('id_kontrak', $kontrakIds);
                            }
                            if (!empty($requestIds)) {
                                $q->orWhereIn('id_request', $requestIds);
                            }
                        })->get();

                    foreach ($invoices as $inv) {
                        foreach ($inv->detailPembayaran as $det) {
                            self::deletePublicFile($det->file_bukti_transfer);
                            self::deletePublicFile($det->file_bukti_mutasi);
                        }
                        $inv->detailPembayaran()->delete();
                        $inv->notificationLogs()->delete();
                        foreach ($inv->dokumen as $dok) {
                            self::deletePublicFile($dok->path_file);
                        }
                        $inv->dokumen()->delete();
                        self::deletePublicFile($inv->bukti_bayar);
                        $inv->delete();
                        $summary['deleted_invoices']++;
                    }
                }

                // Adendum milik user
                $addenda = KontrakAddendum::where(function ($q) use ($userId, $kontrakIds, $requestIds) {
                    $q->where('id_user', $userId);
                    if (!empty($kontrakIds)) {
                        $q->orWhereIn('id_kontrak', $kontrakIds);
                    }
                    if (!empty($requestIds)) {
                        $q->orWhereIn('id_request', $requestIds);
                    }
                })->get();
                foreach ($addenda as $add) {
                    self::deletePublicFile($add->file_dokumen);
                }
                $addendumIds = $addenda->pluck('id_addendum')->map(fn ($v) => (int) $v)->all();

                if (!empty($requestIds) || !empty($addendumIds)) {
                    $items = RentalRequestItem::where(function ($q) use ($requestIds, $addendumIds) {
                        if (!empty($requestIds)) {
                            $q->whereIn('id_request', $requestIds);
                        }
                        if (!empty($addendumIds)) {
                            $q->orWhereIn('id_addendum', $addendumIds);
                        }
                    })->get();

                    foreach ($items as $it) {
                        if ($it->id_unit && ($u = Unit::find($it->id_unit)) && (int) $u->stok_disewa > 0) {
                            $u->kembalikanStok(min((int) $u->stok_disewa, max(1, (int) $it->jumlah)), 'Sewa');
                        }
                    }
                    RentalRequestItem::whereIn('id_item', $items->pluck('id_item'))->delete();
                }

                if (!empty($addendumIds)) {
                    KontrakAddendum::whereIn('id_addendum', $addendumIds)->delete();
                }

                // Dokumen yang diunggah user ini
                $doks = ProyekDokumen::where(function ($q) use ($userId, $kontrakIds, $requestIds) {
                    $q->where('id_uploader', $userId);
                    if (!empty($kontrakIds)) {
                        $q->orWhereIn('id_kontrak', $kontrakIds);
                    }
                    if (!empty($requestIds)) {
                        $q->orWhereIn('id_request', $requestIds);
                    }
                })->get();
                foreach ($doks as $dok) {
                    self::deletePublicFile($dok->path_file);
                    $dok->delete();
                }

                if (!empty($requestIds)) {
                    foreach (ProyekPenawaran::whereIn('id_request', $requestIds)->get() as $pen) {
                        self::deletePublicFile($pen->file_penawaran);
                        self::deletePublicFile($pen->file_penawaran_resmi);
                        self::deletePublicFile($pen->file_hasil_lelang);
                        $pen->delete();
                    }
                    ProyekInstalasi::whereIn('id_request', $requestIds)->delete();
                }

                ActivityLog::where(function ($q) use ($userId, $kontrakIds, $requestIds) {
                    $q->where('id_user', $userId);
                    if (!empty($kontrakIds)) {
                        $q->orWhereIn('id_kontrak', $kontrakIds);
                    }
                    if (!empty($requestIds)) {
                        $q->orWhereIn('id_request', $requestIds);
                    }
                })->delete();

                if (!empty($requestIds)) {
                    RentalRequest::whereIn('id_request', $requestIds)->update(['id_kontrak' => null]);
                }
                if (!empty($kontrakIds)) {
                    KontrakSewa::whereIn('id_kontrak', $kontrakIds)->update(['id_request' => null]);
                    KontrakSewa::whereIn('id_kontrak', $kontrakIds)->delete();
                    $summary['deleted_kontrak'] += count($kontrakIds);
                }
                if (!empty($requestIds)) {
                    RentalRequest::whereIn('id_request', $requestIds)->delete();
                    $summary['deleted_requests'] += count($requestIds);
                }

                if ($email !== '') {
                    InvoiceNotificationLog::whereRaw('LOWER(email_klien) = ?', [$email])->delete();
                }
            }

            if ($email !== '') {
                self::purgeAuthTokensByEmails([$email]);
            }

            self::invalidateUserSessions($userId);
            $user->delete();

            return $summary;
        });
    }

    /**
     * Bersihkan seluruh data sisa/yatim (orphaned) yang terkait dengan email tertentu
     * saat user mendaftar ulang agar akun baru 100% bersih tanpa membawa riwayat lama.
     */
    public static function purgeOrphanedDataByEmail(string $email): void
    {
        $cleanEmail = strtolower(trim($email));
        if ($cleanEmail === '') {
            return;
        }

        DB::transaction(function () use ($cleanEmail) {
            // 1. Cari record pelanggan yatim dengan email sama (id_user NULL atau id_user sudah tidak ada di tabel users)
            $orphanedPelanggans = Pelanggan::whereRaw('LOWER(pic_email) = ?', [$cleanEmail])
                ->where(function ($q) {
                    $q->whereNull('id_user')
                      ->orWhereNotIn('id_user', User::select('id_user'));
                })
                ->get();

            foreach ($orphanedPelanggans as $orphanPel) {
                self::purgePelanggan($orphanPel, false);
            }

            // 2. Bersihkan log notifikasi & token autentikasi lama untuk email ini
            InvoiceNotificationLog::whereRaw('LOWER(email_klien) = ?', [$cleanEmail])->delete();
            self::purgeAuthTokensByEmails([$cleanEmail]);

            // 3. Bersihkan rental_requests yatim yang sudah tidak punya pelanggan & user
            $orphanReqs = RentalRequest::whereNull('id_pelanggan')
                ->where(function ($q) {
                    $q->whereNull('id_user')
                      ->orWhereNotIn('id_user', User::select('id_user'));
                })
                ->get();

            foreach ($orphanReqs as $req) {
                $req->items()->delete();
                $req->penawaran()->delete();
                $req->instalasi()->delete();
                $req->dokumen()->delete();
                $req->activityLogs()->delete();
                $req->invoices()->delete();
                $req->addenda()->delete();
                $req->update(['id_kontrak' => null]);
                $req->delete();
            }
        });
    }

    /**
     * Sinkronisasi perubahan profil dari akun User (Portal Pelanggan / ProfileController)
     * ke tabel Pelanggan, KontrakSewa, RentalRequest, dan Unit.
     */
    public static function syncUserToPelanggan(User $user, ?string $oldEmail = null, array $extraFields = []): ?Pelanggan
    {
        if (strtolower((string) $user->role) !== 'pelanggan') {
            return null;
        }

        return DB::transaction(function () use ($user, $oldEmail, $extraFields) {
            $pelanggan = Pelanggan::where('id_user', $user->id_user)->first();

            // Fallback hanya jika belum punya id_user namun email lama cocok dengan record pelanggan yang belum bertuan
            if (!$pelanggan && $oldEmail) {
                $pelanggan = Pelanggan::whereNull('id_user')
                    ->whereRaw('LOWER(pic_email) = ?', [strtolower(trim($oldEmail))])
                    ->first();
            }

            if (!$pelanggan) {
                $pelanggan = Pelanggan::create([
                    'id_user'         => $user->id_user,
                    'nama_perusahaan' => trim((string) ($extraFields['nama_perusahaan'] ?? '')) ?: $user->nama,
                    'pic_nama'        => $user->nama,
                    'pic_jabatan'     => $extraFields['pic_jabatan'] ?? 'PIC Perusahaan',
                    'pic_telepon'     => trim((string) ($extraFields['pic_telepon'] ?? '')) ?: '-',
                    'pic_email'       => $user->email,
                    'alamat_kantor'   => $extraFields['alamat_kantor'] ?? null,
                    'npwp'            => $extraFields['npwp'] ?? null,
                    'status_aktif'    => 'Aktif',
                    'catatan'         => 'Profil tersinkronisasi dari akun Portal Klien',
                ]);
                return $pelanggan;
            }

            $oldNamaPerusahaan = trim((string) $pelanggan->nama_perusahaan);
            $updates = [
                'id_user'   => $user->id_user,
                'pic_nama'  => $user->nama,
                'pic_email' => $user->email,
            ];

            // Jika nama_perusahaan sebelumnya masih default sama dengan nama lama user dan belum diubah manual
            if (array_key_exists('nama_perusahaan', $extraFields) && trim((string) $extraFields['nama_perusahaan']) !== '') {
                $updates['nama_perusahaan'] = trim((string) $extraFields['nama_perusahaan']);
            }
            if (array_key_exists('pic_jabatan', $extraFields)) {
                $updates['pic_jabatan'] = $extraFields['pic_jabatan'];
            }
            if (array_key_exists('pic_telepon', $extraFields) && trim((string) $extraFields['pic_telepon']) !== '') {
                $updates['pic_telepon'] = trim((string) $extraFields['pic_telepon']);
            }
            if (array_key_exists('alamat_kantor', $extraFields)) {
                $updates['alamat_kantor'] = $extraFields['alamat_kantor'];
            }
            if (array_key_exists('npwp', $extraFields)) {
                $updates['npwp'] = $extraFields['npwp'];
            }

            $pelanggan->update($updates);
            $pelanggan->refresh();

            self::syncPelangganDownstream($pelanggan, $oldNamaPerusahaan);

            return $pelanggan;
        });
    }

    /**
     * Sinkronisasi data hilir (Unit, KontrakSewa, RentalRequest, RentalRequestItem, dan Session)
     * setiap kali profil Pelanggan diperbarui (baik oleh Admin maupun oleh Klien).
     */
    public static function syncPelangganDownstream(Pelanggan $pelanggan, ?string $oldNamaPerusahaan = null): void
    {
        $oldNama = trim((string) $oldNamaPerusahaan);
        $newNama = trim((string) $pelanggan->nama_perusahaan);

        // 1. Sinkronkan metadata klien_aktif pada Unit jika nama perusahaan berubah (tanpa menambahkan nama PT ke nama_unit)
        if ($oldNama !== '' && $newNama !== '' && $oldNama !== $newNama) {
            $rentedUnits = Unit::where('klien_aktif', 'like', '%' . $oldNama . '%')
                ->orWhere('nama_unit', 'like', '% - ' . $oldNama . '%')
                ->get();
            foreach ($rentedUnits as $ru) {
                $ru->tandaiDipinjamMitra($newNama, null, null, $oldNama);
            }
        }

        // 2. Sinkronkan id_user & kontak PIC ke KontrakSewa dan RentalRequest milik pelanggan ini
        $kontrakUpdates = [
            'pic_lapangan' => $pelanggan->pic_nama,
            'kontak_pic'   => $pelanggan->pic_telepon,
        ];
        if ($pelanggan->id_user) {
            $kontrakUpdates['id_user'] = $pelanggan->id_user;
            RentalRequest::where('id_pelanggan', $pelanggan->id_pelanggan)
                ->update(['id_user' => $pelanggan->id_user]);
        }
        KontrakSewa::where('id_pelanggan', $pelanggan->id_pelanggan)->update($kontrakUpdates);

        // 3. Jika status pelanggan diubah menjadi Tidak Aktif (Suspend), putuskan sesi login aktifnya segera
        if (strtolower((string) $pelanggan->status_aktif) !== 'aktif' && $pelanggan->id_user) {
            $hasAnyActivePelanggan = Pelanggan::where('id_user', $pelanggan->id_user)
                ->where('status_aktif', 'Aktif')
                ->exists();
            if (!$hasAnyActivePelanggan) {
                self::invalidateUserSessions((int) $pelanggan->id_user);
            }
        }
    }

    /**
     * Memastikan user Pelanggan yang baru terdaftar memiliki entitas Pelanggan bersih dan terisolasi.
     */
    public static function createFreshPelangganForUser(User $user): Pelanggan
    {
        return Pelanggan::create([
            'id_user'         => $user->id_user,
            'nama_perusahaan' => $user->nama,
            'pic_nama'        => $user->nama,
            'pic_jabatan'     => 'PIC Perusahaan',
            'pic_telepon'     => '-',
            'pic_email'       => $user->email,
            'alamat_kantor'   => null,
            'npwp'            => null,
            'status_aktif'    => 'Aktif',
            'catatan'         => 'Terdaftar mandiri melalui Portal Klien',
        ]);
    }

    /**
     * Melepaskan metadata mitra yang dihapus dari unit secara aman (tidak merusak sewa mitra lain jika stok dibagi).
     */
    protected static function releaseUnitFromDeletedMitra(Unit $unit, string $deletedMitraName): void
    {
        $unit->refresh();
        $remainingRenters = $unit->getActiveRenterNames($deletedMitraName);

        if (!empty($remainingRenters)) {
            $unit->lepaskanDariMitra($deletedMitraName);
            return;
        }

        // Tidak ada mitra lain yang aktif menyewa unit ini: kembalikan seluruh sisa stok_disewa & bersihkan metadata
        if ((int) $unit->stok_disewa > 0) {
            $restored = (int) $unit->stok + (int) $unit->stok_disewa;
            $unit->stok = ((int) $unit->stok_total > 0) ? min((int) $unit->stok_total, $restored) : $restored;
            $unit->stok_disewa = 0;
        }
        $unit->lepaskanDariMitra($deletedMitraName);
    }

    /**
     * Memutus semua sesi login aktif milik user (baik driver database maupun driver file).
     */
    public static function invalidateUserSessions(int $userId): void
    {
        // 1. Driver database
        try {
            DB::table('sessions')->where('user_id', $userId)->delete();
        } catch (\Throwable $e) {
        }

        // 2. Driver file (storage/framework/sessions)
        try {
            $sessionDir = config('session.files', storage_path('framework/sessions'));
            if (is_dir($sessionDir)) {
                $files = @scandir($sessionDir) ?: [];
                $intPattern = '/login_web_[a-f0-9]+";i:' . $userId . ';/';
                $strPattern = '/login_web_[a-f0-9]+";s:\d+:"' . $userId . '";/';

                foreach ($files as $file) {
                    if ($file === '.' || $file === '..' || str_starts_with($file, '.')) {
                        continue;
                    }
                    $fullPath = $sessionDir . DIRECTORY_SEPARATOR . $file;
                    if (!is_file($fullPath)) {
                        continue;
                    }
                    $content = @file_get_contents($fullPath);
                    if ($content !== false && (preg_match($intPattern, $content) || preg_match($strPattern, $content))) {
                        @unlink($fullPath);
                    }
                }
            }
        } catch (\Throwable $e) {
        }

        // 3. Reset remember_token agar cookie "Remember Me" juga langsung tidak berlaku
        try {
            DB::table('users')->where('id_user', $userId)->update(['remember_token' => null]);
        } catch (\Throwable $e) {
        }
    }

    /**
     * Menghapus OTP & token reset password untuk daftar email tertentu.
     */
    protected static function purgeAuthTokensByEmails(array $emails): void
    {
        $cleanEmails = array_values(array_unique(array_filter(array_map(fn ($e) => strtolower(trim((string) $e)), $emails))));
        if (empty($cleanEmails)) {
            return;
        }

        try {
            DB::table('password_otp_codes')->whereIn(DB::raw('LOWER(email)'), $cleanEmails)->delete();
        } catch (\Throwable $e) {
        }

        try {
            DB::table('password_reset_tokens')->whereIn(DB::raw('LOWER(email)'), $cleanEmails)->delete();
        } catch (\Throwable $e) {
        }
    }

    /**
     * Menghapus file dari storage publik secara aman jika ada.
     */
    protected static function deletePublicFile(?string $path): void
    {
        if (empty($path) || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return;
        }
        try {
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        } catch (\Throwable $e) {
        }
    }
}
