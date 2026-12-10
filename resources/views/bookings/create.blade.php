<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">Konfirmasi Pesanan</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-3xl space-y-5 px-4 sm:px-6 lg:px-8">
            <x-auth-session-status :status="session('status')" />

            <section class="rounded-lg bg-white p-5 shadow-sm">
                <h3 class="text-lg font-semibold">{{ $trip->originCity->name }} → {{ $trip->destinationCity->name }}</h3>
                <p class="mt-2 text-sm text-slate-600">
                    Dibuka mulai {{ $trip->open_at->copy()->timezone(config('app.display_timezone'))->translatedFormat('l, d F Y H:i') }} · Berangkat saat driver siap
                    · Driver {{ $trip->driver->first_name }}
                </p>
                <p class="mt-2 text-sm text-slate-600">
                {{ $trip->driver->driverProfile?->vehicle_type ?? 'Kendaraan' }} {{ $trip->driver->driverProfile?->vehicle_model }}
                · Rp{{ number_format((float) $trip->price_per_seat, 0, ',', '.') }} per kursi
                · {{ $trip->available_seats }} kursi tersisa
                </p>
            </section>

            @if ($canBook)
                <form
                    method="POST"
                    action="{{ route('trips.bookings.store', $trip) }}"
                    class="space-y-5 rounded-lg bg-white p-5 shadow-sm"
                    x-data="{
                        seats: {{ (int) old('seats', 1) }},
                        price: {{ (float) $trip->price_per_seat }},
                        get total() { return this.seats * this.price; },
                        pickupSelected: false,
                        format(value) { return new Intl.NumberFormat('id-ID').format(value); }
                    }"
                    @pickup-selected.window="pickupSelected = true"
                >
                    @csrf
                    <div>
                        <label for="seats" class="block text-sm font-medium text-slate-700">Jumlah kursi</label>
                        <input
                            id="seats"
                            name="seats"
                            type="number"
                            min="1"
                            max="{{ $maxSeats }}"
                            value="{{ old('seats', 1) }}"
                            x-model.number="seats"
                            required
                            class="mt-1 w-full rounded-md border-slate-300"
                        >
                        <x-input-error :messages="$errors->get('seats')" class="mt-2" />
                    </div>

                    <div>
                        <h3 class="text-sm font-medium text-slate-700">Pilih titik jemput pada peta</h3>
                        <p class="mb-3 mt-1 text-sm text-slate-600">Lokasi Anda hanya dibagikan ke driver setelah pesanan diterima.</p>
                        <x-pickup-map :origin-latitude="$trip->originCity->latitude" :origin-longitude="$trip->originCity->longitude" />
                    </div>

                    <div>
                        <label for="pickup_note" class="block text-sm font-medium text-slate-700">Patokan atau catatan titik jemput (opsional)</label>
                        <input id="pickup_note" name="pickup_note" type="text" maxlength="500" value="{{ old('pickup_note') }}" placeholder="Contoh: depan pintu utama" class="mt-1 w-full rounded-md border-slate-300">
                        <x-input-error :messages="$errors->get('pickup_note')" class="mt-2" />
                    </div>

                    <div>
                        <label for="notes" class="block text-sm font-medium text-slate-700">Catatan (opsional)</label>
                        <textarea id="notes" name="notes" rows="3" maxlength="500" class="mt-1 w-full rounded-md border-slate-300">{{ old('notes') }}</textarea>
                        <x-input-error :messages="$errors->get('notes')" class="mt-2" />
                    </div>

                    <div class="rounded-md bg-indigo-50 p-4">
                        <p class="text-sm text-indigo-900">Total harga</p>
                        <p class="mt-1 text-2xl font-bold text-indigo-950">
                            Rp<span x-text="format(total)"></span>
                        </p>
                        <p class="mt-1 text-xs text-indigo-800">Total dihitung kembali oleh server saat pesanan dikirim.</p>
                    </div>

                    @if ($trip->driver->driverProfile->auto_accept)
                        <p class="rounded-md bg-green-50 p-3 text-sm text-green-800">Driver menerima pesanan secara otomatis.</p>
                    @else
                        <p class="rounded-md bg-amber-50 p-3 text-sm text-amber-900">Pesanan menunggu konfirmasi driver. Kursi ditahan setelah pesanan dibuat.</p>
                    @endif

                    <x-input-error :messages="$errors->get('booking')" />
                    <div class="flex flex-wrap justify-end gap-3">
                        <a href="{{ route('trips.show', $trip) }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm font-medium hover:bg-slate-50">Kembali</a>
                        <button :disabled="!pickupSelected" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 disabled:cursor-not-allowed disabled:bg-slate-300">Buat Pesanan</button>
                    </div>
                </form>
            @else
                <div class="rounded-lg bg-amber-50 p-5 text-sm text-amber-900">
                    Perjalanan ini sudah tidak tersedia untuk dipesan. Silakan kembali ke detail perjalanan untuk melihat pilihan lain.
                    <a href="{{ route('trips.show', $trip) }}" class="mt-3 inline-block font-semibold underline">Kembali ke detail perjalanan</a>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
