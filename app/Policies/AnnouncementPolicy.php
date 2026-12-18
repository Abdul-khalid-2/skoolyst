<?php

namespace App\Policies;

use App\Models\Announcement;
use App\Models\User;

// [SK-SEC-009 | 2026-12-17] super-admin sab; school-admin sirf apne school ke announcements
class AnnouncementPolicy
{
    public function before(User $user): ?bool
    {
        return $user->hasRole('super-admin') ? true : null;
    }

    public function view(User $user, Announcement $announcement): bool
    {
        return $this->ownsAnnouncement($user, $announcement);
    }

    public function update(User $user, Announcement $announcement): bool
    {
        return $this->ownsAnnouncement($user, $announcement);
    }

    public function delete(User $user, Announcement $announcement): bool
    {
        return $this->ownsAnnouncement($user, $announcement);
    }

    private function ownsAnnouncement(User $user, Announcement $announcement): bool
    {
        return $user->hasRole('school-admin')
            && $user->school_id !== null
            && (int) $user->school_id === (int) $announcement->school_id;
    }
}
