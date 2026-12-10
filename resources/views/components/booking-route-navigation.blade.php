@props([
    'pickupLatitude',
    'pickupLongitude',
    'originLatitude',
    'originLongitude',
    'driverLocationMissing' => false,
    'routingUrl',
])

<section
    x-data="bookingRouteNavigation({
        pickupLatitude: @js((float) $pickupLatitude),
        pickupLongitude: @js((float) $pickupLongitude),
        originLatitude: @js((float) $originLatitude),
        originLongitude: @js((float) $originLongitude),
        driverLocationMissing: @js($driverLocationMissing),
        routingUrl: @js(rtrim($routingUrl, '/')),
    })"
    class="mt-4 max-w-xl rounded-lg border border-slate-200 bg-white p-3"
    aria-label="Navigasi rute titik jemput"
>
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <h4 class="font-semibold text-slate-900">Rute ke titik jemput</h4>
        <p x-show="distanceLabel" x-cloak class="text-sm font-medium text-indigo-700">
            <span x-text="distanceLabel"></span>
            <span aria-hidden="true"> · </span>
            <span x-text="etaLabel"></span>
        </p>
    </div>
    <p
        x-show="routeMessage"
        x-cloak
        x-text="routeMessage"
        role="status"
        class="mt-1 text-sm text-amber-800"
    ></p>
    <div x-ref="map" class="mt-3 h-64 w-full overflow-hidden rounded-md border border-slate-200"></div>
    <p class="mt-2 text-xs text-slate-500">Rute dihitung dari titik jemput yang ditetapkan driver.</p>
    @if ($driverLocationMissing)
        <p class="mt-1 text-xs text-amber-700">Lokasi driver belum diisi; rute dihitung dari kota asal.</p>
    @else
        <p class="mt-1 text-xs text-slate-500">Marker menunjukkan lokasi penjemputan driver, bukan posisi GPS terkini.</p>
    @endif
</section>
