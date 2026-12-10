<?php

namespace App\Services;

use App\Enums\StatusPerjalanan;
use App\Models\Booking;
use App\Models\Trip;
use App\Models\User;
use App\Notifications\PenumpangSudahDijemput;
use App\Notifications\PerjalananSelesai;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class BookingJourneyService
{
    public function markPickedUp(User $driver, Booking $booking, TripService $trips): Booking
    {
        Gate::forUser($driver)->authorize('advanceJourney', $booking);
        $booking->loadMissing('trip');

        if (in_array($booking->trip->status, ['open', 'full'], true)) {
            $trips->start($driver, $booking->trip);
        }

        $booking = $this->transition(
            $driver,
            $booking,
            [StatusPerjalanan::MenungguDriver, StatusPerjalanan::DriverMenujuLokasi],
            StatusPerjalanan::SudahDijemput,
            ['dijemput_at' => now()],
        );

        $booking->loadMissing(['passenger:id,name', 'trip:id,driver_id']);
        $booking->passenger->notify(new PenumpangSudahDijemput(
            $driver->name,
            $booking->id,
            $booking->trip_id,
        ));

        return $booking;
    }

    public function markDroppedOff(User $driver, Booking $booking): Booking
    {
        $booking = $this->transition(
            $driver,
            $booking,
            StatusPerjalanan::SudahDijemput,
            StatusPerjalanan::SudahDiantar,
            ['diantar_at' => now(), 'status' => 'completed'],
        );

        $booking->loadMissing(['passenger:id,name', 'trip:id,driver_id']);
        $booking->passenger->notify(new PerjalananSelesai(
            $booking->id,
            $booking->trip_id,
        ));

        return $booking;
    }

    private function transition(
        User $driver,
        Booking $booking,
        StatusPerjalanan|array $expected,
        StatusPerjalanan $next,
        array $changes,
    ): Booking {
        Gate::forUser($driver)->authorize('advanceJourney', $booking);
        $tripId = Booking::query()->whereKey($booking->id)->value('trip_id');

        if ($tripId === null) {
            abort(404);
        }

        return DB::transaction(function () use ($driver, $booking, $tripId, $expected, $next, $changes): Booking {
            $trip = Trip::query()->lockForUpdate()->findOrFail($tripId);
            $lockedBooking = Booking::query()
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();
            $lockedBooking->setRelation('trip', $trip);

            Gate::forUser($driver)->authorize('advanceJourney', [$lockedBooking, $trip]);
            $expectedStatuses = is_array($expected) ? $expected : [$expected];

            if (
                $trip->status !== 'ongoing'
                || $lockedBooking->status !== 'accepted'
                || ! in_array($lockedBooking->journey_status, $expectedStatuses, true)
            ) {
                throw ValidationException::withMessages([
                    'booking' => 'Status perjalanan sudah berubah atau aksi ini belum dapat dilakukan.',
                ]);
            }

            if ($lockedBooking->journey_status === StatusPerjalanan::MenungguDriver) {
                $lockedBooking->update([
                    'journey_status' => StatusPerjalanan::DriverMenujuLokasi,
                    'driver_menuju_lokasi_at' => $lockedBooking->driver_menuju_lokasi_at ?? now(),
                ]);
            }

            if ($next->position() !== $lockedBooking->journey_status->position() + 1) {
                throw ValidationException::withMessages([
                    'booking' => 'Status perjalanan hanya dapat dilanjutkan satu tahap.',
                ]);
            }

            $lockedBooking->update([
                'journey_status' => $next,
                ...$changes,
            ]);

            return $lockedBooking->fresh();
        });
    }
}
