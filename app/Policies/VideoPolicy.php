<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Video;

// [SK-SEC-012 | 2026-12-18] super-admin sab; school-admin sirf apne school ki videos (apni upload ki hui bhi doosre school ki nahi); school_id null wale ko kuch nahi
class VideoPolicy
{
    public function before(User $user): ?bool
    {
        return $user->hasRole('super-admin') ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return $this->hasSchool($user);
    }

    public function create(User $user): bool
    {
        return $this->hasSchool($user);
    }

    public function view(User $user, Video $video): bool
    {
        return $this->ownsVideo($user, $video);
    }

    public function update(User $user, Video $video): bool
    {
        return $this->ownsVideo($user, $video);
    }

    public function delete(User $user, Video $video): bool
    {
        return $this->ownsVideo($user, $video);
    }

    // is_featured: sirf super-admin (before() se true), baqi sab false
    public function feature(User $user): bool
    {
        return false;
    }

    private function hasSchool(User $user): bool
    {
        return $user->hasRole('school-admin') && $user->school_id !== null;
    }

    private function ownsVideo(User $user, Video $video): bool
    {
        return $this->hasSchool($user)
            && $video->school_id !== null
            && (int) $user->school_id === (int) $video->school_id;
    }
}
