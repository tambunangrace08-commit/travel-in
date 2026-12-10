<?php

namespace App\Http\Controllers;

use App\Enums\StatusPerjalanan;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PassengerBookingController extends Controller
{
    public function index(Request $request, BookingService $bookings): View
    {
        return view('bookings.index', [
            ...$bookings->passengerBookings($request->user()),
        ]);
    }

    public function status(Request $request, Booking $booking): JsonResponse
    {
        $this->authorize('viewJourneyStatus', $booking);
        $booking->loadMissing([
            'trip.originCity:id,name',
            'trip.destinationCity:id,name',
            'trip.driver:id,name',
            'trip.driver.driverProfile:id,user_id,driver_photo,license_plate',
            'review',
        ]);

        $trip = $booking->trip;
        $driver = $trip->driver;
        $profile = $driver->driverProfile;
        $journeyStatus = $booking->journey_status;
        if (! ($journeyStatus instanceof StatusPerjalanan)) {
            $journeyStatus = StatusPerjalanan::MenungguDriver;
        }
        $canShowDriverDetails = in_array($booking->status, ['accepted', 'completed'], true);
        $photoUrl = $canShowDriverDetails
            && $profile?->driver_photo
            && Storage::disk('public')->exists($profile->driver_photo)
                ? Storage::disk('public')->url($profile->driver_photo)
                : null;

        return response()->json([
            'booking_status' => $booking->status,
            'status' => $journeyStatus->value,
            'label' => $journeyStatus->label(),
            'badge_color' => $journeyStatus->badgeColor(),
            'has_review' => $booking->review !== null,
            'times' => [
                'menunggu_driver' => $booking->created_at?->timezone(config('app.display_timezone'))->translatedFormat('d M Y, H:i'),
                'driver_menuju_lokasi' => $booking->driver_menuju_lokasi_at?->timezone(config('app.display_timezone'))->translatedFormat('d M Y, H:i'),
                'sudah_dijemput' => $booking->dijemput_at?->timezone(config('app.display_timezone'))->translatedFormat('d M Y, H:i'),
                'sudah_diantar' => $booking->diantar_at?->timezone(config('app.display_timezone'))->translatedFormat('d M Y, H:i'),
            ],
            'driver' => [
                'name' => $canShowDriverDetails ? $driver->name : $driver->first_name,
                'initials' => collect(preg_split('/\s+/', trim($driver->name)) ?: [])
                    ->filter()
                    ->take(2)
                    ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                    ->implode(''),
                'photo_url' => $photoUrl,
                'license_plate' => $canShowDriverDetails ? $profile?->license_plate : null,
            ],
            'origin' => $trip->originCity->name,
            'destination' => $trip->destinationCity->name,
            'pickup_address' => $booking->pickup_address ?: $booking->pickup_note,
            'total_price' => (float) $booking->total_price,
        ]);
    }
}
