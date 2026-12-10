<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\Review;
use App\Models\User;

class ReviewPolicy
{
    public function create(User $user, Booking $booking): bool
    {
        return $user->role === 'passenger'
            && ! $user->is_suspended
            && $user->id === $booking->passenger_id;
    }

    public function manageVisibility(User $user, Review $review): bool
    {
        return $user->role === 'admin' && ! $user->is_suspended;
    }
}
