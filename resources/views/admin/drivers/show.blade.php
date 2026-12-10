<x-admin-layout>
    <div class="mb-6">
        <a href="{{ route('admin.drivers.index') }}" class="text-sm text-indigo-700 hover:underline">← Kembali ke daftar driver</a>
        <h1 class="mt-2 text-2xl font-bold">Detail Pendaftaran Driver</h1>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="space-y-3 rounded-lg bg-white p-5 shadow-sm">
            <h2 class="text-lg font-semibold">Data Akun</h2>
            <p><span class="font-medium">Nama:</span> {{ $driverProfile->user->name }}</p>
            <p><span class="font-medium">Email:</span> {{ $driverProfile->user->email }}</p>
            <p><span class="font-medium">Nomor HP:</span> {{ $driverProfile->user->phone }}</p>
            <p><span class="font-medium">Status driver:</span> {{ ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$driverProfile->status] }}</p>
            @if ($driverProfile->rejection_reason)
                <p><span class="font-medium">Alasan penolakan:</span> {{ $driverProfile->rejection_reason }}</p>
            @endif
        </section>

        <section class="space-y-3 rounded-lg bg-white p-5 shadow-sm">
            <h2 class="text-lg font-semibold">Kendaraan</h2>
            <p><span class="font-medium">Merek dan model:</span> {{ $driverProfile->vehicle_type }} {{ $driverProfile->vehicle_model }}</p>
            <p><span class="font-medium">Tahun:</span> {{ $driverProfile->vehicle_year }}</p>
            <p><span class="font-medium">Warna:</span> {{ $driverProfile->vehicle_color }}</p>
            <p><span class="font-medium">Plat nomor:</span> {{ $driverProfile->license_plate }}</p>
            <p><span class="font-medium">Kursi penumpang:</span> {{ $driverProfile->passenger_seats }}</p>
        </section>

        <section class="rounded-lg bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-lg font-semibold">Foto Mobil</h2>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                @foreach ($driverProfile->car_photos as $photo)
                    <img class="h-36 w-full rounded-md object-cover" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($photo) }}" alt="Foto mobil driver">
                @endforeach
            </div>
        </section>

        <section class="rounded-lg bg-white p-5 shadow-sm">
            <h2 class="mb-3 text-lg font-semibold">Foto Driver</h2>
            <img class="h-48 w-48 rounded-md object-cover" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($driverProfile->driver_photo) }}" alt="Foto driver">
        </section>

        <section class="space-y-3 rounded-lg bg-white p-5 shadow-sm">
            <h2 class="text-lg font-semibold">Dokumen dan Kontak</h2>
            <p><span class="font-medium">Nomor SIM:</span> {{ $driverProfile->license_number }}</p>
            <p><a class="text-indigo-700 underline" href="{{ route('files.sim', $driverProfile) }}" target="_blank" rel="noopener">Lihat foto SIM privat</a></p>
            <p><span class="font-medium">Nomor KTP:</span> {{ $driverProfile->national_id ?: 'Tidak diisi' }}</p>
            @if ($driverProfile->national_id_photo)
                <p><a class="text-indigo-700 underline" href="{{ route('files.ktp', $driverProfile) }}" target="_blank" rel="noopener">Lihat foto KTP privat</a></p>
            @endif
            <p><span class="font-medium">Kontak darurat:</span> {{ $driverProfile->emergency_contact_name }} ({{ $driverProfile->emergency_contact_phone }})</p>
        </section>

        @if ($driverProfile->status === 'pending')
            <section class="space-y-4 rounded-lg bg-white p-5 shadow-sm">
                <h2 class="text-lg font-semibold">Tinjau Pendaftaran</h2>
                <form method="POST" action="{{ route('admin.drivers.approve', $driverProfile) }}">
                    @csrf
                    @method('PATCH')
                    <button class="rounded-md bg-green-700 px-4 py-2 font-semibold text-white hover:bg-green-600">Setujui Driver</button>
                </form>

                <form method="POST" action="{{ route('admin.drivers.reject', $driverProfile) }}" class="space-y-3">
                    @csrf
                    @method('PATCH')
                    <label for="reason" class="block text-sm font-medium">Alasan penolakan (minimal 10 karakter)</label>
                    <textarea id="reason" name="reason" rows="3" required minlength="10" class="w-full rounded-md border-slate-300">{{ old('reason') }}</textarea>
                    <button class="rounded-md bg-red-700 px-4 py-2 font-semibold text-white hover:bg-red-600">Tolak Pendaftaran</button>
                </form>
            </section>
        @elseif ($driverProfile->status === 'approved')
            <p class="rounded-lg bg-green-50 p-5 text-green-800">Driver sudah disetujui. Penangguhan akun dikelola dari menu Pengguna.</p>
        @endif
    </div>

    <section class="mt-8 rounded-lg bg-white p-5 shadow-sm">
        <h2 class="text-lg font-semibold">Ulasan driver</h2>
        <div class="mt-4 space-y-4">
            @forelse ($reviews as $review)
                <article class="rounded-md border border-slate-200 p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="font-medium">{{ $review->passenger->name }}</p>
                            <x-rating-stars class="mt-1" :rating="$review->rating" />
                            <p class="mt-1 text-xs text-slate-500">
                                {{ $review->trip->originCity->name }} → {{ $review->trip->destinationCity->name }}
                                · {{ $review->created_at->format('d/m/Y') }}
                            </p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $review->is_hidden ? 'bg-slate-100 text-slate-700' : 'bg-green-100 text-green-800' }}">
                                {{ $review->is_hidden ? 'Tersembunyi' : 'Tampil' }}
                            </span>
                            @if ($review->is_hidden)
                                <form method="POST" action="{{ route('admin.reviews.show', $review) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button class="text-sm font-medium text-indigo-700 hover:underline">Tampilkan</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('admin.reviews.hide', $review) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button class="text-sm font-medium text-red-700 hover:underline">Sembunyikan</button>
                                </form>
                            @endif
                        </div>
                    </div>
                    @if ($review->comment)
                        <p class="mt-3 whitespace-pre-line text-sm text-slate-700">{{ $review->comment }}</p>
                    @endif
                </article>
            @empty
                <p class="text-sm text-slate-600">Belum ada ulasan.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $reviews->links() }}</div>
    </section>
</x-admin-layout>
