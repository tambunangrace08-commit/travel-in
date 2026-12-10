<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TripStartedNotification extends Notification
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
            'type' => 'trip_started',
            'title' => 'Perjalanan dimulai',
            'message' => 'Perjalanan Anda sedang berjalan.',
            'url' => '/trip/'.$this->tripId,
            'trip_id' => $this->tripId,
        ];
    }
}
