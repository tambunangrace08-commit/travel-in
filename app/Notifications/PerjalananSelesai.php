<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PerjalananSelesai extends Notification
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
            'type' => 'trip_completed',
            'title' => 'Perjalanan selesai',
            'message' => 'Kamu sudah sampai di tujuan. Terima kasih telah menggunakan travel-in! Beri rating untuk driver kamu.',
            'url' => '/pesanan/'.$this->bookingId.'/ulasan',
            'booking_id' => $this->bookingId,
            'trip_id' => $this->tripId,
        ];
    }
}
