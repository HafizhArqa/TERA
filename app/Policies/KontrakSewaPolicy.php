<?php

namespace App\Policies;

use App\Models\KontrakSewa;
use App\Models\User;
use App\Services\ClientPortalService;

class KontrakSewaPolicy
{
    public function __construct(
        private readonly ClientPortalService $clientPortalService
    ) {}

    public function view(User $user, KontrakSewa $kontrak): bool
    {
        if (strtolower((string) $user->role) === 'admin') {
            return true;
        }

        $pelIds = $this->clientPortalService->getRelevantPelangganIds();

        return in_array((int) $kontrak->id_pelanggan, $pelIds, true);
    }

    public function update(User $user, KontrakSewa $kontrak): bool
    {
        return strtolower((string) $user->role) === 'admin';
    }

    public function delete(User $user, KontrakSewa $kontrak): bool
    {
        return strtolower((string) $user->role) === 'admin';
    }
}

