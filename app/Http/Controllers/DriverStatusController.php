<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DriverStatusController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $profile = $request->user()->driverProfile;

        if ($profile?->status === 'approved') {
            return redirect()->route('driver.dashboard');
        }

        return view('driver.status', compact('profile'));
    }
}
