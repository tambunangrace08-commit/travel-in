<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Models\Booking;
use App\Models\Review;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function create(Booking $booking): View|RedirectResponse
    {
        $this->authorize('create', [Review::class, $booking]);

        if ($booking->status !== 'completed') {
            return redirect()->route('bookings.index')
                ->withErrors(['review' => 'Ulasan hanya dapat diberikan setelah pesanan selesai.']);
        }

        if ($booking->review()->exists()) {
            return redirect()->route('bookings.index')
                ->with('status', 'Ulasan untuk pesanan ini sudah dikirim.');
        }

        $booking->load(['trip.originCity', 'trip.destinationCity', 'trip.driver:id,name']);

        return view('bookings.reviews.create', compact('booking'));
    }

    public function store(
        StoreReviewRequest $request,
        Booking $booking,
        ReviewService $reviews,
    ): RedirectResponse {
        $reviews->create($request->user(), $booking, $request->validated());

        return redirect()->route('bookings.index')
            ->with('status', 'Terima kasih, ulasan Anda berhasil dikirim.');
    }
}
