<x-guest-layout>
    <div class="space-y-4 text-center">
        <x-auth-session-status :status="session('status')" />

        @if ($profile?->status === 'rejected')
            <h1 class="text-xl font-semibold text-red-700">Pendaftaran driver ditolak</h1>
            <p class="text-gray-700">{{ $profile->rejection_reason ?: 'Silakan hubungi admin Travelin untuk informasi lebih lanjut.' }}</p>
            <a href="{{ route('driver.resubmission.edit') }}" class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">
                Perbaiki &amp; Ajukan Ulang
            </a>
        @elseif ($profile?->status === 'pending')
            <h1 class="text-xl font-semibold text-gray-900">Menunggu persetujuan admin</h1>
            <p class="text-gray-700">Kami akan memberi tahu Anda setelah data pendaftaran driver ditinjau.</p>
        @else
            <h1 class="text-xl font-semibold text-gray-900">Data profil driver belum tersedia</h1>
            <p class="text-gray-700">Silakan hubungi admin Travelin untuk bantuan.</p>
        @endif

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="underline text-sm text-gray-600 hover:text-gray-900">Keluar</button>
        </form>
    </div>
</x-guest-layout>
