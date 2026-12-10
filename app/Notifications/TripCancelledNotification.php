<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TripCancelledNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly int $tripId) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'trip_cancelled',
            'title' => 'Perjalanan dibatalkan',
            'message' => 'Perjalanan dibatalkan oleh driver',
            'url' => '/pesanan',
            'trip_id' => $this->tripId,
        ];
    }
}
