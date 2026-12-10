<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BookingRejectedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly int $bookingId,
        private readonly int $tripId,
        private readonly ?string $reason,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'booking_rejected',
            'title' => 'Pesanan ditolak',
            'message' => 'Pesanan Anda ditolak oleh driver.'
                .($this->reason ? ' Alasan: '.$this->reason : ''),
            'url' => '/pesanan',
            'booking_id' => $this->bookingId,
            'trip_id' => $this->tripId,
        ];
    }
}
