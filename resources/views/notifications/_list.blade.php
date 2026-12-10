<div class="py-8">
    <div class="mx-auto max-w-4xl space-y-5 px-4 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-bold text-gray-900">Notifikasi</h1>
            @if ($hasUnread)
                <form method="POST" action="{{ route('notifications.mark-all-read') }}">
                    @csrf
                    @method('PATCH')
                    <button class="rounded-md border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Tandai semua dibaca
                    </button>
                </form>
            @endif
        </div>

        <div class="overflow-hidden rounded-lg bg-white shadow-sm">
            @forelse ($notifications as $notification)
                <article class="border-b border-gray-100 p-5 last:border-b-0 {{ $notification['read'] ? '' : 'border-l-4 border-l-indigo-600 bg-indigo-50/50' }}">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('notifications.open', $notification['id']) }}" class="font-semibold text-gray-900 hover:text-indigo-700">
                                {{ $notification['title'] }}
                            </a>
                            <p class="mt-1 text-sm text-gray-700">{{ $notification['message'] }}</p>
                            <p class="mt-2 text-xs text-gray-500">{{ $notification['time'] }}</p>
                        </div>
                        @if (! $notification['read'])
                            <span class="rounded-full bg-indigo-100 px-2.5 py-1 text-xs font-semibold text-indigo-800">Belum dibaca</span>
                        @endif
                    </div>

                    @if ($notification['type'] === 'booking_new')
                        @if ($notification['pickup_address'])
                            <p class="mt-3 text-sm text-gray-700">Titik jemput: {{ $notification['pickup_address'] }}</p>
                        @endif
                        @if ($notification['booking_status'] === 'accepted' && $notification['pickup_lat'] !== null && $notification['pickup_lng'] !== null)
                            <div class="mt-3">
                                <x-pickup-map-preview :latitude="$notification['pickup_lat']" :longitude="$notification['pickup_lng']" />
                            </div>
                        @endif
                        @if ($notification['can_respond'])
                            <div class="mt-4 flex flex-wrap gap-2">
                                <form method="POST" action="{{ route('driver.bookings.accept', $notification['booking_id']) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button class="rounded-md bg-green-700 px-4 py-2 text-sm font-semibold text-white hover:bg-green-600">Terima</button>
                                </form>
                                <form method="POST" action="{{ route('driver.bookings.reject', $notification['booking_id']) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button class="rounded-md bg-red-700 px-4 py-2 text-sm font-semibold text-white hover:bg-red-600">Tolak</button>
                                </form>
                            </div>
                        @elseif ($notification['booking_status'])
                            <p class="mt-3 text-sm font-medium text-gray-600">
                                Status pesanan:
                                {{ ['pending' => 'Menunggu', 'accepted' => 'Diterima', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan'][$notification['booking_status']] ?? $notification['booking_status'] }}
                            </p>
                        @endif
                    @endif

                    @if (! $notification['read'])
                        <form method="POST" action="{{ route('notifications.mark-read', $notification['id']) }}" class="mt-3">
                            @csrf
                            @method('PATCH')
                            <button class="text-sm font-medium text-indigo-700 hover:underline">Tandai sudah dibaca</button>
                        </form>
                    @endif
                </article>
            @empty
                <p class="p-6 text-sm text-gray-600">Belum ada notifikasi.</p>
            @endforelse
        </div>

        {{ $notifications->links() }}
    </div>
</div>
