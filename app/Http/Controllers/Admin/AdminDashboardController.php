<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\DriverProfile;
use App\Models\Trip;
use App\Models\User;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', [
            'passengerCount' => User::where('role', 'passenger')->count(),
            'approvedDriverCount' => DriverProfile::where('status', 'approved')->count(),
            'pendingDriverCount' => DriverProfile::where('status', 'pending')->count(),
            'tripCount' => Trip::count(),
            'bookingCount' => Booking::count(),
            'pendingDrivers' => DriverProfile::query()
                ->with('user')
                ->where('status', 'pending')
                ->latest()
                ->limit(5)
                ->get(),
        ]);
    }
}
