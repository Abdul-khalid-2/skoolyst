<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;

// [SK-SEC-007 | 2026-12-17] super-admin sab; school-admin sirf apne school ke events
class EventPolicy
{
    public function before(User $user): ?bool
    {
        return $user->hasRole('super-admin') ? true : null;
    }

    public function view(User $user, Event $event): bool
    {
        return $this->ownsEvent($user, $event);
    }

    public function update(User $user, Event $event): bool
    {
        return $this->ownsEvent($user, $event);
    }

    public function delete(User $user, Event $event): bool
    {
        return $this->ownsEvent($user, $event);
    }

    private function ownsEvent(User $user, Event $event): bool
    {
        return $user->hasRole('school-admin')
            && $user->school_id !== null
            && (int) $user->school_id === (int) $event->school_id;
    }
}
