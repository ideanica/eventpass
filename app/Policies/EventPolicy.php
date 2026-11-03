<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    /** Pembuatan event = provisioning admin (finalisasi prompt.txt). */
    public function create(User $user): bool
    {
        return $user->role === 'admin';
    }

    public function view(User $user, Event $event): bool
    {
        return $user->role === 'admin' || $event->organizer_id === $user->organizer?->id;
    }

    /** Owner boleh update dengan whitelist field (MemberEventUpdateRequest); admin bebas. */
    public function update(User $user, Event $event): bool
    {
        return $user->role === 'admin' || $event->organizer_id === $user->organizer?->id;
    }

    /** Penghapusan event = hak admin saja. */
    public function delete(User $user, Event $event): bool
    {
        return $user->role === 'admin';
    }

    public function manageEntitlement(User $user, Event $event): bool
    {
        return $user->role === 'admin';
    }
}
