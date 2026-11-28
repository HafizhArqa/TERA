<?php

namespace App\Http\Controllers;

use App\Models\KontrakAddendum;
use App\Models\PembayaranDetail;
use App\Models\ProyekDokumen;
use App\Models\ProyekPenawaran;
use App\Services\ClientPortalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PrivateFileController extends Controller
{
    public function __construct(
        private readonly ClientPortalService $clientPortalService
    ) {}

    /**
     * Melayani berkas B2B sensitif (penawaran, adendum, bukti transfer/mutasi, repository dokumen)
     * hanya kepada pengguna terautentikasi dengan verifikasi hak akses & kepemilikan ketat.
     */
    public function show(Request $request, string $type, int $id, ?string $field = null)
    {
        $user = $request->user();
        if (!$user) {
            abort(403);
        }

        $isAdmin = strtolower((string) $user->role) === 'admin';
        $pelIds  = $isAdmin ? [] : $this->clientPortalService->getRelevantPelangganIds();

        $path = null;
        $downloadName = null;

        switch ($type) {
            case 'penawaran':
                $penawaran = ProyekPenawaran::with('rentalRequest')->findOrFail($id);
                if (!$isAdmin) {
                    if (!$penawaran->rentalRequest || !$this->clientPortalService->ownsRentalRequest($penawaran->rentalRequest)) {
                        abort(403, 'Anda tidak memiliki akses ke dokumen penawaran ini.');
                    }
                }
                $allowedFields = ['file_penawaran', 'file_penawaran_resmi', 'file_hasil_lelang'];
                $targetField = in_array($field, $allowedFields, true) ? $field : 'file_penawaran';
                $path = $penawaran->{$targetField};
                break;

            case 'addendum':
                $addendum = KontrakAddendum::with(['request', 'kontrak'])->findOrFail($id);
                if (!$isAdmin) {
                    $ownsByReq = $addendum->request && $this->clientPortalService->ownsRentalRequest($addendum->request);
                    $ownsByKon = $addendum->kontrak && in_array((int) $addendum->kontrak->id_pelanggan, $pelIds, true);
                    if (!$ownsByReq && !$ownsByKon) {
                        abort(403, 'Anda tidak memiliki akses ke dokumen adendum ini.');
                    }
                }
                $path = $addendum->file_dokumen;
                break;

            case 'pembayaran':
                $detail = PembayaranDetail::with(['pembayaran.kontrakSewa', 'pembayaran.rentalRequest'])->findOrFail($id);
                if (!$isAdmin) {
                    $inv = $detail->pembayaran;
                    $owns = false;
                    if ($inv) {
                        if ($inv->kontrakSewa && in_array((int) $inv->kontrakSewa->id_pelanggan, $pelIds, true)) {
                            $owns = true;
                        } elseif ($inv->rentalRequest && $this->clientPortalService->ownsRentalRequest($inv->rentalRequest)) {
                            $owns = true;
                        }
                    }
                    if (!$owns) {
                        abort(403, 'Anda tidak memiliki akses ke bukti pembayaran ini.');
                    }
                }
                $allowedFields = ['file_bukti_transfer', 'file_bukti_mutasi'];
                $targetField = in_array($field, $allowedFields, true) ? $field : 'file_bukti_transfer';
                $path = $detail->{$targetField};
                break;

            case 'dokumen':
                $dok = ProyekDokumen::with(['rentalRequest', 'kontrakSewa'])->findOrFail($id);
                if (!$isAdmin) {
                    $ownsByReq = $dok->rentalRequest && $this->clientPortalService->ownsRentalRequest($dok->rentalRequest);
                    $ownsByKon = $dok->kontrakSewa && in_array((int) $dok->kontrakSewa->id_pelanggan, $pelIds, true);
                    if (!$ownsByReq && !$ownsByKon) {
                        abort(403, 'Anda tidak memiliki akses ke dokumen proyek ini.');
                    }
                }
                $path = $dok->path_file;
                $downloadName = $dok->nama_file;
                break;

            default:
                abort(404);
        }

        if (empty($path) || str_contains($path, '..') || str_contains($path, "\0")) {
            abort(404, 'Berkas tidak ditemukan.');
        }

        // Prioritaskan disk private ('local'), fallback ke disk 'public' untuk berkas lama sebelum migrasi
        $disk = null;
        if (Storage::disk('local')->exists($path)) {
            $disk = 'local';
        } elseif (Storage::disk('public')->exists($path)) {
            $disk = 'public';
        }

        if (!$disk) {
            abort(404, 'Berkas tidak ditemukan di penyimpanan server.');
        }

        $rawName  = $downloadName ?: basename($path);
        $safeName = preg_replace('/[\r\n"\\\\\/]+/', '_', basename($rawName)) ?: 'dokumen-tera';
        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control'          => 'private, no-store, max-age=0',
        ];

        if ($request->boolean('download')) {
            return Storage::disk($disk)->download($path, $safeName, $headers);
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        // Hanya tampilkan inline untuk PDF dan gambar raster aman; selain itu paksa unduh (mencegah XSS)
        if (in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp'], true)) {
            return response()->file(Storage::disk($disk)->path($path), array_merge($headers, [
                'Content-Disposition' => 'inline; filename="' . addslashes($safeName) . '"',
            ]));
        }

        return Storage::disk($disk)->download($path, $safeName, $headers);
    }
}

