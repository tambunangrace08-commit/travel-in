<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Support\NotificationPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        $notifications = $request->user()->notifications()->latest()->limit(5)->get();

        return response()->json([
            'unread_count' => $request->user()->unreadNotifications()->count(),
            'notifications' => $notifications->map(
                fn (DatabaseNotification $notification): array => collect(NotificationPresenter::present($notification))
                    ->only(['id', 'title', 'message', 'url', 'read', 'time'])
                    ->all(),
            ),
        ]);
    }

    public function index(Request $request): View
    {
        $notifications = $request->user()->notifications()->latest()->paginate(15);
        $items = $notifications->getCollection();
        $bookingIds = $items
            ->filter(fn (DatabaseNotification $notification): bool => NotificationPresenter::present($notification)['type'] === 'booking_new')
            ->map(fn (DatabaseNotification $notification): ?int => NotificationPresenter::present($notification)['booking_id'])
            ->filter()
            ->unique()
            ->values();
        $isActiveDriver = $request->user()->role === 'driver'
            && $request->user()->driverProfile?->status === 'approved'
            && ! $request->user()->is_suspended;
        $bookings = $bookingIds->isEmpty() || ! $isActiveDriver
            ? collect()
            : Booking::query()
                ->with('trip:id,driver_id,origin_city_id', 'trip.originCity:id,name,latitude,longitude')
                ->whereIn('id', $bookingIds)
                ->whereHas('trip', fn ($query) => $query->where('driver_id', $request->user()->id))
                ->get(['id', 'trip_id', 'passenger_id', 'status', 'pickup_lat', 'pickup_lng', 'pickup_address'])
                ->keyBy('id');
        $canRespond = $isActiveDriver;

        $notifications->setCollection($items->map(function (DatabaseNotification $notification) use ($bookings, $canRespond): array {
            $item = NotificationPresenter::present($notification);
            $booking = $bookings->get($item['booking_id']);
            $item['booking_status'] = $booking?->status;
            $item['can_respond'] = $canRespond && $booking?->status === 'pending';
            $item['pickup_address'] = $booking?->status === 'accepted'
                ? $booking->pickup_address
                : ($booking ? 'Titik jemput di sekitar '.$booking->trip->originCity->name : null);
            $item['pickup_lat'] = $booking?->status === 'accepted' ? $booking->pickup_lat : null;
            $item['pickup_lng'] = $booking?->status === 'accepted' ? $booking->pickup_lng : null;

            return $item;
        }));

        return view('notifications.index', [
            'notifications' => $notifications,
            'isAdmin' => $request->user()->role === 'admin',
            'hasUnread' => $request->user()->unreadNotifications()->exists(),
        ]);
    }

    public function markRead(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return back();
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('status', 'Semua notifikasi ditandai sudah dibaca.');
    }

    public function open(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $data = is_array($notification->data) ? $notification->data : [];
        $url = NotificationPresenter::safeInternalUrl($data['url'] ?? null);

        abort_if($url === null, 404);

        $notification->markAsRead();

        return redirect($url);
    }
}
