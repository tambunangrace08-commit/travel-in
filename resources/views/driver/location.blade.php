<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">Lokasi Saya</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-4xl space-y-5 px-4 sm:px-6 lg:px-8">
            <x-auth-session-status :status="session('status')" />
            @if ($errors->any())
                <div class="rounded-md bg-red-50 p-4 text-red-800">
                    <ul class="list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <section class="rounded-lg bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-600">
                    Lokasi terakhir:
                    <span class="font-medium text-slate-900">
                        {{ $user->location_updated_at?->locale('id')->diffForHumans() ?? 'Belum pernah diperbarui' }}
                    </span>
                </p>
                <form method="POST" action="{{ route('driver.location.update') }}" class="mt-4 space-y-5">
                    @csrf
                    <x-driver-location-map
                        location-label="Lokasi Anda saat ini"
                        :latitude="old('last_lat', $user->last_lat)"
                        :longitude="old('last_lng', $user->last_lng)"
                        :address="old('last_address', $user->last_address)"
                        :center-latitude="$user->last_lat ?? -5.4292"
                        :center-longitude="$user->last_lng ?? 105.2610"
                        latitude-field="last_lat"
                        longitude-field="last_lng"
                        address-field="last_address"
                        :saved-latitude="$user->last_lat"
                        :saved-longitude="$user->last_lng"
                        :saved-address="$user->last_address"
                    />
                    <div class="flex justify-end">
                        <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">
                            Simpan lokasi
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </div>
</x-app-layout>
