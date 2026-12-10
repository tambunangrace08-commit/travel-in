<?php

namespace App\Support;

use Illuminate\Notifications\DatabaseNotification;

class NotificationPresenter
{
    private const TITLES = [
        'booking_new' => 'Pesanan baru',
        'booking_accepted' => 'Pesanan diterima',
        'booking_rejected' => 'Pesanan ditolak',
        'booking_cancelled' => 'Pesanan dibatalkan',
        'trip_cancelled' => 'Perjalanan dibatalkan',
        'driver_approved' => 'Driver disetujui',
        'driver_rejected' => 'Driver ditolak',
        'trip_started' => 'Perjalanan dimulai',
        'trip_completed' => 'Perjalanan selesai',
        'passenger_picked_up' => 'Anda sudah dijemput',
        'review_received' => 'Ulasan baru',
    ];

    private const URLS = [
        'booking_new' => '/driver',
        'booking_accepted' => '/pesanan',
        'booking_rejected' => '/pesanan',
        'booking_cancelled' => '/driver',
        'trip_cancelled' => '/pesanan',
        'driver_approved' => '/driver',
        'driver_rejected' => '/driver/status',
        'trip_started' => '/notifikasi',
        'trip_completed' => '/notifikasi',
        'passenger_picked_up' => '/pesanan',
        'review_received' => '/driver',
    ];

    public static function present(DatabaseNotification $notification): array
    {
        $data = is_array($notification->data) ? $notification->data : [];
        $type = self::type($notification, $data);
        $title = self::text($data['title'] ?? null)
            ?? self::TITLES[$type]
            ?? 'Notifikasi';
        $message = self::text($data['message'] ?? null) ?? 'Anda memiliki notifikasi baru.';
        $url = self::safeInternalUrl($data['url'] ?? null) ?? (self::URLS[$type] ?? '/notifikasi');

        return [
            'id' => $notification->id,
            'type' => $type,
            'title' => self::redactSensitiveText($title),
            'message' => self::redactSensitiveText($message),
            'url' => $url,
            'read' => $notification->read_at !== null,
            'time' => $notification->created_at?->diffForHumans() ?? '',
            'booking_id' => is_numeric($data['booking_id'] ?? null) ? (int) $data['booking_id'] : null,
            'trip_id' => is_numeric($data['trip_id'] ?? null) ? (int) $data['trip_id'] : null,
        ];
    }

    public static function safeInternalUrl(mixed $url): ?string
    {
        if (
            ! is_string($url)
            || ! str_starts_with($url, '/')
            || str_starts_with($url, '//')
            || str_contains($url, '\\')
            || preg_match('/[\x00-\x1F\x7F]/', $url)
        ) {
            return null;
        }

        $parts = parse_url($url);

        if (
            $parts === false
            || isset($parts['scheme'])
            || isset($parts['host'])
            || isset($parts['user'])
            || isset($parts['query'])
            || isset($parts['fragment'])
            || preg_match('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $url)
            || preg_match('/(?<!\w)(?:\+?62|0)[0-9\s().-]{7,}(?!\w)/', $url)
        ) {
            return null;
        }

        return $url;
    }

    private static function type(DatabaseNotification $notification, array $data): string
    {
        $knownTypes = array_keys(self::TITLES);
        $dataType = $data['type'] ?? null;

        if (is_string($dataType) && in_array($dataType, $knownTypes, true)) {
            return $dataType;
        }

        $class = class_basename($notification->type);
        $legacyType = match ($class) {
            'BookingCreatedNotification' => 'booking_new',
            'BookingAcceptedNotification' => 'booking_accepted',
            'BookingRejectedNotification' => 'booking_rejected',
            'BookingCancelledByPassengerNotification' => 'booking_cancelled',
            'TripCancelledNotification' => 'trip_cancelled',
            'DriverStatusNotification' => ($data['status'] ?? null) === 'approved' ? 'driver_approved' : 'driver_rejected',
            'TripStartedNotification' => 'trip_started',
            'TripCompletedNotification' => 'trip_completed',
            'PenumpangSudahDijemput' => 'passenger_picked_up',
            'PerjalananSelesai' => 'trip_completed',
            'ReviewReceivedNotification' => 'review_received',
            default => null,
        };

        return $legacyType ?? (is_string($dataType) ? $dataType : 'legacy');
    }

    private static function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? $value : null;
    }

    private static function redactSensitiveText(string $text): string
    {
        $text = preg_replace('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', '[disamarkan]', $text) ?? $text;

        return preg_replace('/(?<!\w)(?:\+?62|0)[0-9\s().-]{7,}(?!\w)/', '[disamarkan]', $text) ?? $text;
    }
}
