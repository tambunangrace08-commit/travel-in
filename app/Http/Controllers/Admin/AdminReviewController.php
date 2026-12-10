<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewVisibilityRequest;
use App\Models\DriverProfile;
use App\Models\Review;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;

class AdminReviewController extends Controller
{
    public function hide(
        ReviewVisibilityRequest $request,
        Review $review,
        ReviewService $reviews,
    ): RedirectResponse {
        $reviews->setHidden($request->user(), $review, true);

        return $this->backToDriver($review)->with('status', 'Ulasan berhasil disembunyikan.');
    }

    public function show(
        ReviewVisibilityRequest $request,
        Review $review,
        ReviewService $reviews,
    ): RedirectResponse {
        $reviews->setHidden($request->user(), $review, false);

        return $this->backToDriver($review)->with('status', 'Ulasan ditampilkan kembali.');
    }

    private function backToDriver(Review $review): RedirectResponse
    {
        $driverProfile = DriverProfile::query()
            ->where('user_id', $review->driver_id)
            ->firstOrFail();

        return redirect()->route('admin.drivers.show', $driverProfile);
    }
}
