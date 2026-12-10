<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ReviewReceivedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly int $bookingId,
        private readonly int $tripId,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'review_received',
            'title' => 'Ulasan baru',
            'message' => 'Anda mendapat ulasan baru.',
            'url' => '/driver',
            'booking_id' => $this->bookingId,
            'trip_id' => $this->tripId,
        ];
    }
}
