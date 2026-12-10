<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminDriverFilterRequest;
use App\Http\Requests\Admin\RejectDriverRequest;
use App\Models\DriverProfile;
use App\Services\DriverApprovalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdminDriverController extends Controller
{
    public function index(AdminDriverFilterRequest $request): View
    {
        $status = $request->validated('status');

        $drivers = DriverProfile::query()
            ->with('user')
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.drivers.index', compact('drivers', 'status'));
    }

    public function show(DriverProfile $driverProfile): View
    {
        $driverProfile->load('user');
        $reviews = $driverProfile->reviews()
            ->with(['passenger:id,name', 'trip.originCity:id,name', 'trip.destinationCity:id,name'])
            ->latest()
            ->paginate(15);

        return view('admin.drivers.show', compact('driverProfile', 'reviews'));
    }

    public function approve(
        DriverProfile $driverProfile,
        DriverApprovalService $approval,
    ): RedirectResponse {
        $approval->approve($driverProfile->id);

        return redirect()->route('admin.drivers.show', $driverProfile)
            ->with('status', 'Pendaftaran driver berhasil disetujui.');
    }

    public function reject(
        RejectDriverRequest $request,
        DriverProfile $driverProfile,
        DriverApprovalService $approval,
    ): RedirectResponse {
        $approval->reject($driverProfile->id, $request->validated('reason'));

        return redirect()->route('admin.drivers.show', $driverProfile)
            ->with('status', 'Pendaftaran driver berhasil ditolak.');
    }
}
