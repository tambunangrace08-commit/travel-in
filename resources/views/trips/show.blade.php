<x-public-layout title="Detail perjalanan">
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-sm font-medium text-indigo-700">Detail perjalanan</p>
                <h1 class="mt-1 text-2xl font-bold text-slate-900">{{ $trip->originCity->name }} <span aria-hidden="true">→</span> {{ $trip->destinationCity->name }}</h1>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-sm font-semibold text-slate-700">
                {{ [
                    'open' => 'Tersedia',
                    'full' => 'Penuh',
                    'ongoing' => 'Dalam Perjalanan',
                    'completed' => 'Selesai',
                    'cancelled' => 'Dibatalkan',
                ][$trip->status] ?? 'Tidak tersedia' }}
            </span>
        </div>
    </x-slot>

    <div class="mx-auto grid max-w-7xl gap-6 px-4 py-8 sm:px-6 lg:grid-cols-[minmax(0,1fr)_20rem] lg:px-8">
        <div class="space-y-6">
            <section class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-slate-200">
                @if ($carPhotoUrls->isNotEmpty())
                    <div x-data="{ activeIndex: 0, lightboxOpen: false, photos: @js($carPhotoUrls->all()) }" @keydown.escape.window="lightboxOpen = false">
                        <div class="relative">
                            <button type="button" class="block w-full" aria-label="Perbesar foto mobil" @click="lightboxOpen = true">
                                <img :src="photos[activeIndex]" alt="Foto mobil driver" class="h-64 w-full object-cover sm:h-96">
                            </button>
                            @if ($carPhotoUrls->count() > 1)
                                <button type="button" aria-label="Foto sebelumnya" class="absolute left-3 top-1/2 rounded-full bg-white/90 p-2 shadow" @click="activeIndex = (activeIndex + photos.length - 1) % photos.length">‹</button>
                                <button type="button" aria-label="Foto berikutnya" class="absolute right-3 top-1/2 rounded-full bg-white/90 p-2 shadow" @click="activeIndex = (activeIndex + 1) % photos.length">›</button>
                                <div class="flex gap-2 overflow-x-auto p-3">
                                    @foreach ($carPhotoUrls as $index => $photoUrl)
                                        <button type="button" class="shrink-0 overflow-hidden rounded-md ring-2 ring-transparent focus:ring-indigo-500" aria-label="Pilih foto {{ $index + 1 }}" @click="activeIndex = {{ $index }}">
                                            <img src="{{ $photoUrl }}" alt="" class="h-16 w-24 object-cover">
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                        <div x-show="lightboxOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/90 p-4" @click.self="lightboxOpen = false">
                            <button type="button" class="absolute right-5 top-5 rounded-full bg-white px-4 py-2 font-semibold text-slate-900" aria-label="Tutup foto" @click="lightboxOpen = false">Tutup</button>
                            <img :src="photos[activeIndex]" alt="Foto mobil diperbesar" class="max-h-[85vh] max-w-full object-contain">
                        </div>
                    </div>
                @else
                    <div class="flex h-64 items-center justify-center bg-gradient-to-br from-indigo-100 to-slate-200 text-sm font-medium text-slate-600 sm:h-96">Foto mobil belum tersedia</div>
                @endif
            </section>

            <section class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200 sm:p-6">
                <h2 class="text-lg font-semibold">Informasi driver</h2>
                <div class="mt-4 flex items-center gap-4">
                    @if ($driverPhotoUrl)
                        <img src="{{ $driverPhotoUrl }}" alt="Foto driver {{ $driverName }}" class="h-16 w-16 rounded-full object-cover">
                    @else
                        <div class="flex h-16 w-16 items-center justify-center rounded-full bg-indigo-100 text-lg font-bold text-indigo-700">{{ mb_substr($driverName, 0, 1) }}</div>
                    @endif
                    <div>
                        <p class="font-semibold">{{ $driverName }}</p>
                        @if ($profile && $profile->total_reviews > 0)
                            <x-rating-stars class="mt-1" :rating="$profile->avg_rating" :review-count="$profile->total_reviews" />
                        @else
                            <p class="mt-1 text-sm text-slate-500">Belum ada ulasan</p>
                        @endif
                    </div>
                </div>
            </section>

            <section class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200 sm:p-6">
                <h2 class="text-lg font-semibold">Informasi kendaraan</h2>
                <dl class="mt-4 grid grid-cols-2 gap-4 text-sm sm:grid-cols-3">
                    <div><dt class="text-slate-500">Merek</dt><dd class="mt-1 font-medium">{{ $profile?->vehicle_type ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">Model</dt><dd class="mt-1 font-medium">{{ $profile?->vehicle_model ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">Tahun</dt><dd class="mt-1 font-medium">{{ $profile?->vehicle_year ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">Warna</dt><dd class="mt-1 font-medium">{{ $profile?->vehicle_color ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">Plat nomor</dt><dd class="mt-1 font-medium">{{ $profile?->masked_plate ?? '***' }}</dd></div>
                    <div><dt class="text-slate-500">Kursi penumpang</dt><dd class="mt-1 font-medium">{{ $profile?->passenger_seats ?? 0 }} kursi</dd></div>
                </dl>
            </section>

            <section class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200 sm:p-6">
                <h2 class="text-lg font-semibold">Rute dan waktu dibuka</h2>
                <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div><dt class="text-sm text-slate-500">Asal</dt><dd class="mt-1 font-medium">{{ $trip->originCity->name }}, {{ $trip->originCity->province }}</dd></div>
                    <div><dt class="text-sm text-slate-500">Tujuan</dt><dd class="mt-1 font-medium">{{ $trip->destinationCity->name }}, {{ $trip->destinationCity->province }}</dd></div>
                    <div><dt class="text-sm text-slate-500">Dibuka mulai</dt><dd class="mt-1 font-medium">{{ $trip->open_at->copy()->timezone(config('app.display_timezone'))->translatedFormat('l, d F Y H:i') }}</dd></div>
                    <div><dt class="text-sm text-slate-500">Harga per kursi</dt><dd class="mt-1 font-medium">Rp{{ number_format((float) $trip->price_per_seat, 0, ',', '.') }}</dd></div>
                    <div><dt class="text-sm text-slate-500">Kursi tersisa</dt><dd class="mt-1 font-medium">{{ $trip->available_seats }} dari {{ $trip->total_seats }} kursi · {{ $trip->total_seats - $trip->available_seats }} dari {{ $trip->total_seats }} kursi terisi</dd></div>
                </dl>
                <p class="mt-3 text-sm text-slate-600">Berangkat saat driver siap.</p>
                @if ($trip->notes)
                    <div class="mt-5 border-t border-slate-100 pt-4">
                        <h3 class="text-sm font-semibold">Catatan driver</h3>
                        <p class="mt-1 whitespace-pre-line text-sm text-slate-600">{{ $trip->notes }}</p>
                    </div>
                @endif
                @if ($isOpenAtFuture)
                    <p class="mt-4 rounded-md bg-amber-50 p-3 text-sm text-amber-900">Dibuka pukul {{ $trip->open_at->copy()->timezone(config('app.display_timezone'))->format('H:i') }}. Tombol pesan aktif setelah waktu tersebut.</p>
                @endif
            </section>

            <section class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200 sm:p-6">
                <h2 class="text-lg font-semibold">Ulasan terbaru</h2>
                <div class="mt-4 space-y-4">
                    @forelse ($trip->publicReviews as $review)
                        <article class="border-b border-slate-100 pb-4 last:border-0 last:pb-0">
                            <div class="flex items-center justify-between gap-3">
                                <p class="font-medium">{{ $review->masked_passenger_name }}</p>
                                <x-rating-stars :rating="$review->rating" />
                            </div>
                            @if ($review->comment)
                                <p class="mt-2 text-sm text-slate-600">{{ $review->comment }}</p>
                            @endif
                        </article>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada ulasan untuk perjalanan ini.</p>
                    @endforelse
                </div>
            </section>
        </div>

        <aside class="h-fit rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200 lg:sticky lg:top-6">
            <p class="text-sm text-slate-500">Harga per kursi</p>
            <p class="mt-1 text-2xl font-bold">Rp{{ number_format((float) $trip->price_per_seat, 0, ',', '.') }}</p>
            <p class="mt-2 text-sm text-slate-600">{{ $trip->available_seats }} kursi tersisa</p>

            @if ($isOwnerDriver && in_array($trip->status, ['open', 'full'], true) && ! $isOpenAtFuture)
                <form method="POST" action="{{ route('driver.trips.start', $trip) }}" class="mt-5">
                    @csrf
                    @method('PATCH')
                    <button class="w-full rounded-md bg-indigo-600 px-4 py-3 font-semibold text-white hover:bg-indigo-500" onclick="return confirm('Mulai perjalanan dengan {{ $trip->accepted_bookings_count }} penumpang diterima? {{ $trip->pending_bookings_count }} pesanan menunggu akan otomatis ditolak.')">Mulai Perjalanan</button>
                </form>
            @elseif ($isOwnerDriver && in_array($trip->status, ['open', 'full'], true))
                <p class="mt-5 rounded-md bg-amber-50 p-3 text-sm text-amber-900">Mulai Perjalanan tersedia setelah waktu buka.</p>
            @elseif ($isOwnerDriver && $trip->status === 'ongoing')
                <form method="POST" action="{{ route('driver.trips.complete', $trip) }}" class="mt-5" onsubmit="return confirm('Selesaikan perjalanan ini? Penumpang akan diminta memberi rating.')">
                    @csrf
                    @method('PATCH')
                    <label class="mb-3 flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="confirm" value="1" required class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        Saya memastikan perjalanan sudah selesai
                    </label>
                    <button class="w-full rounded-md bg-green-700 px-4 py-3 font-semibold text-white hover:bg-green-600">Selesaikan Perjalanan</button>
                </form>
            @elseif (auth()->check() && in_array(auth()->user()->role, ['driver', 'admin'], true))
                <button type="button" disabled class="mt-5 w-full cursor-not-allowed rounded-md bg-slate-300 px-4 py-3 font-semibold text-slate-600">Pesan Kursi</button>
                <p class="mt-2 text-center text-sm text-slate-600">Hanya akun penumpang yang dapat memesan.</p>
            @elseif (! $isBookable)
                <button type="button" disabled class="mt-5 w-full cursor-not-allowed rounded-md bg-slate-300 px-4 py-3 font-semibold text-slate-600">Pesan Kursi</button>
                <p class="mt-2 text-center text-sm text-slate-600">{{ $isOpenAtFuture ? 'Pesanan belum dibuka.' : 'Perjalanan ini tidak tersedia untuk dipesan.' }}</p>
            @else
                <a href="{{ route('trips.bookings.create', $trip) }}" class="mt-5 block w-full rounded-md bg-indigo-600 px-4 py-3 text-center font-semibold text-white hover:bg-indigo-500">Pesan Kursi</a>
                @guest
                    <p class="mt-2 text-center text-sm text-slate-500">Masuk atau daftar sebagai penumpang untuk melanjutkan.</p>
                @endguest
            @endif
        </aside>
    </div>
</x-public-layout>
