<x-admin-layout>
    <div class="mb-6">
        <h1 class="text-2xl font-bold">Pengguna</h1>
        <p class="mt-1 text-sm text-slate-600">Cari akun dan kelola status aksesnya.</p>
    </div>

    <form method="GET" action="{{ route('admin.users.index') }}" class="mb-5 flex flex-wrap items-end gap-3 rounded-lg bg-white p-4 shadow-sm">
        <div class="min-w-60 flex-1">
            <label for="q" class="block text-sm font-medium">Cari nama atau email</label>
            <input id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="mt-1 w-full rounded-md border-slate-300" placeholder="Ketik nama atau email">
        </div>
        <div>
            <label for="role" class="block text-sm font-medium">Peran</label>
            <select id="role" name="role" class="mt-1 rounded-md border-slate-300">
                <option value="">Semua peran</option>
                <option value="passenger" @selected(($filters['role'] ?? '') === 'passenger')>Penumpang</option>
                <option value="driver" @selected(($filters['role'] ?? '') === 'driver')>Driver</option>
                <option value="admin" @selected(($filters['role'] ?? '') === 'admin')>Admin</option>
            </select>
        </div>
        <button class="rounded-md bg-indigo-600 px-4 py-2 font-semibold text-white">Cari</button>
    </form>

    <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left">
                <tr>
                    <th class="px-4 py-3">Nama</th>
                    <th class="px-4 py-3">Email</th>
                    <th class="px-4 py-3">Peran</th>
                    <th class="px-4 py-3">Status akun</th>
                    <th class="px-4 py-3">Status driver</th>
                    <th class="px-4 py-3">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($users as $user)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $user->name }}</td>
                        <td class="px-4 py-3">{{ $user->email }}</td>
                        <td class="px-4 py-3">{{ ['admin' => 'Admin', 'driver' => 'Driver', 'passenger' => 'Penumpang'][$user->role] ?? $user->role }}</td>
                        <td class="px-4 py-3">{{ $user->is_suspended ? 'Ditangguhkan' : 'Aktif' }}</td>
                        <td class="px-4 py-3">
                            @if ($user->role === 'driver')
                                {{ ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$user->driverProfile?->status] ?? 'Profil tidak tersedia' }}
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if ($user->role === 'admin')
                                <span class="text-slate-500">Admin tidak dapat ditangguhkan</span>
                            @elseif ($user->is_suspended)
                                <form method="POST" action="{{ route('admin.users.activate', $user) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button class="font-medium text-green-700 hover:underline">Aktifkan</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('admin.users.suspend', $user) }}" onsubmit="return confirm('Tangguhkan akun {{ $user->name }}?')">
                                    @csrf
                                    @method('PATCH')
                                    <button class="font-medium text-red-700 hover:underline">Tangguhkan</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Tidak ada pengguna yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-5">{{ $users->links() }}</div>
</x-admin-layout>
