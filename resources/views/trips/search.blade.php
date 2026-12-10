<x-public-layout title="Cari perjalanan">
    <x-slot name="header">
        <h1 class="text-2xl font-bold text-slate-900">Cari perjalanan antarkota</h1>
        <p class="mt-1 text-sm text-slate-600">Temukan driver dengan tujuan yang sesuai dengan rute Anda.</p>
    </x-slot>

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        @include('components.trip-search-form', ['showSort' => true])

        @if ($searched && $trips->isNotEmpty())
            <section aria-labelledby="search-results-heading">
                <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
                    <div>
                        <h2 id="search-results-heading" class="text-xl font-semibold">Hasil pencarian</h2>
                        <p class="text-sm text-slate-600">{{ $trips->total() }} perjalanan ditemukan dalam radius maksimal {{ $radiusKm }} km.</p>
                    </div>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    @foreach ($trips as $trip)
                        @php
                            $profile = $trip->driver->driverProfile;
                            $photoPath = $profile->car_photos[0] ?? null;
                            $photoUrl = is_string($photoPath) && \Illuminate\Support\Facades\Storage::disk('public')->exists($photoPath)
                                ? \Illuminate\Support\Facades\Storage::disk('public')->url($photoPath)
                                : null;
                            $driverName = $trip->driver->first_name;
                        @endphp

                        <article data-trip-id="{{ $trip->id }}" class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-slate-200">
                            <a href="{{ route('trips.show', $trip) }}" class="block">
                                @if ($photoUrl)
                                    <img src="{{ $photoUrl }}" alt="Foto mobil {{ $profile->vehicle_type }}" class="h-48 w-full object-cover">
                                @else
                                    <div class="flex h-48 items-center justify-center bg-gradient-to-br from-indigo-100 to-slate-200 text-sm font-medium text-slate-600">Foto mobil belum tersedia</div>
                                @endif
                            </a>
                            <div class="space-y-3 p-5">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h3 class="text-lg font-semibold">{{ $driverName }}</h3>
                                            @if ($trip->is_nearest ?? false)
                                                <span class="rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-800">Terdekat</span>
                                            @endif
                                        </div>
                                        <p class="text-sm text-slate-600">{{ $profile->vehicle_type }} {{ $profile->vehicle_model }}</p>
                                    </div>
                                    @if ($profile->total_reviews > 0)
                                        <x-rating-stars class="shrink-0" :rating="$profile->avg_rating" :review-count="$profile->total_reviews" />
                                    @else
                                        <span class="shrink-0 text-sm text-slate-500">Belum ada ulasan</span>
                                    @endif
                                </div>

                                <p class="font-semibold">{{ $trip->originCity->name }} <span aria-hidden="true">→</span> {{ $trip->destinationCity->name }}</p>
                                <div class="grid grid-cols-2 gap-2 text-sm text-slate-600">
                                    <p>Dibuka mulai {{ $trip->open_at->copy()->timezone(config('app.display_timezone'))->translatedFormat('d M Y H:i') }}</p>
                                    <p>{{ $trip->pickup_distance_label }}</p>
                                    <p>Rp{{ number_format((float) $trip->price_per_seat, 0, ',', '.') }} per kursi</p>
                                    <p>{{ $trip->available_seats }} kursi tersisa · {{ $trip->total_seats - $trip->available_seats }} dari {{ $trip->total_seats }} kursi terisi</p>
                                    <p>Berangkat saat driver siap</p>
                                </div>
                                <p class="text-sm font-medium {{ $trip->open_at->isFuture() ? 'text-amber-700' : 'text-green-700' }}">
                                    {{ $trip->open_at->isFuture() ? 'Dibuka pukul '.$trip->open_at->copy()->timezone(config('app.display_timezone'))->format('H:i') : 'Sedang menerima penumpang' }}
                                </p>
                                <div class="flex flex-wrap items-center gap-3">
                                    <a href="{{ route('trips.show', $trip) }}" class="inline-flex font-semibold text-indigo-700 hover:underline">Lihat detail →</a>
                                    @if ($trip->open_at->isFuture())
                                        <button type="button" disabled class="cursor-not-allowed rounded-md bg-slate-200 px-3 py-1.5 text-sm font-semibold text-slate-500">Pesan belum dibuka</button>
                                    @elseif (! auth()->check() || auth()->user()->role === 'passenger')
                                        <a href="{{ route('trips.bookings.create', $trip) }}" class="rounded-md bg-indigo-600 px-3 py-1.5 text-sm font-semibold text-white hover:bg-indigo-500">Pesan Kursi</a>
                                    @else
                                        <button type="button" disabled class="cursor-not-allowed rounded-md bg-slate-200 px-3 py-1.5 text-sm font-semibold text-slate-500">Pesan Kursi</button>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="mt-6">{{ $trips->links() }}</div>
            </section>
        @elseif ($searched)
            <section class="rounded-xl border border-amber-200 bg-amber-50 p-5 sm:p-6">
                <h2 class="text-lg font-semibold text-amber-950">Tidak ada perjalanan yang cocok pada tanggal ini</h2>
                <p class="mt-2 text-sm text-amber-900">Coba ganti tanggal mulai menerima penumpang, kurangi jumlah kursi, atau pilih kota asal yang lebih dekat. Kami juga menemukan perjalanan serupa pada tanggal berikut:</p>

                @if (count($alternateDates))
                    <ul class="mt-4 flex flex-wrap gap-2">
                        @foreach ($alternateDates as $alternateDate)
                            @php
                                $alternateUrl = route('trips.search', array_merge($filters, ['departure_date' => $alternateDate['date']]));
                            @endphp
                            <li>
                                <a href="{{ $alternateUrl }}" class="inline-flex rounded-md border border-amber-300 bg-white px-3 py-2 text-sm font-medium text-amber-950 hover:bg-amber-100">
                                    {{ \Illuminate\Support\Carbon::parse($alternateDate['date'])->translatedFormat('l, d F') }} · {{ $alternateDate['count'] }} perjalanan
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="mt-3 text-sm text-amber-900">Belum ada jadwal rute serupa yang tersedia. Silakan coba tanggal atau rute lain.</p>
                @endif
            </section>
        @endif
    </div>
</x-public-layout>
