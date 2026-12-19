<?php

namespace App\Policies;

use App\Models\ContactInquiry;
use App\Models\User;

// [SK-SEC-015 | 2026-12-19] Contact inquiry: super-admin sab; school-admin sirf apne school ki; school_id null wale ko kuch nahi
class ContactInquiryPolicy
{
    public function before(User $user): ?bool
    {
        return $user->hasRole('super-admin') ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return $user->hasRole('school-admin') && $user->school_id !== null;
    }

    public function view(User $user, ContactInquiry $inquiry): bool
    {
        return $this->ownsInquiry($user, $inquiry);
    }

    // updateStatus, assign aur markAsRead ke liye
    public function update(User $user, ContactInquiry $inquiry): bool
    {
        return $this->ownsInquiry($user, $inquiry);
    }

    private function ownsInquiry(User $user, ContactInquiry $inquiry): bool
    {
        return $user->hasRole('school-admin')
            && $user->school_id !== null
            && (int) $user->school_id === (int) $inquiry->school_id;
    }
}
