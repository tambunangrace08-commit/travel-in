<?php

namespace App\Http\Controllers;

use App\Models\DriverProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DriverProfileFileController extends Controller
{
    public function showSim(Request $request, DriverProfile $driverProfile): StreamedResponse
    {
        return $this->respondWithPrivateFile($request, $driverProfile, $driverProfile->license_photo);
    }

    public function showKtp(Request $request, DriverProfile $driverProfile): StreamedResponse
    {
        return $this->respondWithPrivateFile($request, $driverProfile, $driverProfile->national_id_photo);
    }

    private function respondWithPrivateFile(
        Request $request,
        DriverProfile $driverProfile,
        ?string $path,
    ): StreamedResponse
    {
        abort_unless(
            $request->user()->role === 'admin' || $request->user()->id === $driverProfile->user_id,
            403,
        );

        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);

        return $disk->response(
            $path,
            null,
            ['Cache-Control' => 'private, no-store'],
        );
    }
}
