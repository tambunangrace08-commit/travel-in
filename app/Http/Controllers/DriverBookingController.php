<?php

namespace App\Http\Controllers;

use App\Http\Requests\RejectBookingRequest;
use App\Http\Requests\RespondToBookingRequest;
use App\Models\Booking;
use App\Services\BookingJourneyService;
use App\Services\BookingService;
use App\Services\TripService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DriverBookingController extends Controller
{
    public function accept(
        RespondToBookingRequest $request,
        Booking $booking,
        BookingService $bookings,
    ): RedirectResponse {
        $bookings->accept($request->user(), $booking);

        return redirect()->route('driver.dashboard')
            ->with('status', 'Pesanan berhasil diterima.');
    }

    public function reject(
        RejectBookingRequest $request,
        Booking $booking,
        BookingService $bookings,
    ): RedirectResponse {
        $bookings->reject($request->user(), $booking, $request->validated('reason'));

        return redirect()->route('driver.dashboard')
            ->with('status', 'Pesanan berhasil ditolak.');
    }

    public function pickedUp(
        Request $request,
        Booking $booking,
        BookingJourneyService $journeys,
        TripService $trips,
    ): JsonResponse|RedirectResponse {
        $booking = $journeys->markPickedUp($request->user(), $booking, $trips);
        $message = 'Status diperbarui: penumpang sudah dijemput.';

        return $request->expectsJson()
            ? response()->json([
                'message' => $message,
                'status' => $booking->journey_status->value,
                'label' => $booking->journey_status->label(),
            ])
            : redirect()->route('driver.dashboard')->with('status', $message);
    }

    public function droppedOff(
        Request $request,
        Booking $booking,
        BookingJourneyService $journeys,
    ): JsonResponse|RedirectResponse {
        $booking = $journeys->markDroppedOff($request->user(), $booking);
        $message = 'Status diperbarui: penumpang sudah sampai tujuan.';

        return $request->expectsJson()
            ? response()->json([
                'message' => $message,
                'status' => $booking->journey_status->value,
                'label' => $booking->journey_status->label(),
            ])
            : redirect()->route('driver.dashboard')->with('status', $message);
    }
}
