<x-admin-layout>
    <h1 class="mb-6 text-2xl font-bold">Semua Pesanan</h1>

    <form method="GET" action="{{ route('admin.bookings.index') }}" class="mb-5 flex flex-wrap items-end gap-3 rounded-lg bg-white p-4 shadow-sm">
        <div>
            <label for="status" class="block text-sm font-medium text-slate-700">Filter status</label>
            <select id="status" name="status" class="mt-1 rounded-md border-slate-300 text-sm">
                <option value="">Semua status</option>
                @foreach (['pending' => 'Menunggu', 'accepted' => 'Diterima', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan', 'completed' => 'Selesai'] as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Terapkan</button>
    </form>

    <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left">
                <tr>
                    <th class="px-4 py-3">Penumpang</th>
                    <th class="px-4 py-3">Driver</th>
                    <th class="px-4 py-3">Rute</th>
                    <th class="px-4 py-3">Waktu dibuka</th>
                    <th class="px-4 py-3">Titik jemput</th>
                    <th class="px-4 py-3">Kursi</th>
                    <th class="px-4 py-3">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($bookings as $booking)
                    <tr>
                        <td class="px-4 py-3">{{ $booking->passenger->name }}</td>
                        <td class="px-4 py-3">{{ $booking->trip->driver->first_name }}</td>
                        <td class="px-4 py-3">{{ $booking->trip->originCity->name }} → {{ $booking->trip->destinationCity->name }}</td>
                        <td class="px-4 py-3">Dibuka mulai {{ $booking->trip->open_at->copy()->timezone(config('app.display_timezone'))->format('d/m/Y H:i') }} · Berangkat saat driver siap</td>
                        <td class="px-4 py-3">{{ $booking->pickup_address ?: $booking->pickup_note }}</td>
                        <td class="px-4 py-3">{{ $booking->seats }}</td>
                        <td class="px-4 py-3"><span class="rounded-full bg-slate-100 px-2 py-1">{{ [
                            'pending' => 'Menunggu',
                            'accepted' => 'Diterima',
                            'rejected' => 'Ditolak',
                            'cancelled' => 'Dibatalkan',
                            'completed' => 'Selesai',
                        ][$booking->status] ?? $booking->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">Belum ada pesanan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-5">{{ $bookings->links() }}</div>
</x-admin-layout>
