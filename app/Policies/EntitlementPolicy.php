<?php

namespace App\Policies;

use App\Models\EventEntitlement;
use App\Models\User;

class EntitlementPolicy
{
    public function manage(User $user, EventEntitlement $entitlement): bool
    {
        return $user->role === 'admin';
    }

    public function suspend(User $user, EventEntitlement $entitlement): bool
    {
        return $user->role === 'admin';
    }

    public function reactivate(User $user, EventEntitlement $entitlement): bool
    {
        return $user->role === 'admin';
    }

    public function extend(User $user, EventEntitlement $entitlement): bool
    {
        return $user->role === 'admin';
    }

    public function changePlan(User $user, EventEntitlement $entitlement): bool
    {
        return $user->role === 'admin';
    }

    /** Owner event boleh MELIHAT dan MENGAJUKAN (transaksi pending, admin yang konfirmasi). */
    public function view(User $user, EventEntitlement $entitlement): bool
    {
        return $user->role === 'admin' || $entitlement->event?->organizer_id === $user->organizer?->id;
    }

    public function request(User $user, EventEntitlement $entitlement): bool
    {
        return $entitlement->event?->organizer_id === $user->organizer?->id;
    }
}
