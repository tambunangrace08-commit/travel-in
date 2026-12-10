@props(['rating' => 0, 'reviewCount' => null])

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 text-sm font-medium text-amber-700']) }}>
    <span class="text-amber-500" aria-hidden="true">★</span>
    <span>{{ number_format((float) $rating, 1, ',', '.') }}</span>
    @if ($reviewCount !== null)
        <span class="font-normal text-slate-500">({{ $reviewCount }} ulasan)</span>
    @else
        <span class="font-normal text-slate-500">/5</span>
    @endif
</span>
