<?php

namespace App\Http\Controllers;

use App\Http\Requests\CompleteTripRequest;
use App\Http\Requests\StartTripRequest;
use App\Http\Requests\StoreTripRequest;
use App\Http\Requests\UpdateAutoAcceptRequest;
use App\Http\Requests\UpdateTripRequest;
use App\Models\City;
use App\Models\Trip;
use App\Services\BookingService;
use App\Services\ReviewService;
use App\Services\TripService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DriverTripController extends Controller
{
    public function index(
        Request $request,
        TripService $trips,
        BookingService $bookings,
        ReviewService $reviews,
    ): View {
        $this->authorize('viewAny', Trip::class);

        return view('dashboards.driver', [
            'profile' => $request->user()->driverProfile,
            'incomingBookings' => $bookings->driverBookings($request->user()),
            'recentReviews' => $reviews->recentForDriver($request->user()),
            ...$trips->dashboardTrips($request->user()),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Trip::class);

        return view('driver.trips.create', [
            'cityOptions' => $this->cityOptions(),
            'trip' => null,
            'locked' => false,
            'profile' => auth()->user()->driverProfile,
        ]);
    }

    public function store(StoreTripRequest $request, TripService $trips): RedirectResponse
    {
        $trips->create($request->user(), $request->validated());

        return redirect()->route('driver.dashboard')
            ->with('status', 'Perjalanan berhasil dibuat.');
    }

    public function edit(Trip $trip): View
    {
        $this->authorize('update', $trip);
        $trip->load(['originCity', 'destinationCity']);

        return view('driver.trips.edit', [
            'cityOptions' => $this->cityOptions(),
            'trip' => $trip,
            'locked' => $trip->hasActiveBookings(),
            'profile' => auth()->user()->driverProfile,
        ]);
    }

    public function update(UpdateTripRequest $request, Trip $trip, TripService $trips): RedirectResponse
    {
        $this->authorize('update', $trip);
        $trips->update($request->user(), $trip, $request->validated());

        return redirect()->route('driver.dashboard')
            ->with('status', 'Perjalanan berhasil diperbarui.');
    }

    public function cancel(Request $request, Trip $trip, TripService $trips): RedirectResponse
    {
        $this->authorize('cancel', $trip);
        $trips->cancel($request->user(), $trip);

        return redirect()->route('driver.dashboard')
            ->with('status', 'Perjalanan berhasil dibatalkan.');
    }

    public function start(
        StartTripRequest $request,
        Trip $trip,
        TripService $trips,
    ): RedirectResponse {
        $trips->start($request->user(), $trip);

        return redirect()->route('driver.dashboard')
            ->with('status', 'Perjalanan berhasil dimulai.');
    }

    public function complete(
        CompleteTripRequest $request,
        Trip $trip,
        TripService $trips,
    ): RedirectResponse {
        $trips->complete($request->user(), $trip);

        return redirect()->route('driver.dashboard')
            ->with('status', 'Perjalanan berhasil diselesaikan.');
    }

    public function updateAutoAccept(
        UpdateAutoAcceptRequest $request,
        TripService $trips,
    ): RedirectResponse {
        $trips->updateAutoAccept($request->user(), $request->boolean('auto_accept'));

        return redirect()->route('driver.dashboard')
            ->with('status', 'Pengaturan terima pesanan otomatis berhasil disimpan.');
    }

    private function cityOptions(): array
    {
        return City::query()
            ->orderBy('name')
            ->get(['id', 'name', 'province', 'latitude', 'longitude'])
            ->map(fn (City $city): array => [
                'id' => $city->id,
                'label' => $city->name.' — '.$city->province,
                'latitude' => (float) $city->latitude,
                'longitude' => (float) $city->longitude,
            ])
            ->all();
    }
}
