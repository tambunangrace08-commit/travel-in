<x-admin-layout>
    <h1 class="mb-6 text-2xl font-bold">Dashboard Admin</h1>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        @foreach ([
            'Total Penumpang' => $passengerCount,
            'Driver Disetujui' => $approvedDriverCount,
            'Driver Menunggu' => $pendingDriverCount,
            'Total Perjalanan' => $tripCount,
            'Total Pesanan' => $bookingCount,
        ] as $label => $count)
            <section class="rounded-lg bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">{{ $label }}</p>
                <p class="mt-2 text-3xl font-bold">{{ $count }}</p>
            </section>
        @endforeach
    </div>

    <section class="mt-8 rounded-lg bg-white p-5 shadow-sm">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-lg font-semibold">Pendaftar Driver Terbaru</h2>
            <a class="text-sm font-medium text-indigo-700 hover:underline" href="{{ route('admin.drivers.index', ['status' => 'pending']) }}">Lihat semua</a>
        </div>

        @forelse ($pendingDrivers as $profile)
            <a href="{{ route('admin.drivers.show', $profile) }}" class="flex items-center justify-between border-t py-3 hover:bg-slate-50">
                <span>{{ $profile->user->name }} <span class="text-sm text-slate-500">({{ $profile->vehicle_type }})</span></span>
                <span class="text-sm text-indigo-700">Lihat detail</span>
            </a>
        @empty
            <p class="border-t py-4 text-sm text-slate-500">Tidak ada pendaftar driver yang menunggu.</p>
        @endforelse
    </section>
</x-admin-layout>
