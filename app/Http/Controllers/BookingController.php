<?php

namespace App\Http\Controllers;

use App\Http\Requests\CancelBookingRequest;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Trip;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function create(Request $request, Trip $trip, BookingService $bookings): View
    {
        $trip->load([
            'driver:id,name,is_suspended',
            'driver.driverProfile:id,user_id,vehicle_type,vehicle_model,license_plate,car_photos,avg_rating,total_reviews,status,auto_accept',
            'originCity:id,name,province,latitude,longitude',
            'destinationCity:id,name,province',
        ]);

        return view('bookings.create', [
            'trip' => $trip,
            'canBook' => $bookings->canBookTrip($request->user(), $trip),
            'maxSeats' => min(8, $trip->available_seats),
        ]);
    }

    public function store(StoreBookingRequest $request, Trip $trip, BookingService $bookings): RedirectResponse
    {
        $bookings->create($request->user(), $trip, $request->validated());

        return redirect()->route('bookings.index')
            ->with('status', 'Pesanan berhasil dibuat. Anda dapat melihat statusnya di Pesanan Saya.');
    }

    public function cancel(
        CancelBookingRequest $request,
        Booking $booking,
        BookingService $bookings,
    ): RedirectResponse {
        $bookings->cancelByPassenger($request->user(), $booking);

        return redirect()->route('bookings.index')
            ->with('status', 'Pesanan berhasil dibatalkan.');
    }
}
