<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDriverApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $profile = $request->user()->driverProfile;

        if ($profile?->status !== 'approved') {
            return redirect()->route('driver.status');
        }

        return $next($request);
    }
}
