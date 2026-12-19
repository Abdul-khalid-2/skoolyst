<?php

namespace App\Policies;

use App\Models\SchoolImageGallery;
use App\Models\User;

// [SK-SEC-013 | 2026-12-19] Gallery image: super-admin sab; school-admin sirf apne school ki; school_id null wale ko kuch nahi
class SchoolImageGalleryPolicy
{
    public function before(User $user): ?bool
    {
        return $user->hasRole('super-admin') ? true : null;
    }

    public function view(User $user, SchoolImageGallery $schoolImageGallery): bool
    {
        return $this->ownsImage($user, $schoolImageGallery);
    }

    public function update(User $user, SchoolImageGallery $schoolImageGallery): bool
    {
        return $this->ownsImage($user, $schoolImageGallery);
    }

    public function delete(User $user, SchoolImageGallery $schoolImageGallery): bool
    {
        return $this->ownsImage($user, $schoolImageGallery);
    }

    private function ownsImage(User $user, SchoolImageGallery $image): bool
    {
        return $user->hasRole('school-admin')
            && $user->school_id !== null
            && (int) $user->school_id === (int) $image->school_id;
    }
}
