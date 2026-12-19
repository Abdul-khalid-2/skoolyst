<?php

namespace App\Policies;

use App\Models\School;
use App\Models\User;

// [SK-SEC-005 | 2026-12-17] School ki ijazat: super-admin sab, school-admin sirf apna school dekhe/badle
class SchoolPolicy
{
    public function before(User $user): ?bool
    {
        return $user->hasRole('super-admin') ? true : null;
    }

    public function view(User $user, School $school): bool
    {
        return $this->ownsSchool($user, $school);
    }

    public function update(User $user, School $school): bool
    {
        return $this->ownsSchool($user, $school);
    }

    // Dashboard se naya school banana/delete karna sirf super-admin (before() se)
    public function create(User $user): bool
    {
        return false;
    }

    public function delete(User $user, School $school): bool
    {
        return false;
    }

    private function ownsSchool(User $user, School $school): bool
    {
        return $user->hasRole('school-admin')
            && $user->school_id !== null
            && (int) $user->school_id === (int) $school->id;
    }
}
