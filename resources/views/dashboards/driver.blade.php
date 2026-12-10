<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">Dashboard Driver</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <x-auth-session-status :status="session('status')" />
            @if ($errors->any())
                <div class="rounded-md bg-red-50 p-4 text-red-800">
                    <ul class="list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <section class="flex flex-wrap items-center justify-between gap-5 rounded-lg bg-white p-5 shadow-sm">
                <div>
                    <h3 class="font-semibold text-slate-900">Terima pesanan otomatis</h3>
                    <p class="mt-1 text-sm text-slate-600">Pesanan baru langsung diterima saat fitur ini aktif.</p>
                </div>
                <form method="POST" action="{{ route('driver.auto-accept') }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="auto_accept" value="0">
                    <label class="inline-flex cursor-pointer items-center gap-3">
                        <span class="text-sm font-medium">{{ $profile->auto_accept ? 'Aktif' : 'Nonaktif' }}</span>
                        <input
                            type="checkbox"
                            name="auto_accept"
                            value="1"
                            class="h-5 w-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                            @checked($profile->auto_accept)
                            onchange="this.form.submit()"
                        >
                    </label>
                </form>
            </section>

            <section class="grid gap-4 sm:grid-cols-2">
                <div class="rounded-lg bg-white p-5 shadow-sm">
                    <p class="text-sm text-slate-500">Rata-rata rating</p>
                    @if ($profile->total_reviews > 0)
                        <x-rating-stars class="mt-1 text-2xl" :rating="$profile->avg_rating" />
                    @else
                        <p class="mt-1 text-sm text-slate-500">Belum ada ulasan</p>
                    @endif
                </div>
                <div class="rounded-lg bg-white p-5 shadow-sm">
                    <p class="text-sm text-slate-500">Jumlah ulasan</p>
                    <p class="mt-1 text-2xl font-bold">{{ $profile->total_reviews }}</p>
                </div>
            </section>

            <section class="rounded-lg bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-semibold">Perjalanan Saya</h3>
                        <p class="text-sm text-slate-500">Kelola tujuan dan jadwal perjalanan Anda.</p>
                    </div>
                    <a href="{{ route('driver.trips.create') }}" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Buat Perjalanan Baru</a>
                </div>

                <h4 class="mb-3 mt-6 font-semibold">Aktif</h4>
                <div class="space-y-3">
                    @forelse ($activeTrips as $trip)
                        <article class="rounded-md border border-slate-200 p-4">
                            <div class="flex flex-wrap items-start justify-between gap-4">
                                <div>
                                    <p class="font-semibold">{{ $trip->originCity->name }} → {{ $trip->destinationCity->name }}</p>
                                    <p class="mt-1 text-sm text-slate-600">
                                        Dibuka mulai {{ $trip->open_at->copy()->timezone(config('app.display_timezone'))->format('d/m/Y H:i') }} · Berangkat saat driver siap
                                        · Rp{{ number_format((float) $trip->price_per_seat, 0, ',', '.') }} per kursi
                                    </p>
                                    <p class="mt-1 text-sm text-slate-600">Kursi tersedia: {{ $trip->available_seats }} · {{ $trip->total_seats - $trip->available_seats }} dari {{ $trip->total_seats }} kursi terisi</p>
                                </div>
                                <span class="rounded-full bg-indigo-50 px-3 py-1 text-sm font-medium text-indigo-800">
                                    {{ ['open' => 'Tersedia', 'full' => 'Penuh', 'ongoing' => 'Dalam Perjalanan', 'completed' => 'Selesai'][$trip->status] ?? $trip->status }}
                                </span>
                            </div>

                            @if (in_array($trip->status, ['open', 'full'], true))
                                <div class="mt-4 flex flex-wrap gap-4 border-t pt-3">
                                    @if ($trip->open_at->isFuture())
                                        <span class="text-sm text-slate-500">Mulai Perjalanan tersedia setelah waktu buka.</span>
                                    @else
                                        <form method="POST" action="{{ route('driver.trips.start', $trip) }}" onsubmit="return confirm('Mulai perjalanan dengan {{ $trip->accepted_bookings_count }} penumpang diterima? {{ $trip->pending_bookings_count }} pesanan menunggu akan otomatis ditolak.')">
                                            @csrf
                                            @method('PATCH')
                                            <button class="text-sm font-semibold text-indigo-700 hover:underline">Mulai Perjalanan</button>
                                        </form>
                                    @endif
                                    <a class="text-sm font-medium text-indigo-700 hover:underline" href="{{ route('driver.trips.edit', $trip) }}">Edit perjalanan</a>
                                    <form method="POST" action="{{ route('driver.trips.cancel', $trip) }}" onsubmit="return confirm('Batalkan perjalanan ini? Semua pesanan aktif juga akan dibatalkan.')">
                                        @csrf
                                        @method('PATCH')
                                        <button class="text-sm font-medium text-red-700 hover:underline">Batalkan perjalanan</button>
                                    </form>
                                </div>
                            @elseif ($trip->status === 'ongoing')
                                @if ($trip->undelivered_bookings_count === 0)
                                    <form method="POST" action="{{ route('driver.trips.complete', $trip) }}" class="mt-4 border-t pt-3" onsubmit="return confirm('Selesaikan perjalanan ini?')">
                                        @csrf
                                        @method('PATCH')
                                        <label class="mb-2 inline-flex items-center gap-2 text-sm text-slate-600">
                                            <input type="checkbox" name="confirm" value="1" required class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                            Saya memastikan perjalanan sudah selesai
                                        </label>
                                        <br>
                                        <button class="text-sm font-semibold text-green-700 hover:underline">Selesaikan Perjalanan</button>
                                    </form>
                                @else
                                    <p class="mt-4 border-t pt-3 text-sm text-slate-600">Selesaikan setiap perjalanan penumpang sebelum menutup perjalanan ini.</p>
                                @endif
                            @endif
                        </article>
                    @empty
                        <p class="rounded-md bg-slate-50 p-4 text-sm text-slate-600">Belum ada perjalanan aktif.</p>
                    @endforelse
                </div>
                <div class="mt-4">{{ $activeTrips->links() }}</div>
            </section>

            <section class="rounded-lg bg-white p-5 shadow-sm">
                <h3 class="text-lg font-semibold">Ulasan terbaru</h3>
                <div class="mt-4 space-y-4">
                    @forelse ($recentReviews as $review)
                        <article class="border-b border-slate-100 pb-4 last:border-0 last:pb-0">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="font-medium">{{ $review->masked_passenger_name }}</p>
                                <x-rating-stars :rating="$review->rating" />
                            </div>
                            @if ($review->comment)
                                <p class="mt-2 whitespace-pre-line text-sm text-slate-600">{{ $review->comment }}</p>
                            @endif
                            <p class="mt-1 text-xs text-slate-500">{{ $review->created_at->diffForHumans() }}</p>
                        </article>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada ulasan.</p>
                    @endforelse
                </div>
            </section>

            <section class="rounded-lg bg-white p-5 shadow-sm">
                <h3 class="text-lg font-semibold">Riwayat Perjalanan</h3>
                <div class="mt-4 space-y-3">
                    @forelse ($pastTrips as $trip)
                        <article class="flex flex-wrap items-center justify-between gap-3 rounded-md border border-slate-200 p-4">
                            <div>
                                <p class="font-semibold">{{ $trip->originCity->name }} → {{ $trip->destinationCity->name }}</p>
                                <p class="mt-1 text-sm text-slate-600">Dibuka mulai {{ $trip->open_at->copy()->timezone(config('app.display_timezone'))->format('d/m/Y H:i') }} · Berangkat saat driver siap</p>
                            </div>
                            <span class="text-sm font-medium">{{ $trip->status === 'completed' ? 'Selesai' : 'Dibatalkan' }}</span>
                        </article>
                    @empty
                        <p class="rounded-md bg-slate-50 p-4 text-sm text-slate-600">Belum ada perjalanan di riwayat.</p>
                    @endforelse
                </div>
                <div class="mt-4">{{ $pastTrips->links() }}</div>
            </section>

            <section class="rounded-lg bg-white p-5 shadow-sm">
                <h3 class="text-lg font-semibold">Pesanan Masuk</h3>
                <div class="mt-4 space-y-4">
                    @forelse ($incomingBookings as $booking)
                        @php
                            $mapsUrl = $booking->pickup_lat !== null && $booking->pickup_lng !== null
                                ? 'https://www.google.com/maps/dir/?api=1&destination='.urlencode($booking->pickup_lat.','.$booking->pickup_lng).'&travelmode=driving'
                                : null;
                            $contactPhone = $booking->getAttribute('contact_phone');
                            $whatsappPhone = is_string($contactPhone)
                                ? preg_replace('/[\s-]+/', '', $contactPhone)
                                : null;
                            $journeyStatus = $booking->journey_status;
                            if (! ($journeyStatus instanceof \App\Enums\StatusPerjalanan)) {
                                $journeyStatus = \App\Enums\StatusPerjalanan::MenungguDriver;
                            }
                            if (is_string($whatsappPhone)) {
                                $whatsappPhone = ltrim($whatsappPhone, '+');
                                if (str_starts_with($whatsappPhone, '0')) {
                                    $whatsappPhone = '62'.substr($whatsappPhone, 1);
                                }
                            }
                        @endphp
                        <article class="rounded-md border border-slate-200 p-4">
                            <div class="flex flex-wrap items-start justify-between gap-4">
                                <div>
                                    <p class="font-semibold">
                                        {{ in_array($booking->status, ['accepted', 'completed'], true) ? $booking->passenger->name : $booking->passenger->first_name }}
                                        · {{ $booking->seats }} kursi
                                    </p>
                                    <p class="mt-1 text-sm text-slate-600">
                                        {{ $booking->trip->originCity->name }} → {{ $booking->trip->destinationCity->name }}
                                        · Dibuka mulai {{ $booking->trip->open_at->copy()->timezone(config('app.display_timezone'))->translatedFormat('d F Y H:i') }} · Berangkat saat driver siap
                                    </p>
                                    <p class="mt-1 text-sm text-slate-600">
                                        {{ $booking->seats }} kursi · Total Rp{{ number_format((float) $booking->total_price, 0, ',', '.') }}
                                    </p>
                                    <p class="mt-1 text-sm text-slate-600">
                                        Titik jemput: {{ $booking->pickup_address ?: 'Alamat belum tersedia' }}
                                    </p>
                                    @if ($booking->pickup_note)
                                        <p class="mt-1 text-sm text-slate-600">Patokan/catatan jemput: {{ $booking->pickup_note }}</p>
                                    @endif

                                    @if ($booking->trip->driver_lat === null || $booking->trip->driver_lng === null)
                                        <p class="mt-2 text-sm text-amber-800">
                                            Lokasi Anda belum diatur.
                                            <a href="{{ route('driver.location') }}" class="font-semibold underline">Atur lokasi</a>
                                        </p>
                                    @elseif ($booking->getAttribute('driver_pickup_distance_label'))
                                        <p class="mt-2 text-sm font-medium text-slate-700">
                                            {{ $booking->getAttribute('driver_pickup_distance_label') }}
                                            · {{ $booking->getAttribute('driver_pickup_duration_label') }}
                                        </p>
                                        <p class="text-xs text-slate-500">Jarak garis lurus, rute sebenarnya bisa lebih jauh.</p>
                                    @endif

                                    @if ($booking->getAttribute('pickup_to_destination_distance_label'))
                                        <p class="mt-1 text-sm text-slate-600">
                                            {{ $booking->getAttribute('pickup_to_destination_distance_label') }}
                                        </p>
                                    @endif

                                    @if ($booking->pickup_lat !== null && $booking->pickup_lng !== null)
                                        <x-driver-booking-location-map
                                            :pickup-latitude="$booking->pickup_lat"
                                            :pickup-longitude="$booking->pickup_lng"
                                            :driver-latitude="$booking->trip->driver_lat"
                                            :driver-longitude="$booking->trip->driver_lng"
                                        />
                                        <a
                                            href="{{ $mapsUrl }}"
                                            target="_blank"
                                            rel="noopener"
                                            class="mt-3 inline-flex rounded-md bg-indigo-600 px-3 py-1.5 text-sm font-semibold text-white hover:bg-indigo-500"
                                        >
                                            {{ $booking->status === 'pending' ? 'Lihat rute di Google Maps' : 'Buka rute langsung di Google Maps' }}
                                        </a>
                                    @endif

                                    @if ($booking->notes)
                                        <p class="mt-1 text-sm text-slate-600">Catatan: {{ $booking->notes }}</p>
                                    @endif
                                </div>
                                <span class="rounded-full px-3 py-1 text-sm font-semibold {{ $booking->status === 'completed' ? 'bg-blue-100 text-blue-800' : ($booking->status === 'accepted' ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800') }}">
                                    {{ ['completed' => 'Selesai', 'accepted' => 'Diterima', 'pending' => 'Menunggu'][$booking->status] ?? $booking->status }}
                                </span>
                            </div>

                            @if (in_array($booking->status, ['accepted', 'completed'], true))
                                <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-4">
                                    <div class="flex flex-wrap items-center justify-between gap-3">
                                        <div>
                                            <p class="text-sm font-semibold text-slate-700">Status perjalanan penumpang</p>
                                            <p class="mt-1 text-sm text-slate-600">
                                                {{ $booking->pickup_address ?: 'Lokasi jemput belum tersedia' }}
                                                → {{ $booking->trip->destinationCity->name }}
                                            </p>
                                        </div>
                                        <span
                                            class="rounded-full px-3 py-1 text-sm font-semibold"
                                            style="color: {{ $journeyStatus->badgeColor() }}; background-color: color-mix(in srgb, {{ $journeyStatus->badgeColor() }} 12%, white)"
                                        >
                                            {{ $journeyStatus->label() }}
                                        </span>
                                    </div>
                                    <div class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-xs text-slate-600">
                                        @if ($booking->driver_menuju_lokasi_at)
                                            <span>Driver menuju lokasi: {{ $booking->driver_menuju_lokasi_at->timezone(config('app.display_timezone'))->translatedFormat('d M Y, H:i') }}</span>
                                        @endif
                                        @if ($booking->dijemput_at)
                                            <span>Dijemput: {{ $booking->dijemput_at->timezone(config('app.display_timezone'))->translatedFormat('d M Y, H:i') }}</span>
                                        @endif
                                        @if ($booking->diantar_at)
                                            <span>Diantar: {{ $booking->diantar_at->timezone(config('app.display_timezone'))->translatedFormat('d M Y, H:i') }}</span>
                                        @endif
                                    </div>

                                    @if ($booking->status === 'completed' || $journeyStatus === \App\Enums\StatusPerjalanan::SudahDiantar)
                                        <p class="mt-4 inline-flex rounded-lg bg-green-100 px-4 py-2 text-sm font-bold text-green-800">
                                            Perjalanan Selesai
                                        </p>
                                    @elseif ($booking->status === 'accepted' && in_array($journeyStatus, [\App\Enums\StatusPerjalanan::MenungguDriver, \App\Enums\StatusPerjalanan::DriverMenujuLokasi], true))
                                        <div x-data="{ confirmOpen: false, loading: false }" class="mt-4">
                                            <button
                                                type="button"
                                                @click="confirmOpen = true"
                                                class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-[#0F4C81] px-5 py-3 font-semibold text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-[#0b3c67] sm:w-auto"
                                            >
                                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m6-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm8-3v6m-3-3h6" />
                                                </svg>
                                                Sudah Dijemput
                                            </button>
                                            <div
                                                x-cloak
                                                x-show="confirmOpen"
                                                x-transition.opacity
                                                @keydown.escape.window="if (!loading) confirmOpen = false"
                                                @click.self="if (!loading) confirmOpen = false"
                                                class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/50 p-4"
                                                role="dialog"
                                                aria-modal="true"
                                                aria-labelledby="pickup-confirm-{{ $booking->id }}"
                                            >
                                                <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                                                    <h4 id="pickup-confirm-{{ $booking->id }}" class="text-lg font-bold text-[#0F4C81]">Konfirmasi penumpang sudah dijemput?</h4>
                                                    <p class="mt-2 text-sm text-slate-600">Pastikan penumpang sudah berada di kendaraan sebelum melanjutkan.</p>
                                                    @if (in_array($booking->trip->status, ['open', 'full'], true))
                                                        <p class="mt-2 text-sm text-amber-800">Perjalanan akan dimulai dan pesanan lain yang masih menunggu akan ditolak.</p>
                                                    @endif
                                                    <div class="mt-5 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                                                        <button type="button" @click="confirmOpen = false" class="min-h-11 rounded-xl border border-slate-300 px-4 py-2 font-semibold text-slate-700" x-bind:disabled="loading">Kembali</button>
                                                        <form method="POST" action="{{ route('driver.bookings.picked-up', $booking) }}" @submit="loading = true">
                                                            @csrf
                                                            @method('PATCH')
                                                            <button type="submit" class="min-h-11 w-full rounded-xl bg-[#0F4C81] px-4 py-2 font-semibold text-white disabled:opacity-60 sm:w-auto" x-bind:disabled="loading" x-text="loading ? 'Memproses...' : 'Ya, sudah dijemput'"></button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @elseif ($booking->status === 'accepted' && $journeyStatus === \App\Enums\StatusPerjalanan::SudahDijemput)
                                        <div x-data="{ confirmOpen: false, loading: false }" class="mt-4">
                                            <button
                                                type="button"
                                                @click="confirmOpen = true"
                                                class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-green-700 px-5 py-3 font-semibold text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-green-800 sm:w-auto"
                                            >
                                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m5 12 4 4L19 6M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Z" />
                                                </svg>
                                                Sudah Diantar
                                            </button>
                                            <div
                                                x-cloak
                                                x-show="confirmOpen"
                                                x-transition.opacity
                                                @keydown.escape.window="if (!loading) confirmOpen = false"
                                                @click.self="if (!loading) confirmOpen = false"
                                                class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/50 p-4"
                                                role="dialog"
                                                aria-modal="true"
                                                aria-labelledby="dropoff-confirm-{{ $booking->id }}"
                                            >
                                                <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                                                    <h4 id="dropoff-confirm-{{ $booking->id }}" class="text-lg font-bold text-[#0F4C81]">Konfirmasi penumpang sudah sampai tujuan?</h4>
                                                    <p class="mt-2 text-sm text-slate-600">Tindakan ini menyelesaikan pesanan penumpang dan membuka opsi rating.</p>
                                                    <div class="mt-5 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                                                        <button type="button" @click="confirmOpen = false" class="min-h-11 rounded-xl border border-slate-300 px-4 py-2 font-semibold text-slate-700" x-bind:disabled="loading">Kembali</button>
                                                        <form method="POST" action="{{ route('driver.bookings.dropped-off', $booking) }}" @submit="loading = true">
                                                            @csrf
                                                            @method('PATCH')
                                                            <button type="submit" class="min-h-11 w-full rounded-xl bg-green-700 px-4 py-2 font-semibold text-white disabled:opacity-60 sm:w-auto" x-bind:disabled="loading" x-text="loading ? 'Memproses...' : 'Ya, sudah sampai'"></button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endif

                            @if ($booking->status === 'accepted')
                                <div class="mt-4 rounded-md bg-green-50 p-3 text-sm text-green-900">
                                    <p class="font-semibold">Kontak penumpang</p>
                                    <p>{{ $booking->getAttribute('contact_name') ?? $booking->passenger->name }}</p>
                                    @if (is_string($contactPhone) && $contactPhone !== '')
                                        <p class="mt-1">{{ $contactPhone }}</p>
                                        <div class="mt-3 flex flex-wrap gap-2">
                                            <a href="https://wa.me/{{ $whatsappPhone }}" target="_blank" rel="noopener" class="rounded-md border border-green-700 px-3 py-1.5 font-semibold text-green-800 hover:bg-green-100">WhatsApp</a>
                                        </div>
                                    @else
                                        <p class="mt-1">Penumpang belum mengisi nomor telepon.</p>
                                    @endif
                                    <p class="mt-2 text-xs">Hubungi penumpang saat Anda sudah tiba di titik jemput.</p>
                                </div>
                            @elseif ($booking->status === 'pending')
                                <p class="mt-3 text-xs text-slate-500">Nomor telepon tampil setelah Anda menerima pesanan.</p>
                                <div class="mt-4 flex flex-wrap items-end gap-3 border-t border-slate-100 pt-4">
                                    <form method="POST" action="{{ route('driver.bookings.accept', $booking) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button class="rounded-md bg-green-700 px-4 py-2 text-sm font-semibold text-white hover:bg-green-600">Terima</button>
                                    </form>
                                    <form method="POST" action="{{ route('driver.bookings.reject', $booking) }}" class="flex flex-wrap items-end gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <div>
                                            <label for="reason-{{ $booking->id }}" class="block text-xs font-medium text-slate-600">Alasan penolakan (opsional)</label>
                                            <input id="reason-{{ $booking->id }}" name="reason" maxlength="500" class="mt-1 rounded-md border-slate-300 text-sm" placeholder="Tulis alasan">
                                        </div>
                                        <button class="rounded-md bg-red-700 px-4 py-2 text-sm font-semibold text-white hover:bg-red-600">Tolak</button>
                                    </form>
                                </div>
                            @endif
                        </article>
                    @empty
                        <p class="rounded-md bg-slate-50 p-4 text-sm text-slate-600">Belum ada pesanan masuk.</p>
                    @endforelse
                </div>
                <div class="mt-4">{{ $incomingBookings->links() }}</div>
            </section>
        </div>
    </div>
</x-app-layout>
