@php
    $originId = old('origin_city_id', $filters['origin_city_id'] ?? '');
    $destinationId = old('destination_city_id', $filters['destination_city_id'] ?? '');
    $originLabel = collect($cityOptions)->firstWhere('id', (int) $originId)['label'] ?? '';
    $destinationLabel = collect($cityOptions)->firstWhere('id', (int) $destinationId)['label'] ?? '';
    $searchFieldClasses = 'm-0 h-12 w-full appearance-none rounded-md border border-slate-300 px-3 text-sm text-slate-700 focus:border-indigo-500 focus:ring-indigo-500';
@endphp

<form
    method="GET"
    action="{{ route('trips.search') }}"
    class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200 sm:p-6"
    x-data="passengerSearchLocation({
        latitude: @js(old('passenger_lat', $filters['passenger_lat'] ?? '')),
        longitude: @js(old('passenger_lng', $filters['passenger_lng'] ?? '')),
    })"
>
    <input type="hidden" name="passenger_lat" x-model="latitude">
    <input type="hidden" name="passenger_lng" x-model="longitude">
    <div class="grid grid-cols-1 items-end gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <label for="origin-search" class="flex min-h-[2.5rem] items-end text-sm font-medium text-slate-700">Kota asal</label>
            <div
                class="relative"
                x-data="{
                    options: @js($cityOptions),
                    selectedId: @js((string) $originId),
                    search: @js($originLabel),
                    open: false,
                    get filtered() {
                        return this.options.filter(city => city.label.toLowerCase().includes(this.search.toLowerCase()));
                    }
                }"
                @click.outside="open = false"
            >
                <input type="hidden" name="origin_city_id" :value="selectedId">
                <input
                    id="origin-search"
                    type="text"
                    x-model="search"
                    @focus="open = true"
                    @input="selectedId = ''; open = true"
                    autocomplete="off"
                    placeholder="Cari kota asal"
                    class="{{ $searchFieldClasses }}"
                    aria-label="Cari kota asal"
                >
                <div x-show="open && filtered.length" x-cloak class="absolute z-20 mt-1 max-h-56 w-full overflow-y-auto rounded-md border border-slate-200 bg-white shadow-lg">
                    <template x-for="city in filtered" :key="city.id">
                        <button type="button" class="block w-full px-3 py-2 text-left text-sm hover:bg-indigo-50" x-text="city.label" @click="selectedId = city.id; search = city.label; open = false"></button>
                    </template>
                </div>
            </div>
            <x-input-error :messages="$errors->get('origin_city_id')" class="mt-2" />
        </div>

        <div>
            <label for="destination-search" class="flex min-h-[2.5rem] items-end text-sm font-medium text-slate-700">Kota tujuan</label>
            <div
                class="relative"
                x-data="{
                    options: @js($cityOptions),
                    selectedId: @js((string) $destinationId),
                    search: @js($destinationLabel),
                    open: false,
                    get filtered() {
                        return this.options.filter(city => city.label.toLowerCase().includes(this.search.toLowerCase()));
                    }
                }"
                @click.outside="open = false"
            >
                <input type="hidden" name="destination_city_id" :value="selectedId">
                <input
                    id="destination-search"
                    type="text"
                    x-model="search"
                    @focus="open = true"
                    @input="selectedId = ''; open = true"
                    autocomplete="off"
                    placeholder="Cari kota tujuan"
                    class="{{ $searchFieldClasses }}"
                    aria-label="Cari kota tujuan"
                >
                <div x-show="open && filtered.length" x-cloak class="absolute z-20 mt-1 max-h-56 w-full overflow-y-auto rounded-md border border-slate-200 bg-white shadow-lg">
                    <template x-for="city in filtered" :key="city.id">
                        <button type="button" class="block w-full px-3 py-2 text-left text-sm hover:bg-indigo-50" x-text="city.label" @click="selectedId = city.id; search = city.label; open = false"></button>
                    </template>
                </div>
            </div>
            <x-input-error :messages="$errors->get('destination_city_id')" class="mt-2" />
        </div>

        <div>
            <label for="departure_date" class="flex min-h-[2.5rem] items-end text-sm font-medium text-slate-700">Tanggal berangkat</label>
            <input id="departure_date" name="departure_date" type="date" lang="id" value="{{ old('departure_date', $filters['departure_date'] ?? '') }}" class="{{ $searchFieldClasses }} bg-white [color-scheme:light] [&::-webkit-calendar-picker-indicator]:h-4 [&::-webkit-calendar-picker-indicator]:w-4 [&::-webkit-calendar-picker-indicator]:cursor-pointer" required>
            <x-input-error :messages="$errors->get('departure_date')" class="mt-2" />
        </div>

        <div>
            <label for="seats" class="flex min-h-[2.5rem] items-end text-sm font-medium text-slate-700">Jumlah kursi</label>
            <input id="seats" name="seats" type="number" min="1" max="8" value="{{ old('seats', $filters['seats'] ?? 1) }}" class="{{ $searchFieldClasses }} bg-white" required>
            <x-input-error :messages="$errors->get('seats')" class="mt-2" />
        </div>

        @if ($showSort)
            <div>
                <label for="urut" class="flex min-h-[2.5rem] items-end text-sm font-medium text-slate-700">Urutkan</label>
                <select id="urut" name="urut" class="mt-1 h-12 w-full appearance-none rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-700 focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="terdekat" @selected(($filters['urut'] ?? 'terdekat') === 'terdekat')>Terdekat</option>
                    <option value="termurah" @selected(($filters['urut'] ?? '') === 'termurah')>Termurah</option>
                    <option value="rating" @selected(($filters['urut'] ?? '') === 'rating')>Rating tertinggi</option>
                    <option value="terbaru_dibuka" @selected(($filters['urut'] ?? '') === 'terbaru_dibuka')>Terbaru dibuka</option>
                </select>
            </div>
        @endif
    </div>

    <div class="mt-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex flex-wrap gap-3">
                <button type="button" @click="useCurrentLocation" class="text-sm font-semibold text-indigo-700 hover:underline">Gunakan lokasi saya untuk mencari yang terdekat</button>
                <button x-show="latitude && longitude" x-cloak type="button" @click="clearLocation" class="text-sm text-slate-600 hover:underline">Hapus lokasi</button>
            </div>
            <p x-show="message" x-cloak x-text="message" role="status" class="mt-1 text-sm text-slate-600"></p>
        </div>
        <button type="submit" class="w-full rounded-md bg-indigo-600 px-5 py-2.5 font-semibold text-white hover:bg-indigo-500 sm:w-auto">Cari Perjalanan</button>
    </div>
</form>
