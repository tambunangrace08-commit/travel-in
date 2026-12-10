<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BookingCreatedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly int $bookingId,
        private readonly int $tripId,
        private readonly string $passengerFirstName,
        private readonly int $seats,
        private readonly bool $autoAccepted,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'booking_new',
            'title' => 'Pesanan baru',
            'message' => "Ada penumpang baru: {$this->passengerFirstName} memesan {$this->seats} kursi.",
            'url' => '/driver',
            'booking_id' => $this->bookingId,
            'trip_id' => $this->tripId,
        ];
    }
}
