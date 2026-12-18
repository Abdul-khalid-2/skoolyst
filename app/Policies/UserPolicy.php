<?php

namespace App\Policies;

use App\Models\User;

// [SK-SEC-011 | 2026-12-18] super-admin sab; school-admin sirf apne school ke users (super-admin ko chhoo nahi sakta); school_id null wala school-admin kuch nahi
class UserPolicy
{
    /**
     * [SK-SEC-011 | 2026-12-18] School-admin sirf ye roles de sakta hai (super-admin kabhi nahi).
     */
    public const SCHOOL_ADMIN_ASSIGNABLE_ROLES = ['school-admin', 'school-user'];

    public function before(User $user): ?bool
    {
        return $user->hasRole('super-admin') ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return $this->isSchoolAdminWithSchool($user);
    }

    public function create(User $user): bool
    {
        return $this->isSchoolAdminWithSchool($user);
    }

    public function view(User $user, User $target): bool
    {
        return $this->managesUser($user, $target);
    }

    public function update(User $user, User $target): bool
    {
        return $this->managesUser($user, $target);
    }

    public function delete(User $user, User $target): bool
    {
        return $this->managesUser($user, $target);
    }

    private function isSchoolAdminWithSchool(User $user): bool
    {
        return $user->hasRole('school-admin') && $user->school_id !== null;
    }

    private function managesUser(User $user, User $target): bool
    {
        return $this->isSchoolAdminWithSchool($user)
            && (int) $user->school_id === (int) $target->school_id
            && ! $target->hasRole('super-admin');
    }
}
