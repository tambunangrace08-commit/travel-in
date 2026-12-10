<?php

namespace App\Http\Controllers;

use App\Models\Trip;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class TripDetailController extends Controller
{
    public function show(Trip $trip): View
    {
        $trip->load([
            'driver:id,name,is_suspended',
            'driver.driverProfile:id,user_id,vehicle_type,vehicle_model,vehicle_year,vehicle_color,license_plate,passenger_seats,car_photos,driver_photo,avg_rating,total_reviews,status',
            'originCity:id,name,province,latitude,longitude',
            'destinationCity:id,name,province',
            'publicReviews' => fn (HasMany $query) => $query
                ->with('passenger:id,name')
                ->latest()
                ->limit(5),
        ]);

        $profile = $trip->driver->driverProfile;
        $carPhotoUrls = collect($profile?->car_photos ?? [])
            ->filter(fn ($path): bool => is_string($path) && Storage::disk('public')->exists($path))
            ->map(fn (string $path): string => Storage::disk('public')->url($path))
            ->take(3)
            ->values();
        $driverPhotoUrl = $profile?->driver_photo
            && Storage::disk('public')->exists($profile->driver_photo)
                ? Storage::disk('public')->url($profile->driver_photo)
                : null;
        $isOpenAtFuture = $trip->open_at->isFuture();
        $isStale = $trip->open_at->lt(now()->subHours((int) config('travelin.trip_stale_hours', 48)));
        $isBookable = $trip->status === 'open'
            && $trip->available_seats > 0
            && ! $isOpenAtFuture
            && ! $isStale
            && $profile?->status === 'approved'
            && ! $trip->driver->is_suspended;
        $trip->loadCount([
            'bookings as accepted_bookings_count' => fn ($query) => $query->where('status', 'accepted'),
            'bookings as pending_bookings_count' => fn ($query) => $query->where('status', 'pending'),
        ]);
        $driverName = explode(' ', trim($trip->driver->name))[0] ?? 'Driver';

        return view('trips.show', [
            'trip' => $trip,
            'profile' => $profile,
            'carPhotoUrls' => $carPhotoUrls,
            'driverPhotoUrl' => $driverPhotoUrl,
            'driverName' => $driverName,
            'isOpenAtFuture' => $isOpenAtFuture,
            'isBookable' => $isBookable,
            'isOwnerDriver' => auth()->check()
                && auth()->user()->role === 'driver'
                && auth()->id() === $trip->driver_id
                && $profile?->status === 'approved'
                && ! $trip->driver->is_suspended,
        ]);
    }
}
