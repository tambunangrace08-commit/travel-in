<div
    x-data="pickupMapPreview({ latitude: {{ (float) $latitude }}, longitude: {{ (float) $longitude }} })"
    class="h-48 w-full overflow-hidden rounded-md border border-slate-200"
    aria-label="Peta titik jemput"
>
    <div x-ref="map" class="h-full w-full"></div>
</div>
