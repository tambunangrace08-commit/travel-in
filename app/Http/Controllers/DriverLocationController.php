<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveDriverLocationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DriverLocationController extends Controller
{
    public function show(Request $request): View
    {
        return view('driver.location', [
            'user' => $request->user(),
        ]);
    }

    public function update(SaveDriverLocationRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->validated());
        $user->location_updated_at = now();
        $user->save();

        return redirect()->route('driver.location')
            ->with('status', 'Lokasi Anda berhasil disimpan.');
    }
}
