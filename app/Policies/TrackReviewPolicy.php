<?php

namespace App\Policies;

use App\Models\TrackReview;
use App\Models\User;

class TrackReviewPolicy
{
    public function delete(User $user, TrackReview $review): bool
    {
        return $review->user_id === $user->id;
    }
}
