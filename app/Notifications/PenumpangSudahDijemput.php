<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PenumpangSudahDijemput extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $driverName,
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
            'type' => 'passenger_picked_up',
            'title' => 'Anda sudah dijemput',
            'message' => 'Kamu sudah dijemput oleh '.$this->driverName.'. Selamat menikmati perjalanan!',
            'url' => '/pesanan',
            'booking_id' => $this->bookingId,
            'trip_id' => $this->tripId,
        ];
    }
}
