@php
    $originId = old('origin_city_id', $trip?->origin_city_id);
    $destinationId = old('destination_city_id', $trip?->destination_city_id);
    $originLabel = collect($cityOptions)->firstWhere('id', (int) $originId)['label'] ?? '';
    $destinationLabel = collect($cityOptions)->firstWhere('id', (int) $destinationId)['label'] ?? '';
    $selectedOrigin = collect($cityOptions)->firstWhere('id', (int) $originId);
    $driverLat = old('driver_lat', $trip?->driver_lat ?? auth()->user()->last_lat);
    $driverLng = old('driver_lng', $trip?->driver_lng ?? auth()->user()->last_lng);
    $driverAddress = old('driver_address', $trip?->driver_address ?? auth()->user()->last_address);
    $mapCenterLatitude = $driverLat !== null && $driverLat !== '' ? $driverLat : ($selectedOrigin['latitude'] ?? -5.4292);
    $mapCenterLongitude = $driverLng !== null && $driverLng !== '' ? $driverLng : ($selectedOrigin['longitude'] ?? 105.2610);
@endphp

<form method="POST" action="{{ $action }}" class="space-y-5 rounded-lg bg-white p-6 shadow-sm">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    @if ($locked)
        <p class="rounded-md bg-amber-50 p-3 text-sm text-amber-900">Dikunci karena sudah ada penumpang yang memesan. Rute, waktu, harga, dan jumlah kursi tidak dapat diubah.</p>
    @endif

    <div class="grid gap-5 md:grid-cols-2">
        <div>
            <label for="origin-search" class="block text-sm font-medium text-slate-700">Kota asal</label>
            <div
                class="relative mt-1"
                x-data="{
                    options: @js($cityOptions),
                    selectedId: @js($originId),
                    search: @js($originLabel),
                    open: false,
                    get filtered() {
                        return this.options.filter(city => city.label.toLowerCase().includes(this.search.toLowerCase()));
                    }
                }"
                @click.outside="open = false"
            >
                <input type="hidden" name="origin_city_id" x-model="selectedId" @disabled($locked)>
                <input
                    id="origin-search"
                    type="text"
                    x-model="search"
                    @focus="open = true"
                    @input="selectedId = ''; open = true"
                    autocomplete="off"
                    placeholder="Cari kota asal"
                    class="w-full rounded-md border-slate-300"
                    @disabled($locked)
                >
                <div x-show="open && filtered.length" x-cloak class="absolute z-20 mt-1 max-h-56 w-full overflow-y-auto rounded-md border bg-white shadow-lg">
                    <template x-for="city in filtered" :key="city.id">
                        <button type="button" class="block w-full px-3 py-2 text-left text-sm hover:bg-indigo-50" x-text="city.label" @click="selectedId = city.id; search = city.label; open = false"></button>
                    </template>
                </div>
            </div>
            <x-input-error :messages="$errors->get('origin_city_id')" class="mt-2" />
        </div>

        <div>
            <label for="destination-search" class="block text-sm font-medium text-slate-700">Kota tujuan</label>
            <div
                class="relative mt-1"
                x-data="{
                    options: @js($cityOptions),
                    selectedId: @js($destinationId),
                    search: @js($destinationLabel),
                    open: false,
                    get filtered() {
                        return this.options.filter(city => city.label.toLowerCase().includes(this.search.toLowerCase()));
                    }
                }"
                @click.outside="open = false"
            >
                <input type="hidden" name="destination_city_id" x-model="selectedId" @disabled($locked)>
                <input
                    id="destination-search"
                    type="text"
                    x-model="search"
                    @focus="open = true"
                    @input="selectedId = ''; open = true"
                    autocomplete="off"
                    placeholder="Cari kota tujuan"
                    class="w-full rounded-md border-slate-300"
                    @disabled($locked)
                >
                <div x-show="open && filtered.length" x-cloak class="absolute z-20 mt-1 max-h-56 w-full overflow-y-auto rounded-md border bg-white shadow-lg">
                    <template x-for="city in filtered" :key="city.id">
                        <button type="button" class="block w-full px-3 py-2 text-left text-sm hover:bg-indigo-50" x-text="city.label" @click="selectedId = city.id; search = city.label; open = false"></button>
                    </template>
                </div>
            </div>
            <x-input-error :messages="$errors->get('destination_city_id')" class="mt-2" />
        </div>

        <div>
            <label for="open_at" class="block text-sm font-medium text-slate-700">Mulai menerima penumpang</label>
            <div x-data="{
                openAt: @js(old('open_at', $trip?->open_at?->timezone(config('app.display_timezone'))?->format('Y-m-d\TH:i') ?? '')),
                openNow() {
                    const now = new Date();
                    const local = new Date(now.getTime() - now.getTimezoneOffset() * 60000);
                    this.openAt = local.toISOString().slice(0, 16);
                }
            }">
                <input id="open_at" name="open_at" type="datetime-local" x-model="openAt" class="mt-1 w-full rounded-md border-slate-300" required @disabled($locked)>
                @unless ($locked)
                    <button type="button" @click="openNow" class="mt-2 text-sm font-semibold text-indigo-700 hover:underline">Buka sekarang</button>
                @endunless
            </div>
            <p class="mt-2 text-sm text-slate-600">Anda yang menentukan kapan berangkat, tekan Mulai Perjalanan saat siap.</p>
            <x-input-error :messages="$errors->get('open_at')" class="mt-2" />
        </div>

        <div>
            <label for="price_per_seat" class="block text-sm font-medium text-slate-700">Harga per kursi (Rp)</label>
            <input id="price_per_seat" name="price_per_seat" type="number" min="1000" step="0.01" value="{{ old('price_per_seat', $trip?->price_per_seat) }}" class="mt-1 w-full rounded-md border-slate-300" required @disabled($locked)>
            <x-input-error :messages="$errors->get('price_per_seat')" class="mt-2" />
        </div>

        <div>
            <label for="total_seats" class="block text-sm font-medium text-slate-700">Kursi penumpang yang ditawarkan (maks. {{ $profile->passenger_seats }})</label>
            <input id="total_seats" name="total_seats" type="number" min="1" max="{{ $profile->passenger_seats }}" value="{{ old('total_seats', $trip?->total_seats) }}" class="mt-1 w-full rounded-md border-slate-300" required @disabled($locked)>
            <x-input-error :messages="$errors->get('total_seats')" class="mt-2" />
        </div>

        <x-driver-location-map
            :latitude="$driverLat"
            :longitude="$driverLng"
            :address="$driverAddress"
            :center-latitude="$mapCenterLatitude"
            :center-longitude="$mapCenterLongitude"
            :disabled="$locked"
            :saved-latitude="auth()->user()->last_lat"
            :saved-longitude="auth()->user()->last_lng"
            :saved-address="auth()->user()->last_address"
        />
    </div>

    <div>
        <label for="notes" class="block text-sm font-medium text-slate-700">Catatan (opsional)</label>
        <textarea id="notes" name="notes" rows="4" maxlength="1000" class="mt-1 w-full rounded-md border-slate-300">{{ old('notes', $trip?->notes) }}</textarea>
        <x-input-error :messages="$errors->get('notes')" class="mt-2" />
    </div>

    <div class="flex flex-wrap justify-end gap-3">
        <a href="{{ route('driver.dashboard') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm font-medium hover:bg-slate-50">Batal</a>
        <button class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">{{ $editing ? 'Simpan Perubahan' : 'Buat Perjalanan' }}</button>
    </div>
</form>
