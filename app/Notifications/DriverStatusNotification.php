<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class DriverStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $status,
        private readonly int $driverProfileId,
        private readonly ?string $reason = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $approved = $this->status === 'approved';

        return [
            'type' => $approved ? 'driver_approved' : 'driver_rejected',
            'title' => $approved ? 'Driver disetujui' : 'Driver ditolak',
            'message' => $approved
                ? 'Akun driver Anda disetujui.'
                : 'Akun driver Anda ditolak: '.($this->reason ?? ''),
            'url' => $approved ? '/driver' : '/driver/status',
            'driver_profile_id' => $this->driverProfileId,
        ];
    }
}
