<?php

namespace App\Policies;

use App\Models\RentalRequest;
use App\Models\User;
use App\Services\ClientPortalService;

class RentalRequestPolicy
{
    public function __construct(
        private readonly ClientPortalService $clientPortalService
    ) {}

    public function view(User $user, RentalRequest $rentalRequest): bool
    {
        if (strtolower((string) $user->role) === 'admin') {
            return true;
        }

        return $this->clientPortalService->ownsRentalRequest($rentalRequest);
    }

    public function update(User $user, RentalRequest $rentalRequest): bool
    {
        return strtolower((string) $user->role) === 'admin';
    }

    public function delete(User $user, RentalRequest $rentalRequest): bool
    {
        return strtolower((string) $user->role) === 'admin';
    }
}

