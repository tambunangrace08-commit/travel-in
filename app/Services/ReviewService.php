<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\DriverProfile;
use App\Models\Review;
use App\Models\User;
use App\Notifications\ReviewReceivedNotification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\UniqueConstraintViolationException;

class ReviewService
{
    public function create(User $passenger, Booking $booking, array $data): Review
    {
        try {
            $review = DB::transaction(function () use ($passenger, $booking, $data): Review {
                $lockedBooking = Booking::query()->lockForUpdate()->findOrFail($booking->id);
                Gate::forUser($passenger)->authorize('create', [Review::class, $lockedBooking]);

                if ($lockedBooking->status !== 'completed') {
                    throw ValidationException::withMessages([
                        'review' => 'Ulasan hanya dapat diberikan setelah pesanan selesai.',
                    ]);
                }

                if (Review::query()->where('booking_id', $lockedBooking->id)->exists()) {
                    throw ValidationException::withMessages([
                        'review' => 'Anda sudah memberi ulasan untuk pesanan ini.',
                    ]);
                }

                $trip = $lockedBooking->trip()->lockForUpdate()->firstOrFail();
                $profile = DriverProfile::query()
                    ->where('user_id', $trip->driver_id)
                    ->lockForUpdate()
                    ->firstOrFail();
                $review = Review::query()->create([
                    'booking_id' => $lockedBooking->id,
                    'trip_id' => $trip->id,
                    'driver_id' => $trip->driver_id,
                    'passenger_id' => $lockedBooking->passenger_id,
                    'rating' => $data['rating'],
                    'comment' => $data['comment'] ?? null,
                    'is_hidden' => false,
                ]);

                $this->refreshDriverRating($profile);

                return $review;
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'review' => 'Anda sudah memberi ulasan untuk pesanan ini.',
            ]);
        }

        User::query()->findOrFail($review->driver_id)->notify(
            new ReviewReceivedNotification($review->booking_id, $review->trip_id),
        );

        return $review;
    }

    public function setHidden(User $admin, Review $review, bool $hidden): Review
    {
        return DB::transaction(function () use ($admin, $review, $hidden): Review {
            $lockedReview = Review::query()->lockForUpdate()->findOrFail($review->id);
            Gate::forUser($admin)->authorize('manageVisibility', $lockedReview);

            $profile = DriverProfile::query()
                ->where('user_id', $lockedReview->driver_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedReview->update(['is_hidden' => $hidden]);
            $this->refreshDriverRating($profile);

            return $lockedReview;
        });
    }

    public function recentForDriver(User $driver, int $limit = 5): Collection
    {
        return Review::query()
            ->where('driver_id', $driver->id)
            ->where('is_hidden', false)
            ->with('passenger:id,name')
            ->latest()
            ->limit($limit)
            ->get();
    }

    private function refreshDriverRating(DriverProfile $profile): void
    {
        $aggregate = Review::query()
            ->where('driver_id', $profile->user_id)
            ->where('is_hidden', false)
            ->selectRaw('COUNT(*) as total, AVG(rating) as average')
            ->first();

        $profile->update([
            'avg_rating' => round((float) $aggregate->average, 1),
            'total_reviews' => (int) $aggregate->total,
        ]);
    }
}
