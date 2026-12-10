<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BookingAcceptedNotification extends Notification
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
            'type' => 'booking_accepted',
            'title' => 'Pesanan diterima',
            'message' => 'Pesanan Anda diterima oleh driver.',
            'url' => '/pesanan',
            'booking_id' => $this->bookingId,
            'trip_id' => $this->tripId,
        ];
    }
}
