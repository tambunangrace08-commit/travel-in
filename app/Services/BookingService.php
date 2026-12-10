<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\DriverProfile;
use App\Models\Trip;
use App\Models\User;
use App\Notifications\BookingAcceptedNotification;
use App\Notifications\BookingCancelledByPassengerNotification;
use App\Notifications\BookingCreatedNotification;
use App\Notifications\BookingRejectedNotification;
use App\Support\GeoDistance;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(private DistanceService $distances) {}

    public function canBookTrip(User $passenger, Trip $trip): bool
    {
        $trip = Trip::query()
            ->with([
                'driver:id,name,is_suspended',
                'driver.driverProfile:id,user_id,status,auto_accept',
            ])
            ->findOrFail($trip->id);

        return Gate::forUser($passenger)->allows('create', [Booking::class, $trip])
            && $trip->status === 'open'
            && $trip->available_seats > 0
            && $this->isOpenForBooking($trip)
            && $trip->driver
            && ! $trip->driver->is_suspended
            && $trip->driver->driverProfile?->status === 'approved';
    }

    public function create(User $passenger, Trip $trip, array $data): Booking
    {
        $created = DB::transaction(function () use ($passenger, $trip, $data): array {
            $lockedTrip = Trip::query()->lockForUpdate()->findOrFail($trip->id);
            Gate::forUser($passenger)->authorize('create', [Booking::class, $lockedTrip]);

            $driver = User::query()->lockForUpdate()->findOrFail($lockedTrip->driver_id);
            $profile = DriverProfile::query()
                ->where('user_id', $driver->id)
                ->lockForUpdate()
                ->first();

            if (
                $driver->is_suspended
                || ! $profile
                || $profile->status !== 'approved'
            ) {
                throw ValidationException::withMessages([
                    'booking' => 'Driver ini tidak dapat menerima pesanan saat ini.',
                ]);
            }

            if (! $this->isOpenForBooking($lockedTrip)) {
                throw ValidationException::withMessages([
                    'seats' => 'Perjalanan belum dibuka atau sudah tidak menerima pesanan.',
                ]);
            }

            $this->assertPickupLocation($lockedTrip, $data);

            $seats = (int) $data['seats'];

            if ($seats > $lockedTrip->available_seats) {
                throw ValidationException::withMessages([
                    'seats' => 'Kursi tersisa tinggal '.$lockedTrip->available_seats.'.',
                ]);
            }

            if ($lockedTrip->status !== 'open') {
                throw ValidationException::withMessages([
                    'seats' => 'Perjalanan ini tidak tersedia untuk dipesan.',
                ]);
            }

            $hasActiveBooking = Booking::query()
                ->where('trip_id', $lockedTrip->id)
                ->where('passenger_id', $passenger->id)
                ->whereIn('status', ['pending', 'accepted'])
                ->exists();

            if ($hasActiveBooking) {
                throw ValidationException::withMessages([
                    'booking' => 'Anda sudah memiliki pesanan aktif untuk perjalanan ini.',
                ]);
            }

            $autoAccepted = $profile->auto_accept;
            $booking = $lockedTrip->bookings()->create([
                'passenger_id' => $passenger->id,
                'seats' => $seats,
                'pickup_note' => $data['pickup_note'] ?? null,
                'pickup_lat' => $data['pickup_lat'],
                'pickup_lng' => $data['pickup_lng'],
                'pickup_address' => $data['pickup_address'],
                'total_price' => number_format((float) $lockedTrip->price_per_seat * $seats, 2, '.', ''),
                'notes' => $data['notes'] ?? null,
                'status' => $autoAccepted ? 'accepted' : 'pending',
                'responded_at' => $autoAccepted ? now() : null,
            ]);

            $lockedTrip->available_seats -= $seats;
            if ($lockedTrip->available_seats === 0) {
                $lockedTrip->status = 'full';
            }
            $lockedTrip->save();

            return [
                'booking' => $booking,
                'driver_id' => $driver->id,
                'passenger_first_name' => $passenger->first_name,
                'auto_accepted' => $autoAccepted,
            ];
        });

        $booking = $created['booking'];
        User::query()->findOrFail($created['driver_id'])->notify(
            new BookingCreatedNotification(
                $booking->id,
                $booking->trip_id,
                $created['passenger_first_name'],
                $booking->seats,
                $created['auto_accepted'],
            ),
        );

        if ($created['auto_accepted']) {
            $passenger->notify(new BookingAcceptedNotification($booking->id, $booking->trip_id));
        }

        return $booking;
    }

    public function accept(User $driver, Booking $booking): Booking
    {
        $accepted = DB::transaction(function () use ($driver, $booking): Booking {
            $trip = $this->lockTripForBooking($booking->id);
            $lockedBooking = Booking::query()
                ->where('trip_id', $trip->id)
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();
            $lockedBooking->setRelation('trip', $trip);

            $lockedDriver = $this->lockApprovedDriver($driver);
            Gate::forUser($lockedDriver)->authorize('respond', [$lockedBooking, $trip]);
            $this->assertPending($lockedBooking);

            if (in_array($trip->status, ['cancelled', 'ongoing', 'completed'], true)) {
                throw ValidationException::withMessages([
                    'booking' => 'Pesanan tidak dapat diterima karena perjalanan sudah dimulai atau tidak tersedia.',
                ]);
            }

            $lockedBooking->update([
                'status' => 'accepted',
                'responded_at' => now(),
            ]);

            return $lockedBooking;
        });

        User::query()->findOrFail($accepted->passenger_id)->notify(
            new BookingAcceptedNotification($accepted->id, $accepted->trip_id),
        );

        return $accepted;
    }

    public function reject(User $driver, Booking $booking, ?string $reason = null): Booking
    {
        $rejected = DB::transaction(function () use ($driver, $booking, $reason): Booking {
            $trip = $this->lockTripForBooking($booking->id);
            $lockedBooking = Booking::query()
                ->where('trip_id', $trip->id)
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();
            $lockedBooking->setRelation('trip', $trip);

            $lockedDriver = $this->lockApprovedDriver($driver);
            Gate::forUser($lockedDriver)->authorize('respond', [$lockedBooking, $trip]);
            $this->assertPending($lockedBooking);

            $lockedBooking->update([
                'status' => 'rejected',
                'responded_at' => now(),
                'rejection_reason' => $reason,
            ]);
            $this->restoreSeats($trip, $lockedBooking->seats);

            return $lockedBooking;
        });

        User::query()->findOrFail($rejected->passenger_id)->notify(
            new BookingRejectedNotification($rejected->id, $rejected->trip_id, $reason),
        );

        return $rejected;
    }

    public function cancelByPassenger(User $passenger, Booking $booking): Booking
    {
        $cancelled = DB::transaction(function () use ($passenger, $booking): Booking {
            $trip = $this->lockTripForBooking($booking->id);
            $lockedBooking = Booking::query()
                ->where('trip_id', $trip->id)
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();
            $lockedBooking->setRelation('trip', $trip);

            Gate::forUser($passenger)->authorize('cancel', $lockedBooking);

            if (! in_array($lockedBooking->status, ['pending', 'accepted'], true)) {
                throw ValidationException::withMessages([
                    'booking' => 'Pesanan sudah tidak dapat dibatalkan.',
                ]);
            }

            if (in_array($trip->status, ['ongoing', 'completed', 'cancelled'], true)) {
                throw ValidationException::withMessages([
                    'booking' => 'Pesanan tidak dapat dibatalkan setelah perjalanan dimulai atau berakhir.',
                ]);
            }

            $lockedBooking->update([
                'status' => 'cancelled',
                'responded_at' => now(),
            ]);
            $this->restoreSeats($trip, $lockedBooking->seats);

            return $lockedBooking;
        });

        User::query()->findOrFail($cancelled->trip->driver_id)->notify(
            new BookingCancelledByPassengerNotification(
                $cancelled->id,
                $cancelled->trip_id,
                $passenger->first_name,
            ),
        );

        return $cancelled;
    }

    public function passengerBookings(User $passenger): array
    {
        $query = $this->passengerBookingQuery($passenger);

        $activeBookings = (clone $query)
            ->whereIn('status', ['pending', 'accepted'])
            ->latest()
            ->paginate(10, ['*'], 'active_page')
            ->withQueryString();
        $historyBookings = (clone $query)
            ->whereNotIn('status', ['pending', 'accepted'])
            ->latest()
            ->paginate(10, ['*'], 'history_page')
            ->withQueryString();

        $this->attachContactDetails($activeBookings->getCollection(), $passenger);
        $this->attachContactDetails($historyBookings->getCollection(), $passenger);

        return compact('activeBookings', 'historyBookings');
    }

    public function passengerDashboardBookings(User $passenger, int $limit = 5): Collection
    {
        $bookings = $this->passengerBookingQuery($passenger)
            ->whereIn('status', ['pending', 'accepted'])
            ->latest()
            ->limit($limit)
            ->get();

        $this->attachContactDetails($bookings, $passenger);

        return $bookings;
    }

    public function driverBookings(User $driver): LengthAwarePaginator
    {
        $bookings = Booking::query()
            ->where(function (Builder $query) {
                $query->whereIn('status', ['pending', 'accepted'])
                    ->orWhere(function (Builder $query) {
                        $query->where('status', 'completed')
                            ->whereHas('trip', fn (Builder $trip) => $trip->where('status', 'ongoing'));
                    });
            })
            ->whereHas('trip', fn (Builder $query) => $query->where('driver_id', $driver->id))
            ->with([
                'passenger:id,name',
                ...$this->tripRelations(),
            ])
            ->latest()
            ->paginate(10, ['*'], 'booking_page')
            ->withQueryString();

        $this->attachContactDetails($bookings->getCollection(), $driver);
        $this->attachDriverBookingDistances($bookings->getCollection());

        return $bookings;
    }

    private function attachDriverBookingDistances(Collection $bookings): void
    {
        foreach ($bookings as $booking) {
            $trip = $booking->trip;
            if (
                $trip?->driver_lat !== null
                && $trip->driver_lng !== null
                && $booking->pickup_lat !== null
                && $booking->pickup_lng !== null
            ) {
                $distance = $this->distances->haversine(
                    (float) $trip->driver_lat,
                    (float) $trip->driver_lng,
                    (float) $booking->pickup_lat,
                    (float) $booking->pickup_lng,
                );
                $booking->setAttribute(
                    'driver_pickup_distance_label',
                    '± '.$this->formatDistance($distance).' dari lokasi Anda',
                );
                $booking->setAttribute(
                    'driver_pickup_duration_label',
                    'Perkiraan '.max(1, (int) round($distance / 30 * 60)).' menit dengan kecepatan rata-rata 30 km/jam',
                );
            }

            $destination = $trip?->destinationCity;
            if (
                $destination?->latitude !== null
                && $destination->longitude !== null
                && $booking->pickup_lat !== null
                && $booking->pickup_lng !== null
            ) {
                $distanceToDestination = $this->distances->haversine(
                    (float) $booking->pickup_lat,
                    (float) $booking->pickup_lng,
                    (float) $destination->latitude,
                    (float) $destination->longitude,
                );
                $booking->setAttribute(
                    'pickup_to_destination_distance_label',
                    '± '.$this->formatDistance($distanceToDestination).' dari titik jemput ke tujuan akhir',
                );
            }
        }
    }

    public function attachContactDetails(Collection $bookings, User $viewer): void
    {
        $contactTargets = [];

        foreach ($bookings as $booking) {
            if ($booking->status !== 'accepted') {
                continue;
            }

            $trip = $booking->trip;
            Gate::forUser($viewer)->authorize('viewContact', [$booking, $trip]);
            $contactTargets[$booking->id] = $viewer->role === 'passenger'
                ? $trip->driver_id
                : $booking->passenger_id;
        }

        if ($contactTargets === []) {
            return;
        }

        $contacts = User::query()
            ->whereIn('id', array_values($contactTargets))
            ->get(['id', 'name', 'phone'])
            ->keyBy('id');

        foreach ($bookings as $booking) {
            $contactId = $contactTargets[$booking->id] ?? null;
            if ($contactId === null) {
                continue;
            }

            $contact = $contacts->get($contactId);
            if (! $contact) {
                abort(404);
            }

            $booking->setAttribute('contact_name', $contact->name);
            $booking->setAttribute('contact_phone', $contact->phone);
        }
    }

    private function passengerBookingQuery(User $passenger): Builder
    {
        return Booking::query()
            ->where('passenger_id', $passenger->id)
            ->with([
                'trip.driver:id,name',
                'trip.driver.driverProfile:id,user_id,driver_photo,license_plate',
                'review',
                ...$this->tripRelations(),
            ]);
    }

    private function tripRelations(): array
    {
        return [
            'trip:id,driver_id,origin_city_id,destination_city_id,driver_lat,driver_lng,driver_address,departure_date,open_at,price_per_seat,total_seats,available_seats,status',
            'trip.originCity:id,name,province,latitude,longitude',
            'trip.destinationCity:id,name,province,latitude,longitude',
        ];
    }

    private function formatDistance(float $distance): string
    {
        return $distance < 1
            ? number_format($distance * 1000, 0, ',', '.').' m'
            : number_format($distance, 1, ',', '.').' km';
    }

    private function assertPending(Booking $booking): void
    {
        if ($booking->status !== 'pending') {
            throw ValidationException::withMessages([
                'booking' => 'Pesanan sudah diproses.',
            ]);
        }
    }

    private function lockTripForBooking(int $bookingId): Trip
    {
        $tripId = Booking::query()->whereKey($bookingId)->value('trip_id');

        if ($tripId === null) {
            abort(404);
        }

        return Trip::query()->lockForUpdate()->findOrFail($tripId);
    }

    private function lockApprovedDriver(User $driver): User
    {
        $lockedDriver = User::query()->lockForUpdate()->findOrFail($driver->id);
        $profile = DriverProfile::query()
            ->where('user_id', $lockedDriver->id)
            ->lockForUpdate()
            ->first();

        if ($lockedDriver->is_suspended || ! $profile || $profile->status !== 'approved') {
            abort(403);
        }

        return $lockedDriver;
    }

    private function restoreSeats(Trip $trip, int $seats): void
    {
        $trip->available_seats = min($trip->total_seats, $trip->available_seats + $seats);

        if ($trip->status === 'full' && $trip->available_seats > 0) {
            $trip->status = 'open';
        }

        $trip->save();
    }

    private function isOpenForBooking(Trip $trip): bool
    {
        $openedAt = $trip->open_at;
        $staleAfter = (int) config('travelin.trip_stale_hours', 48);

        return $openedAt->lte(now())
            && $openedAt->gte(now()->subHours($staleAfter));
    }

    private function assertPickupLocation(Trip $trip, array $data): void
    {
        $origin = $trip->originCity()->first(['id', 'latitude', 'longitude']);
        $distance = GeoDistance::kilometers(
            (float) $origin->latitude,
            (float) $origin->longitude,
            (float) $data['pickup_lat'],
            (float) $data['pickup_lng'],
        );

        if ($distance > (float) config('travelin.pickup_radius_km', 30)) {
            throw ValidationException::withMessages([
                'pickup_lat' => 'Titik jemput terlalu jauh dari kota asal perjalanan ini',
            ]);
        }
    }
}
