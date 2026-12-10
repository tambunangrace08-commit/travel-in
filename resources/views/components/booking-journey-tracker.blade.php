@props(['booking', 'autoOpen' => false])

@php
    $journeyStatus = $booking->journey_status;
    if (! ($journeyStatus instanceof \App\Enums\StatusPerjalanan)) {
        $journeyStatus = \App\Enums\StatusPerjalanan::MenungguDriver;
    }
    $driver = $booking->trip->driver;
    $driverProfile = $driver->driverProfile;
    $showDriverDetails = in_array($booking->status, ['accepted', 'completed'], true);
    $photoUrl = $showDriverDetails
        && $driverProfile?->driver_photo
        && \Illuminate\Support\Facades\Storage::disk('public')->exists($driverProfile->driver_photo)
            ? \Illuminate\Support\Facades\Storage::disk('public')->url($driverProfile->driver_photo)
            : '';
@endphp

<div
    x-data="bookingJourneyTracker"
    x-init="start()"
    data-status-url="{{ route('bookings.status', $booking) }}"
    data-initial-status="{{ $journeyStatus->value }}"
    data-initial-booking-status="{{ $booking->status }}"
    data-initial-review="{{ $booking->review ? '1' : '0' }}"
    data-auto-open="{{ $autoOpen ? '1' : '0' }}"
    data-driver-name="{{ $showDriverDetails ? $driver->name : $driver->first_name }}"
    data-driver-initials="{{ collect(preg_split('/\s+/', trim($driver->name)) ?: [])->filter()->take(2)->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') }}"
    data-driver-photo="{{ $photoUrl }}"
    data-license-plate="{{ $showDriverDetails ? ($driverProfile?->license_plate ?? '') : '' }}"
    data-origin="{{ $booking->trip->originCity->name }}"
    data-destination="{{ $booking->trip->destinationCity->name }}"
    data-pickup="{{ $booking->pickup_address ?: $booking->pickup_note ?: 'Lokasi jemput belum tersedia' }}"
    data-total-price="{{ (float) $booking->total_price }}"
    data-waiting-time="{{ $booking->created_at?->timezone(config('app.display_timezone'))->translatedFormat('d M Y, H:i') }}"
    data-enroute-time="{{ $booking->driver_menuju_lokasi_at?->timezone(config('app.display_timezone'))->translatedFormat('d M Y, H:i') }}"
    data-picked-up-time="{{ $booking->dijemput_at?->timezone(config('app.display_timezone'))->translatedFormat('d M Y, H:i') }}"
    data-delivered-time="{{ $booking->diantar_at?->timezone(config('app.display_timezone'))->translatedFormat('d M Y, H:i') }}"
    class="mt-5 rounded-xl border border-slate-200 bg-white p-4 sm:p-5"
>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-sm font-semibold text-slate-700">Progres perjalanan</p>
            <p class="mt-1 text-sm text-slate-600">
                <span x-text="origin"></span> → <span x-text="destination"></span>
            </p>
        </div>
        <span
            class="rounded-full px-3 py-1 text-xs font-semibold"
            x-text="statusLabel"
            x-bind:style="`color:${badgeColor};background-color:${badgeColor}1f`"
        ></span>
    </div>

    <ol class="mt-5 grid grid-cols-2 gap-3 md:grid-cols-4" aria-label="Tahapan perjalanan">
        @foreach (\App\Enums\StatusPerjalanan::cases() as $step)
            <li class="min-w-0">
                <div class="flex items-center gap-2">
                    <span
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border text-sm font-bold"
                        x-bind:style="stepStyle('{{ $step->value }}')"
                        x-bind:class="status === '{{ $step->value }}' ? 'animate-pulse motion-reduce:animate-none' : ''"
                        x-bind:aria-current="status === '{{ $step->value }}' ? 'step' : null"
                    >
                        @if ($step === \App\Enums\StatusPerjalanan::MenungguDriver)
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                <circle cx="11" cy="11" r="7" stroke-width="2" />
                                <path stroke-linecap="round" stroke-width="2" d="m16 16 4 4" />
                            </svg>
                        @elseif ($step === \App\Enums\StatusPerjalanan::DriverMenujuLokasi)
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 13h2l2-5h10l3 5h1v5h-2m-12 0H5v-5m3 5h8m-8 0a2 2 0 1 0 4 0m4 0a2 2 0 1 0 4 0" />
                            </svg>
                        @elseif ($step === \App\Enums\StatusPerjalanan::SudahDijemput)
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                <circle cx="9" cy="8" r="3" stroke-width="2" />
                                <path stroke-linecap="round" stroke-width="2" d="M3 20v-1a6 6 0 0 1 12 0v1m2-5 2 2 4-4" />
                            </svg>
                        @else
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 21V4m0 1h12l-2 4 2 4H5" />
                            </svg>
                        @endif
                    </span>
                    <span class="text-xs font-semibold leading-tight text-slate-700 sm:text-sm">{{ $step->label() }}</span>
                </div>
                <p class="ml-11 mt-1 text-xs text-slate-500" x-text="timeLabelFor('{{ $step->value }}')"></p>
            </li>
        @endforeach
    </ol>

    <p x-cloak x-show="pollError" x-text="pollError" role="status" class="mt-3 text-sm text-amber-800"></p>

    <div x-show="driver.name" class="mt-5 flex items-center gap-3 rounded-xl bg-slate-50 p-3">
        <img x-show="driver.photoUrl" x-bind:src="driver.photoUrl" alt="Foto driver" class="h-12 w-12 rounded-full object-cover">
        <span x-show="!driver.photoUrl" x-text="driver.initials" class="flex h-12 w-12 items-center justify-center rounded-full bg-[#0F4C81] font-bold text-white"></span>
        <div class="min-w-0 flex-1">
            <p class="text-xs text-slate-500">Driver</p>
            <p x-text="driver.name" class="truncate font-semibold text-slate-800"></p>
            <p x-show="driver.licensePlate" class="text-sm text-slate-600">Plat nomor: <span x-text="driver.licensePlate"></span></p>
        </div>
    </div>

    <div class="mt-4 grid gap-2 text-sm text-slate-600 sm:grid-cols-2">
        <p><span class="font-semibold text-slate-700">Lokasi jemput:</span> <span x-text="pickup"></span></p>
        <p><span class="font-semibold text-slate-700">Tujuan:</span> <span x-text="destination"></span></p>
        <p><span class="font-semibold text-slate-700">Total biaya:</span> Rp<span x-text="formattedTotalPrice"></span></p>
        <p x-show="times.sudah_dijemput"><span class="font-semibold text-slate-700">Waktu dijemput:</span> <span x-text="times.sudah_dijemput"></span></p>
        <p x-show="times.sudah_diantar"><span class="font-semibold text-slate-700">Waktu tiba:</span> <span x-text="times.sudah_diantar"></span></p>
    </div>

    @if (! $booking->review)
        <button
            x-cloak
            x-show="status === 'sudah_diantar' && !hasReview"
            type="button"
            @click="completionOpen = true"
            class="mt-4 min-h-11 rounded-xl border border-[#29ABE2] px-4 py-2 font-semibold text-[#0F4C81] transition hover:bg-sky-50"
        >
            Beri Rating
        </button>
    @endif

    <div
        x-cloak
        x-show="completionOpen"
        x-transition.opacity
        @keydown.escape.window="completionOpen = false"
        @click.self="completionOpen = false"
        class="fixed inset-0 z-[80] flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="journey-complete-title-{{ $booking->id }}"
    >
        <div class="my-auto w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl sm:p-8">
            <div class="text-center">
                <span class="text-4xl" aria-hidden="true">🎉</span>
                <h3 id="journey-complete-title-{{ $booking->id }}" class="mt-2 text-2xl font-bold text-[#0F4C81]">Perjalanan Selesai</h3>
                <p class="mt-1 text-sm text-slate-600">Semoga perjalanan Anda menyenangkan.</p>
            </div>

            <dl class="mt-5 grid grid-cols-2 gap-x-4 gap-y-3 rounded-xl bg-slate-50 p-4 text-sm">
                <dt class="text-slate-500">Asal</dt><dd x-text="origin" class="text-right font-medium text-slate-800"></dd>
                <dt class="text-slate-500">Tujuan</dt><dd x-text="destination" class="text-right font-medium text-slate-800"></dd>
                <dt class="text-slate-500">Waktu jemput</dt><dd x-text="times.sudah_dijemput || '-'" class="text-right font-medium text-slate-800"></dd>
                <dt class="text-slate-500">Waktu tiba</dt><dd x-text="times.sudah_diantar || '-'" class="text-right font-medium text-slate-800"></dd>
                <dt class="text-slate-500">Total biaya</dt><dd class="text-right font-medium text-slate-800">Rp<span x-text="formattedTotalPrice"></span></dd>
            </dl>

            @if (! $booking->review)
                <form method="POST" action="{{ route('bookings.reviews.store', $booking) }}" class="mt-5" @submit="reviewSubmitting = true">
                    @csrf
                    <fieldset>
                        <legend class="text-sm font-semibold text-slate-800">Beri rating untuk driver</legend>
                        <div class="mt-2 flex flex-row-reverse justify-end gap-1" role="radiogroup" aria-label="Rating bintang 1 sampai 5">
                            @for ($rating = 5; $rating >= 1; $rating--)
                                <label class="cursor-pointer text-3xl text-slate-300 transition hover:text-amber-400 has-[:checked]:text-amber-500">
                                    <input class="sr-only" type="radio" name="rating" value="{{ $rating }}" required>
                                    <span aria-hidden="true">★</span>
                                    <span class="sr-only">{{ $rating }} bintang</span>
                                </label>
                            @endfor
                        </div>
                    </fieldset>
                    @error('rating')
                        <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                    <label for="review-comment-{{ $booking->id }}" class="mt-4 block text-sm font-medium text-slate-700">Komentar (opsional)</label>
                    <textarea id="review-comment-{{ $booking->id }}" name="comment" rows="3" maxlength="500" class="mt-1 w-full rounded-xl border-slate-300 focus:border-sky-500 focus:ring-sky-500" placeholder="Ceritakan pengalaman Anda"></textarea>
                    @error('comment')
                        <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                    <button type="submit" class="mt-4 min-h-12 w-full rounded-xl bg-gradient-to-r from-[#0F4C81] to-[#29ABE2] px-5 py-3 font-semibold text-white transition hover:-translate-y-0.5 hover:shadow-lg disabled:opacity-60" x-bind:disabled="reviewSubmitting" x-text="reviewSubmitting ? 'Mengirim...' : 'Kirim rating'"></button>
                </form>
            @else
                <p class="mt-5 text-center text-sm font-medium text-[#0F4C81]">Terima kasih, rating untuk perjalanan ini sudah diberikan.</p>
            @endif

            <button type="button" @click="completionOpen = false" class="mt-3 w-full rounded-xl px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100">Tutup</button>
        </div>
    </div>
</div>
