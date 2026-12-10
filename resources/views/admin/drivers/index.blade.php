<x-admin-layout>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Semua Driver</h1>
            <p class="mt-1 text-sm text-slate-600">Tinjau status pendaftaran dan profil driver.</p>
        </div>

        <form method="GET" action="{{ route('admin.drivers.index') }}" class="flex items-end gap-2">
            <div>
                <label for="status" class="block text-sm font-medium">Filter status</label>
                <select id="status" name="status" class="mt-1 rounded-md border-slate-300 text-sm">
                    <option value="">Semua status</option>
                    <option value="pending" @selected($status === 'pending')>Menunggu</option>
                    <option value="approved" @selected($status === 'approved')>Disetujui</option>
                    <option value="rejected" @selected($status === 'rejected')>Ditolak</option>
                </select>
            </div>
            <button class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Terapkan</button>
        </form>
    </div>

    <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left">
                <tr>
                    <th class="px-4 py-3">Driver</th>
                    <th class="px-4 py-3">Kendaraan</th>
                    <th class="px-4 py-3">Plat nomor</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Tanggal daftar</th>
                    <th class="px-4 py-3">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($drivers as $profile)
                    <tr>
                        <td class="px-4 py-3">
                            <div class="font-medium">{{ $profile->user->name }}</div>
                            <div class="text-slate-500">{{ $profile->user->email }}</div>
                        </td>
                        <td class="px-4 py-3">{{ $profile->vehicle_type }} {{ $profile->vehicle_model }}</td>
                        <td class="px-4 py-3">{{ $profile->license_plate }}</td>
                        <td class="px-4 py-3">
                            @switch($profile->status)
                                @case('approved') Disetujui @break
                                @case('rejected') Ditolak @break
                                @default Menunggu
                            @endswitch
                        </td>
                        <td class="px-4 py-3">{{ $profile->created_at->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3">
                            <a class="font-medium text-indigo-700 hover:underline" href="{{ route('admin.drivers.show', $profile) }}">Lihat detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada data driver untuk filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-5">{{ $drivers->links() }}</div>
</x-admin-layout>
