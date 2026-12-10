<?php

namespace App\Policies;

use App\Models\Trip;
use App\Models\User;
use Illuminate\Support\Carbon;

class TripPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'driver' && $user->driverProfile?->status === 'approved';
    }

    public function view(User $user, Trip $trip): bool
    {
        return $user->id === $trip->driver_id;
    }

    public function create(User $user): bool
    {
        return $user->role === 'driver' && $user->driverProfile?->status === 'approved';
    }

    public function update(User $user, Trip $trip, array $changes = []): bool
    {
        if (! $this->ownsEditableTrip($user, $trip)) {
            return false;
        }

        if ($changes === [] || ! $trip->hasActiveBookings()) {
            return true;
        }

        foreach ([
            'origin_city_id',
            'destination_city_id',
            'driver_lat',
            'driver_lng',
            'driver_address',
            'open_at',
            'price_per_seat',
            'total_seats',
        ] as $field) {
            if (
                array_key_exists($field, $changes)
                && $this->normalize($field, $changes[$field]) !== $this->normalize($field, $trip->{$field})
            ) {
                return false;
            }
        }

        return true;
    }

    public function cancel(User $user, Trip $trip): bool
    {
        return $this->ownsEditableTrip($user, $trip);
    }

    public function start(User $user, Trip $trip): bool
    {
        return $user->role === 'driver'
            && $user->driverProfile?->status === 'approved'
            && ! $user->is_suspended
            && $user->id === $trip->driver_id
            && in_array($trip->status, ['open', 'full'], true);
    }

    public function complete(User $user, Trip $trip): bool
    {
        return $user->role === 'driver'
            && $user->driverProfile?->status === 'approved'
            && ! $user->is_suspended
            && $user->id === $trip->driver_id
            && $trip->status === 'ongoing';
    }

    public function toggleAutoAccept(User $user): bool
    {
        return $user->role === 'driver' && $user->driverProfile?->status === 'approved';
    }

    private function ownsEditableTrip(User $user, Trip $trip): bool
    {
        return $user->id === $trip->driver_id && in_array($trip->status, ['open', 'full'], true);
    }

    private function normalize(string $field, mixed $value): mixed
    {
        return match ($field) {
            'origin_city_id', 'destination_city_id', 'total_seats' => (int) $value,
            'open_at' => Carbon::parse($value, config('app.display_timezone'))->utc()->format('Y-m-d H:i:s'),
            'driver_lat', 'driver_lng' => $value === null ? null : round((float) $value, 7),
            'driver_address' => $value === null ? null : trim((string) $value),
            'price_per_seat' => number_format((float) $value, 2, '.', ''),
            default => $value,
        };
    }
}
