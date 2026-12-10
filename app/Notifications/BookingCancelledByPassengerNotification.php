<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BookingCancelledByPassengerNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly int $bookingId,
        private readonly int $tripId,
        private readonly string $passengerFirstName,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'booking_cancelled',
            'title' => 'Pesanan dibatalkan',
            'message' => "{$this->passengerFirstName} membatalkan pesanan.",
            'url' => '/driver',
            'booking_id' => $this->bookingId,
            'trip_id' => $this->tripId,
        ];
    }
}
