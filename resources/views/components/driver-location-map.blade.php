@props([
    'latitude' => null,
    'longitude' => null,
    'address' => '',
    'centerLatitude' => -5.4292,
    'centerLongitude' => 105.2610,
    'disabled' => false,
    'locationLabel' => 'Lokasi penjemputan Anda',
    'latitudeField' => 'driver_lat',
    'longitudeField' => 'driver_lng',
    'addressField' => 'driver_address',
    'savedLatitude' => null,
    'savedLongitude' => null,
    'savedAddress' => '',
])

<div
    x-data="driverLocationMap({
        latitude: @js($latitude),
        longitude: @js($longitude),
        address: @js($address),
        centerLatitude: @js((float) $centerLatitude),
        centerLongitude: @js((float) $centerLongitude),
        disabled: @js($disabled),
        savedLatitude: @js($savedLatitude),
        savedLongitude: @js($savedLongitude),
        savedAddress: @js($savedAddress),
    })"
    class="md:col-span-2"
>
    <label for="driver-location-search" class="block text-sm font-medium text-slate-700">{{ $locationLabel }}</label>
    <div class="mt-1 flex flex-col gap-2 sm:flex-row">
        <input
            id="driver-location-search"
            type="search"
            x-model="query"
            @input="searchAddress"
            autocomplete="off"
            placeholder="Cari alamat atau tempat"
            class="w-full rounded-md border-slate-300"
            :disabled="disabled"
        >
        <button
            type="button"
            @click="useCurrentLocation"
            :disabled="disabled || locating"
            class="shrink-0 rounded-md border border-indigo-300 px-4 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-50 disabled:cursor-not-allowed disabled:opacity-50"
        >
            <span x-text="locating ? 'Mengambil lokasi...' : 'Gunakan lokasi saya sekarang'"></span>
        </button>
    </div>
    <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm">
        @if ($savedLatitude !== null && $savedLongitude !== null)
            <button type="button" @click="useSavedLocation" :disabled="disabled" class="font-semibold text-indigo-700 hover:underline disabled:opacity-50">
                Gunakan lokasi tersimpan
            </button>
        @endif
        <a href="{{ route('driver.location') }}" class="font-semibold text-indigo-700 hover:underline">
            Kelola lokasi tersimpan
        </a>
    </div>
    <div x-show="results.length" x-cloak class="relative z-20">
        <ul class="absolute mt-1 max-h-56 w-full overflow-y-auto rounded-md border border-slate-200 bg-white shadow-lg">
            <template x-for="(result, index) in results" :key="`${result.place_id}-${index}`">
                <li>
                    <button
                        type="button"
                        x-text="result.display_name"
                        @click="chooseResult(result)"
                        :disabled="disabled"
                        class="block w-full px-3 py-2 text-left text-sm hover:bg-indigo-50 disabled:opacity-50"
                    ></button>
                </li>
            </template>
        </ul>
    </div>
    <p x-show="message" x-cloak x-text="message" role="status" class="mt-2 text-sm text-slate-600"></p>
    <div x-ref="map" class="mt-3 h-[300px] w-full overflow-hidden rounded-md border border-slate-200" aria-label="Peta lokasi penjemputan driver"></div>
    <p class="mt-2 text-sm text-slate-600">
        Lokasi dipilih:
        <span x-text="address || 'Alamat belum tersedia; koordinat peta tetap tersimpan.'"></span>
    </p>
    <p class="mt-1 text-sm text-slate-600">
        Koordinat:
        <span x-show="selected"><span x-text="latitude"></span>, <span x-text="longitude"></span></span>
        <span x-show="!selected">Belum dipilih</span>
    </p>

    <input type="hidden" name="{{ $latitudeField }}" x-model="latitude" @disabled($disabled)>
    <input type="hidden" name="{{ $longitudeField }}" x-model="longitude" @disabled($disabled)>
    <input type="hidden" name="{{ $addressField }}" x-model="address" @disabled($disabled)>

    <x-input-error :messages="$errors->get($latitudeField)" class="mt-2" />
    <x-input-error :messages="$errors->get($longitudeField)" class="mt-2" />
    <x-input-error :messages="$errors->get($addressField)" class="mt-2" />
</div>
