<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">Dashboard Penumpang</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-5 px-4 sm:px-6 lg:px-8">
            <p class="text-slate-600">Cari driver dan perjalanan yang sesuai dengan rute Anda.</p>
            @include('components.trip-search-form', ['showSort' => false])
            <section class="rounded-lg bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h3 class="text-lg font-semibold">Pesanan Aktif</h3>
                    <a href="{{ route('bookings.index') }}" class="text-sm font-semibold text-indigo-700 hover:underline">Lihat semua</a>
                </div>
                <div class="mt-4 space-y-3">
                    @forelse ($activeBookings as $booking)
                        <a href="{{ route('trips.show', $booking->trip) }}" class="block rounded-md border border-slate-200 p-4 hover:border-indigo-300">
                            <p class="font-semibold">{{ $booking->trip->originCity->name }} → {{ $booking->trip->destinationCity->name }}</p>
                            <p class="mt-1 text-sm text-slate-600">
                                Driver {{ $booking->status === 'accepted' ? $booking->trip->driver->name : $booking->trip->driver->first_name }}
                                · {{ $booking->status === 'accepted' ? 'Diterima' : 'Menunggu konfirmasi' }}
                            </p>
                            @if ($booking->status === 'accepted' && $booking->getAttribute('contact_phone'))
                                <p class="mt-1 text-sm font-medium text-green-800">Kontak driver: {{ $booking->getAttribute('contact_phone') }}</p>
                            @endif
                        </a>
                    @empty
                        <p class="rounded-md bg-slate-50 p-4 text-sm text-slate-600">Anda belum memiliki pesanan aktif.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
