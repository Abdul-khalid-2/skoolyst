<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VideoCategory;

// [SK-SEC-012 | 2026-12-18] VideoCategory global hai (school_id nahi): sirf super-admin, bulk/sort samet
class VideoCategoryPolicy
{
    public function before(User $user): ?bool
    {
        return $user->hasRole('super-admin') ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return false;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, VideoCategory $videoCategory): bool
    {
        return false;
    }

    public function delete(User $user, VideoCategory $videoCategory): bool
    {
        return false;
    }

    // bulkAction aur updateSortOrder ke liye
    public function manage(User $user): bool
    {
        return false;
    }
}
