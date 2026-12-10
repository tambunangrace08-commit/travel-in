<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">Pesanan Saya</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <x-auth-session-status :status="session('status')" />

            <section class="rounded-lg bg-white p-5 shadow-sm">
                <h3 class="text-lg font-semibold">Pesanan Aktif</h3>
                <div class="mt-4 space-y-4">
                    @forelse ($activeBookings as $booking)
                    @php
                        $trip = $booking->trip;
                    @endphp
                        <article class="rounded-md border border-slate-200 p-4">
                            <div class="flex flex-wrap items-start justify-between gap-4">
                                <div>
                                    <a href="{{ route('trips.show', $trip) }}" class="font-semibold text-indigo-700 hover:underline">
                                        {{ $trip->originCity->name }} → {{ $trip->destinationCity->name }}
                                    </a>
                                    <p class="mt-1 text-sm text-slate-600">
                                        Dibuka mulai {{ $trip->open_at->copy()->timezone(config('app.display_timezone'))->translatedFormat('d F Y H:i') }} · Berangkat saat driver siap
                                        · Driver {{ $booking->status === 'accepted' ? $trip->driver->name : $trip->driver->first_name }}
                                    </p>
                                    <p class="mt-1 text-sm text-slate-600">
                                        {{ $booking->seats }} kursi · Rp{{ number_format((float) $booking->total_price, 0, ',', '.') }}
                                        · Jemput: {{ $booking->pickup_address ?: $booking->pickup_note }}
                                    </p>
                                    @if ($booking->pickup_note)
                                        <p class="mt-1 text-sm text-slate-600">Patokan: {{ $booking->pickup_note }}</p>
                                    @endif
                                    @if ($booking->pickup_lat !== null && $booking->pickup_lng !== null)
                                        <div class="mt-3 max-w-md">
                                            @if ($booking->status === 'accepted')
                                                <x-booking-route-navigation
                                                    :pickup-latitude="$booking->pickup_lat"
                                                    :pickup-longitude="$booking->pickup_lng"
                                                    :origin-latitude="$trip->driver_lat ?? $trip->originCity->latitude"
                                                    :origin-longitude="$trip->driver_lng ?? $trip->originCity->longitude"
                                                    :driver-location-missing="$trip->driver_lat === null || $trip->driver_lng === null"
                                                    :routing-url="config('travelin.routing_service_url')"
                                                />
                                            @else
                                                <x-pickup-map-preview :latitude="$booking->pickup_lat" :longitude="$booking->pickup_lng" />
                                            @endif
                                        </div>
                                    @endif
                                </div>
                                <span class="rounded-full px-3 py-1 text-sm font-semibold {{ $booking->status === 'accepted' ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $booking->status === 'accepted' ? 'Diterima' : 'Menunggu driver' }}
                                </span>
                            </div>

                            <x-booking-journey-tracker :booking="$booking" />

                            @if ($booking->status === 'accepted' && $booking->getAttribute('contact_phone'))
                                <div class="mt-4 rounded-md bg-green-50 p-3 text-sm text-green-900">
                                    <p class="font-semibold">Kontak driver</p>
                                    <p>{{ $booking->getAttribute('contact_name') }} · {{ $booking->getAttribute('contact_phone') }}</p>
                                </div>
                            @endif

                            @if (in_array($booking->status, ['pending', 'accepted'], true) && ! in_array($trip->status, ['ongoing', 'completed', 'cancelled'], true))
                                <form
                                    method="POST"
                                    action="{{ route('bookings.cancel', $booking) }}"
                                    class="mt-4"
                                    onsubmit="return confirm('Batalkan pesanan ini? Kursi akan dikembalikan ke perjalanan.')"
                                >
                                    @csrf
                                    @method('PATCH')
                                    <button class="text-sm font-semibold text-red-700 hover:underline">Batalkan pesanan</button>
                                </form>
                            @endif
                        </article>
                    @empty
                        <p class="rounded-md bg-slate-50 p-4 text-sm text-slate-600">Belum ada pesanan aktif.</p>
                    @endforelse
                </div>
                <div class="mt-4">{{ $activeBookings->links() }}</div>
            </section>

            <section class="rounded-lg bg-white p-5 shadow-sm">
                <h3 class="text-lg font-semibold">Riwayat Pesanan</h3>
                <div class="mt-4 space-y-4">
                @php
                    $reviewModalOpened = false;
                @endphp
                    @forelse ($historyBookings as $booking)
                    @php
                        $trip = $booking->trip;
                    @endphp
                        @php
                            $openReviewModal = $booking->status === 'completed' && ! $booking->review && ! $reviewModalOpened;
                            if ($openReviewModal) {
                                $reviewModalOpened = true;
                            }
                        @endphp
                        <article class="rounded-md border border-slate-200 p-4">
                            <div class="flex flex-wrap items-start justify-between gap-4">
                                <div>
                                    <a href="{{ route('trips.show', $trip) }}" class="font-semibold text-indigo-700 hover:underline">
                                        {{ $trip->originCity->name }} → {{ $trip->destinationCity->name }}
                                    </a>
                                    <p class="mt-1 text-sm text-slate-600">
                                        Dibuka mulai {{ $trip->open_at->copy()->timezone(config('app.display_timezone'))->translatedFormat('d F Y H:i') }} · Berangkat saat driver siap · Driver
                                        {{ in_array($booking->status, ['accepted', 'completed'], true) ? $trip->driver->name : $trip->driver->first_name }}
                                    </p>
                                    <p class="mt-1 text-sm text-slate-600">{{ $booking->seats }} kursi · Rp{{ number_format((float) $booking->total_price, 0, ',', '.') }}</p>
                                    @if ($booking->rejection_reason)
                                        <p class="mt-2 text-sm text-red-700">Alasan penolakan: {{ $booking->rejection_reason }}</p>
                                    @endif
                                </div>
                                <span class="rounded-full bg-slate-100 px-3 py-1 text-sm font-semibold text-slate-700">
                                    {{ [
                                        'rejected' => 'Ditolak',
                                        'cancelled' => 'Dibatalkan',
                                        'completed' => 'Selesai',
                                    ][$booking->status] ?? $booking->status }}
                                </span>
                            </div>
                            @if ($booking->status === 'completed')
                                <x-booking-journey-tracker :booking="$booking" :auto-open="$openReviewModal" />
                                @if ($booking->review)
                                    <div class="mt-3">
                                        <x-rating-stars :rating="$booking->review->rating" />
                                    </div>
                                @endif
                            @endif
                        </article>
                    @empty
                        <p class="rounded-md bg-slate-50 p-4 text-sm text-slate-600">Belum ada riwayat pesanan.</p>
                    @endforelse
                </div>
                <div class="mt-4">{{ $historyBookings->links() }}</div>
            </section>
        </div>
    </div>
</x-app-layout>
