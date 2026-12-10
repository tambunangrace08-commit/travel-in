<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterDriverRequest;
use App\Http\Requests\RegisterPassengerRequest;
use App\Services\RegistrationService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function storePassenger(
        RegisterPassengerRequest $request,
        RegistrationService $registration,
    ): RedirectResponse {
        $user = $registration->registerPassenger($request->validated());

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('status', 'Akun penumpang berhasil dibuat.');
    }

    public function storeDriver(
        RegisterDriverRequest $request,
        RegistrationService $registration,
    ): RedirectResponse {
        $user = $registration->registerDriver($request->validated());

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('driver.status')->with('status', 'Pendaftaran driver berhasil dikirim.');
    }
}
