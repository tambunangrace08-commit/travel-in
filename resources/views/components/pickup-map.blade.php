<div
    x-data="pickupMap({
        originLatitude: {{ (float) $originLatitude }},
        originLongitude: {{ (float) $originLongitude }},
        latitude: @js(old('pickup_lat')),
        longitude: @js(old('pickup_lng')),
        address: @js(old('pickup_address', ''))
    })"
    class="space-y-3"
>
    <div>
        <label for="pickup-search" class="block text-sm font-medium text-slate-700">Cari alamat atau tempat</label>
        <input id="pickup-search" type="search" x-model="query" @input="searchAddress" autocomplete="off" placeholder="Contoh: Stasiun Tugu, Yogyakarta" class="mt-1 w-full rounded-md border-slate-300">
        <div x-show="results.length" x-cloak class="relative z-20 max-h-48 overflow-y-auto rounded-md border bg-white shadow">
            <template x-for="(result, index) in results" :key="index">
                <button type="button" class="block w-full border-b px-3 py-2 text-left text-sm hover:bg-indigo-50" x-text="result.display_name" @click="chooseResult(result)"></button>
            </template>
        </div>
    </div>

    <div x-ref="map" class="h-80 w-full rounded-md border border-slate-300" aria-label="Peta untuk memilih titik jemput"></div>
    <button type="button" @click="useCurrentLocation" class="rounded-md border border-indigo-300 px-3 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-50">Gunakan lokasi saat ini</button>
    <p class="text-sm text-slate-600">Geser penanda atau ketuk peta untuk memilih titik jemput.</p>
    <p x-show="message" x-text="message" role="status" class="text-sm text-amber-800"></p>

    <input type="hidden" name="pickup_lat" :value="latitude">
    <input type="hidden" name="pickup_lng" :value="longitude">
    <input type="hidden" name="pickup_address" :value="address">
    <div>
        <label for="pickup-address" class="block text-sm font-medium text-slate-700">Alamat titik jemput</label>
        <input id="pickup-address" type="text" x-model="address" @input="addressEdited = true" maxlength="255" autocomplete="street-address" placeholder="Alamat akan terisi otomatis; Anda juga dapat mengetiknya" class="mt-1 w-full rounded-md border-slate-300" required>
        <x-input-error :messages="$errors->get('pickup_address')" class="mt-2" />
    </div>
    <x-input-error :messages="$errors->get('pickup_lat')" class="mt-2" />
    <x-input-error :messages="$errors->get('pickup_lng')" class="mt-2" />
</div>
