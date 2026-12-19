<?php

namespace App\Policies;

use App\Models\Page;
use App\Models\User;

// [SK-SEC-014 | 2026-12-19] Advertisement page: super-admin sab; school-admin sirf apne school ki; school_id null wale ko kuch nahi
class PagePolicy
{
    public function before(User $user): ?bool
    {
        return $user->hasRole('super-admin') ? true : null;
    }

    public function view(User $user, Page $page): bool
    {
        return $this->ownsPage($user, $page);
    }

    public function update(User $user, Page $page): bool
    {
        return $this->ownsPage($user, $page);
    }

    public function delete(User $user, Page $page): bool
    {
        return $this->ownsPage($user, $page);
    }

    private function ownsPage(User $user, Page $page): bool
    {
        return $user->hasRole('school-admin')
            && $user->school_id !== null
            && (int) $user->school_id === (int) $page->school_id;
    }
}
