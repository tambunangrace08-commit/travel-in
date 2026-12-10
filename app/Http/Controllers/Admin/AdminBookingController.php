<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminBookingFilterRequest;
use App\Models\Booking;
use Illuminate\View\View;

class AdminBookingController extends Controller
{
    public function index(AdminBookingFilterRequest $request): View
    {
        $bookings = Booking::query()
            ->with([
                'passenger:id,name',
                'trip:id,driver_id,origin_city_id,destination_city_id,departure_date,open_at',
                'trip.driver:id,name',
                'trip.originCity:id,name',
                'trip.destinationCity:id,name',
            ])
            ->when(
                $request->validated('status'),
                fn ($query, string $status) => $query->where('status', $status),
            )
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.bookings.index', [
            'bookings' => $bookings,
            'status' => $request->validated('status'),
        ]);
    }
}
