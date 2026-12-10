<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateRejectedDriverRequest;
use App\Services\DriverProfileResubmissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DriverResubmissionController extends Controller
{
    public function edit(Request $request): View
    {
        $profile = $request->user()->driverProfile;
        abort_unless($profile?->status === 'rejected', 403);

        return view('driver.resubmit', compact('profile'));
    }

    public function update(
        UpdateRejectedDriverRequest $request,
        DriverProfileResubmissionService $resubmission,
    ): RedirectResponse {
        $resubmission->resubmit($request->user()->driverProfile, $request->validated());

        return redirect()->route('driver.status')->with('status', 'Data berhasil diperbarui dan diajukan ulang.');
    }
}
