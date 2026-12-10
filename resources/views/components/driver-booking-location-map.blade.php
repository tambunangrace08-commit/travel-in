@props([
    'pickupLatitude',
    'pickupLongitude',
    'driverLatitude' => null,
    'driverLongitude' => null,
])

<div
    x-data="driverBookingLocationMap({
        pickupLatitude: @js((float) $pickupLatitude),
        pickupLongitude: @js((float) $pickupLongitude),
        driverLatitude: @js($driverLatitude),
        driverLongitude: @js($driverLongitude),
    })"
    class="mt-3"
>
    <div x-ref="map" class="h-[200px] w-full overflow-hidden rounded-md border border-slate-200" aria-label="Peta statis lokasi driver dan titik jemput"></div>
    <p x-show="mapMessage" x-cloak x-text="mapMessage" role="status" class="mt-1 text-xs text-amber-700"></p>
</div>
