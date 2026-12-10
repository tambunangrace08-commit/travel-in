<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\Trip;
use App\Models\User;

class BookingPolicy
{
    public function create(User $user, Trip $trip): bool
    {
        return $user->role === 'passenger'
            && ! $user->is_suspended
            && $user->id !== $trip->driver_id;
    }

    public function respond(User $user, Booking $booking, ?Trip $trip = null): bool
    {
        $driverId = $trip?->driver_id ?? $booking->trip()->value('driver_id');

        return $user->role === 'driver'
            && ! $user->is_suspended
            && $user->driverProfile?->status === 'approved'
            && $user->id === $driverId;
    }

    public function cancel(User $user, Booking $booking): bool
    {
        return $user->role === 'passenger'
            && ! $user->is_suspended
            && $user->id === $booking->passenger_id;
    }

    public function advanceJourney(User $user, Booking $booking, ?Trip $trip = null): bool
    {
        $driverId = $trip?->driver_id ?? $booking->trip()->value('driver_id');

        return $user->role === 'driver'
            && ! $user->is_suspended
            && $user->driverProfile?->status === 'approved'
            && $user->id === $driverId;
    }

    public function viewJourneyStatus(User $user, Booking $booking): bool
    {
        return $user->role === 'passenger'
            && ! $user->is_suspended
            && $user->id === $booking->passenger_id;
    }

    public function viewContact(User $user, Booking $booking, ?Trip $trip = null): bool
    {
        if ($booking->status !== 'accepted' || $user->is_suspended) {
            return false;
        }

        $driverId = $trip?->driver_id ?? $booking->trip()->value('driver_id');

        return ($user->role === 'passenger' && $user->id === $booking->passenger_id)
            || (
                $user->role === 'driver'
                && $user->driverProfile?->status === 'approved'
                && $user->id === $driverId
            );
    }
}
