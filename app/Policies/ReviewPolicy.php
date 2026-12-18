<?php

namespace App\Policies;

use App\Models\Review;
use App\Models\User;

// [SK-SEC-010 | 2026-12-17] super-admin sab; school-admin sirf apne school ki reviews
class ReviewPolicy
{
    public function before(User $user): ?bool
    {
        return $user->hasRole('super-admin') ? true : null;
    }

    public function view(User $user, Review $review): bool
    {
        return $this->ownsReview($user, $review);
    }

    public function update(User $user, Review $review): bool
    {
        return $this->ownsReview($user, $review);
    }

    public function delete(User $user, Review $review): bool
    {
        return $this->ownsReview($user, $review);
    }

    private function ownsReview(User $user, Review $review): bool
    {
        return $user->hasRole('school-admin')
            && $user->school_id !== null
            && (int) $user->school_id === (int) $review->school_id;
    }
}
