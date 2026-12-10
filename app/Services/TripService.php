<?php

namespace App\Services;

use App\Enums\StatusPerjalanan;
use App\Models\Booking;
use App\Models\DriverProfile;
use App\Models\Trip;
use App\Models\User;
use App\Notifications\TripCancelledNotification;
use App\Notifications\BookingRejectedNotification;
use App\Notifications\TripCompletedNotification;
use App\Notifications\TripStartedNotification;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class TripService
{
    private const LOCKED_FIELDS = [
        'origin_city_id' => 'Kota asal',
        'destination_city_id' => 'Kota tujuan',
        'driver_lat' => 'Lokasi penjemputan latitude',
        'driver_lng' => 'Lokasi penjemputan longitude',
        'driver_address' => 'Alamat lokasi penjemputan',
        'open_at' => 'Waktu mulai menerima penumpang',
        'price_per_seat' => 'Harga per kursi',
        'total_seats' => 'Jumlah kursi',
    ];

    public function dashboardTrips(User $driver): array
    {
        $query = Trip::query()
            ->with(['originCity', 'destinationCity'])
            ->withCount([
                'bookings as accepted_bookings_count' => fn ($query) => $query->where('status', 'accepted'),
                'bookings as pending_bookings_count' => fn ($query) => $query->where('status', 'pending'),
                'bookings as undelivered_bookings_count' => fn ($query) => $query
                    ->whereIn('status', ['accepted', 'completed'])
                    ->where('journey_status', '!=', 'sudah_diantar'),
            ])
            ->where('driver_id', $driver->id);

        return [
            'activeTrips' => (clone $query)
                ->whereIn('status', ['open', 'full', 'ongoing'])
                ->orderByDesc('open_at')
                ->paginate(8, ['*'], 'active_page')
                ->withQueryString(),
            'pastTrips' => (clone $query)
                ->whereIn('status', ['completed', 'cancelled'])
                ->orderByDesc('open_at')
                ->paginate(8, ['*'], 'history_page')
                ->withQueryString(),
        ];
    }

    public function create(User $driver, array $data): Trip
    {
        Gate::authorize('create', Trip::class);
        $this->assertCapacity($driver->driverProfile, (int) $data['total_seats']);
        $this->assertDifferentCities((int) $data['origin_city_id'], (int) $data['destination_city_id']);
        $this->assertMinimumPrice($data['price_per_seat']);

        $openAt = $this->parseOpenAt($data['open_at']);
        $this->assertValidOpenAt($openAt);

        return DB::transaction(function () use ($driver, $data, $openAt): Trip {
            User::query()->lockForUpdate()->findOrFail($driver->id);
            $this->assertNoActiveTrip($driver->id);

            return $driver->trips()->create([
                'origin_city_id' => $data['origin_city_id'],
                'destination_city_id' => $data['destination_city_id'],
                'driver_lat' => $data['driver_lat'],
                'driver_lng' => $data['driver_lng'],
                'driver_address' => $data['driver_address'] ?? null,
                'departure_date' => $openAt->copy()->timezone(config('app.display_timezone'))->toDateString(),
                'open_at' => $openAt,
                'price_per_seat' => $data['price_per_seat'],
                'total_seats' => $data['total_seats'],
                'available_seats' => $data['total_seats'],
                'notes' => $data['notes'] ?? null,
                'status' => 'open',
            ]);
        });
    }

    public function update(User $driver, Trip $trip, array $data): Trip
    {
        Gate::authorize('update', $trip);

        return DB::transaction(function () use ($driver, $trip, $data): Trip {
            $trip = Trip::query()->lockForUpdate()->findOrFail($trip->id);
            Gate::authorize('update', $trip);

            if ($trip->driver_id !== $driver->id) {
                abort(403);
            }

            User::query()->lockForUpdate()->findOrFail($driver->id);

            $changes = Arr::only($data, [
                'origin_city_id',
                'destination_city_id',
                'driver_lat',
                'driver_lng',
                'driver_address',
                'open_at',
                'price_per_seat',
                'total_seats',
                'notes',
            ]);

            if ($trip->hasActiveBookings()) {
                $changedFields = $this->changedLockedFields($trip, $changes);

                if ($changedFields !== []) {
                    $errors = [];

                    foreach ($changedFields as $field) {
                        $errors[$field] = self::LOCKED_FIELDS[$field].' dikunci karena sudah ada penumpang yang memesan.';
                    }

                    throw ValidationException::withMessages($errors);
                }
            }

            Gate::authorize('update', [$trip, $changes]);

            $originCityId = (int) ($changes['origin_city_id'] ?? $trip->origin_city_id);
            $destinationCityId = (int) ($changes['destination_city_id'] ?? $trip->destination_city_id);
            $this->assertDifferentCities($originCityId, $destinationCityId);

            if (array_key_exists('price_per_seat', $changes)) {
                $this->assertMinimumPrice($changes['price_per_seat']);
            }

            if (array_key_exists('total_seats', $changes)) {
                $this->assertCapacity($driver->driverProfile, (int) $changes['total_seats']);
            }

            if (array_key_exists('open_at', $changes)) {
                $openAt = $this->parseOpenAt($changes['open_at']);

                if ($openAt->format('Y-m-d H:i') !== $trip->open_at->format('Y-m-d H:i')) {
                    $this->assertValidOpenAt($openAt);
                }

                $changes['open_at'] = $openAt;
                $changes['departure_date'] = $openAt->copy()->timezone(config('app.display_timezone'))->toDateString();
            }

            if (
                array_key_exists('total_seats', $changes)
                && (int) $changes['total_seats'] !== $trip->total_seats
            ) {
                $changes['available_seats'] = (int) $changes['total_seats'];
            }

            $trip->fill($changes)->save();

            return $trip;
        });
    }

    public function cancel(User $driver, Trip $trip): void
    {
        Gate::forUser($driver)->authorize('cancel', $trip);

        $passengerIds = DB::transaction(function () use ($driver, $trip): array {
            $trip = Trip::query()->lockForUpdate()->findOrFail($trip->id);
            Gate::forUser($driver)->authorize('cancel', $trip);

            if ($trip->driver_id !== $driver->id) {
                abort(403);
            }

            $activeBookings = Booking::query()
                ->where('trip_id', $trip->id)
                ->whereIn('status', ['pending', 'accepted'])
                ->lockForUpdate()
                ->get();

            foreach ($activeBookings as $booking) {
                $booking->update([
                    'status' => 'cancelled',
                    'responded_at' => now(),
                ]);
            }

            $trip->update([
                'status' => 'cancelled',
                'available_seats' => $trip->total_seats,
            ]);

            return $activeBookings->pluck('passenger_id')->unique()->values()->all();
        });

        foreach ($passengerIds as $passengerId) {
            User::query()->findOrFail($passengerId)
                ->notify(new TripCancelledNotification($trip->id));
        }
    }

    public function start(User $driver, Trip $trip): void
    {
        $result = DB::transaction(function () use ($driver, $trip): array {
            $lockedTrip = Trip::query()->lockForUpdate()->findOrFail($trip->id);
            Gate::forUser($driver)->authorize('start', $lockedTrip);

            if ($lockedTrip->open_at->isFuture()) {
                throw ValidationException::withMessages([
                    'trip' => 'Perjalanan belum dibuka untuk menerima penumpang.',
                ]);
            }

            $bookings = Booking::query()
                ->where('trip_id', $lockedTrip->id)
                ->whereIn('status', ['pending', 'accepted'])
                ->lockForUpdate()
                ->get();
            $pending = $bookings->where('status', 'pending');
            $accepted = $bookings->where('status', 'accepted');

            if ($accepted->isEmpty()) {
                throw ValidationException::withMessages([
                    'trip' => 'Belum ada penumpang yang diterima.',
                ]);
            }

            foreach ($accepted as $booking) {
                if (! in_array($booking->journey_status, [
                    StatusPerjalanan::MenungguDriver,
                    StatusPerjalanan::DriverMenujuLokasi,
                ], true)) {
                    throw ValidationException::withMessages([
                        'trip' => 'Status perjalanan penumpang tidak sesuai untuk memulai perjalanan.',
                    ]);
                }

                if ($booking->journey_status === StatusPerjalanan::MenungguDriver) {
                    $booking->update([
                        'journey_status' => 'driver_menuju_lokasi',
                        'driver_menuju_lokasi_at' => now(),
                    ]);
                } elseif ($booking->driver_menuju_lokasi_at === null) {
                    $booking->update(['driver_menuju_lokasi_at' => now()]);
                }
            }

            foreach ($pending as $booking) {
                $booking->update([
                    'status' => 'rejected',
                    'responded_at' => now(),
                    'rejection_reason' => 'Perjalanan sudah dimulai',
                ]);
            }

            $releasedSeats = (int) $pending->sum('seats');
            $lockedTrip->update([
                'status' => 'ongoing',
                'available_seats' => min(
                    $lockedTrip->total_seats,
                    $lockedTrip->available_seats + $releasedSeats,
                ),
            ]);

            return [
                'trip_id' => $lockedTrip->id,
                'pending' => $pending->map(fn (Booking $booking): array => [
                    'passenger_id' => $booking->passenger_id,
                    'booking_id' => $booking->id,
                ])->all(),
                'accepted' => $accepted->map(fn (Booking $booking): array => [
                    'passenger_id' => $booking->passenger_id,
                    'booking_id' => $booking->id,
                ])->all(),
            ];
        });

        foreach ($result['pending'] as $booking) {
            User::query()->findOrFail($booking['passenger_id'])->notify(
                new BookingRejectedNotification(
                    $booking['booking_id'],
                    $result['trip_id'],
                    'Perjalanan sudah dimulai',
                ),
            );
        }

        foreach (collect($result['accepted'])->unique('passenger_id') as $booking) {
            User::query()->findOrFail($booking['passenger_id'])
                ->notify(new TripStartedNotification($result['trip_id']));
        }
    }

    public function complete(User $driver, Trip $trip): void
    {
        $completedBookings = DB::transaction(function () use ($driver, $trip): array {
            $lockedTrip = Trip::query()->lockForUpdate()->findOrFail($trip->id);
            Gate::forUser($driver)->authorize('complete', $lockedTrip);

            $bookings = Booking::query()
                ->where('trip_id', $lockedTrip->id)
                ->whereIn('status', ['accepted', 'completed'])
                ->lockForUpdate()
                ->get();
            $bookings->each(fn (Booking $booking) => $booking->setRelation('trip', $lockedTrip));

            if ($bookings->contains(fn (Booking $booking): bool => $booking->journey_status?->value !== 'sudah_diantar')) {
                throw ValidationException::withMessages([
                    'trip' => 'Selesaikan perjalanan setiap penumpang terlebih dahulu.',
                ]);
            }

            $acceptedBookings = $bookings->where('status', 'accepted');

            foreach ($acceptedBookings as $booking) {
                $booking->update([
                    'status' => 'completed',
                ]);
            }

            $lockedTrip->update(['status' => 'completed']);

            return $acceptedBookings->map(fn (Booking $booking): array => [
                'passenger_id' => $booking->passenger_id,
                'booking_id' => $booking->id,
                'trip_id' => $lockedTrip->id,
            ])->all();
        });

        foreach ($completedBookings as $booking) {
            User::query()->findOrFail($booking['passenger_id'])->notify(
                new TripCompletedNotification($booking['booking_id'], $booking['trip_id']),
            );
        }
    }

    public function updateAutoAccept(User $driver, bool $autoAccept): void
    {
        Gate::authorize('toggleAutoAccept', Trip::class);

        DB::transaction(function () use ($driver, $autoAccept): void {
            $profile = DriverProfile::query()
                ->where('user_id', $driver->id)
                ->lockForUpdate()
                ->firstOrFail();

            $profile->update(['auto_accept' => $autoAccept]);
        });
    }

    private function changedLockedFields(Trip $trip, array $changes): array
    {
        $changed = [];

        foreach (array_keys(self::LOCKED_FIELDS) as $field) {
            if (! array_key_exists($field, $changes)) {
                continue;
            }

            if ($this->normalizeField($field, $changes[$field]) !== $this->normalizeField($field, $trip->{$field})) {
                $changed[] = $field;
            }
        }

        return $changed;
    }

    private function normalizeField(string $field, mixed $value): mixed
    {
        return match ($field) {
            'origin_city_id', 'destination_city_id', 'total_seats' => (int) $value,
            'open_at' => Carbon::parse($value, config('app.display_timezone'))->utc()->format('Y-m-d H:i'),
            'driver_lat', 'driver_lng' => $value === null ? null : round((float) $value, 7),
            'driver_address' => $value === null ? null : trim((string) $value),
            'price_per_seat' => number_format((float) $value, 2, '.', ''),
            default => $value,
        };
    }

    private function parseOpenAt(string $value): Carbon
    {
        return Carbon::parse($value, config('app.display_timezone'))->utc();
    }

    private function assertCapacity(?DriverProfile $profile, int $seats): void
    {
        if (! $profile || $seats < 1 || $seats > $profile->passenger_seats) {
            throw ValidationException::withMessages([
                'total_seats' => 'Jumlah kursi harus antara 1 dan kapasitas penumpang kendaraan.',
            ]);
        }
    }

    private function assertDifferentCities(int $originCityId, int $destinationCityId): void
    {
        if ($originCityId === $destinationCityId) {
            throw ValidationException::withMessages([
                'destination_city_id' => 'Kota asal dan tujuan harus berbeda.',
            ]);
        }
    }

    private function assertMinimumPrice(string|int|float $price): void
    {
        if ((float) $price < 1000) {
            throw ValidationException::withMessages([
                'price_per_seat' => 'Harga per kursi minimal Rp1.000.',
            ]);
        }
    }

    private function assertValidOpenAt(Carbon $openAt): void
    {
        if ($openAt->lt(now()->subMinutes(5))) {
            throw ValidationException::withMessages([
                'open_at' => 'Waktu mulai menerima penumpang tidak boleh lebih dari 5 menit yang lalu.',
            ]);
        }

        if ($openAt->gt(now()->addDays(7))) {
            throw ValidationException::withMessages([
                'open_at' => 'Waktu mulai menerima penumpang maksimal 7 hari dari sekarang.',
            ]);
        }
    }

    private function assertNoActiveTrip(int $driverId): void
    {
        $hasActiveTrip = Trip::query()
            ->where('driver_id', $driverId)
            ->whereIn('status', ['open', 'full', 'ongoing'])
            ->exists();

        if ($hasActiveTrip) {
            throw ValidationException::withMessages([
                'trip' => 'Anda masih memiliki perjalanan aktif. Selesaikan atau batalkan sebelum membuat perjalanan baru.',
            ]);
        }
    }
}
