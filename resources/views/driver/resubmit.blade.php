<x-guest-layout>
    <h1 class="text-xl font-semibold text-gray-900">Perbaiki Data Driver</h1>
    <p class="mt-2 text-sm text-gray-600">Perbarui data yang diminta. Foto hanya diganti jika Anda mengunggah foto baru.</p>

    <form method="POST" action="{{ route('driver.resubmission.update') }}" enctype="multipart/form-data" class="mt-6 space-y-4">
        @csrf
        @method('PATCH')

        <div>
            <x-input-label for="name" value="Nama lengkap" />
            <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $profile->user->name)" required />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $profile->user->email)" required />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="phone" value="Nomor HP" />
            <x-text-input id="phone" name="phone" type="tel" class="mt-1 block w-full" :value="old('phone', $profile->user->phone)" required />
            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password" value="Kata sandi baru (opsional)" />
            <x-text-input id="password" name="password" type="password" class="mt-1 block w-full" autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password_confirmation" value="Konfirmasi kata sandi baru" />
            <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" autocomplete="new-password" />
        </div>

        <div>
            <x-input-label for="vehicle_type" value="Merek mobil" />
            <x-text-input id="vehicle_type" name="vehicle_type" class="mt-1 block w-full" :value="old('vehicle_type', $profile->vehicle_type)" required />
            <x-input-error :messages="$errors->get('vehicle_type')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="vehicle_model" value="Model mobil" />
            <x-text-input id="vehicle_model" name="vehicle_model" class="mt-1 block w-full" :value="old('vehicle_model', $profile->vehicle_model)" required />
            <x-input-error :messages="$errors->get('vehicle_model')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="vehicle_year" value="Tahun mobil" />
            <x-text-input id="vehicle_year" name="vehicle_year" type="number" min="1990" max="{{ now()->year + 1 }}" class="mt-1 block w-full" :value="old('vehicle_year', $profile->vehicle_year)" required />
            <x-input-error :messages="$errors->get('vehicle_year')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="vehicle_color" value="Warna mobil" />
            <x-text-input id="vehicle_color" name="vehicle_color" class="mt-1 block w-full" :value="old('vehicle_color', $profile->vehicle_color)" required />
            <x-input-error :messages="$errors->get('vehicle_color')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="license_plate" value="Plat nomor" />
            <x-text-input id="license_plate" name="license_plate" class="mt-1 block w-full uppercase" :value="old('license_plate', $profile->license_plate)" required />
            <x-input-error :messages="$errors->get('license_plate')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="passenger_seats" value="Jumlah kursi penumpang (1–8)" />
            <x-text-input id="passenger_seats" name="passenger_seats" type="number" min="1" max="8" class="mt-1 block w-full" :value="old('passenger_seats', $profile->passenger_seats)" required />
            <x-input-error :messages="$errors->get('passenger_seats')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="car_photos" value="Foto mobil baru (opsional, pilih 1–3 foto JPG/PNG, maks. 2 MB per foto)" />
            <input id="car_photos" name="car_photos[]" type="file" accept=".jpg,.jpeg,.png,image/jpeg,image/png" multiple class="mt-1 block w-full text-sm">
            <x-input-error :messages="$errors->get('car_photos')" class="mt-2" />
            <x-input-error :messages="$errors->get('car_photos.*')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="driver_photo" value="Foto driver baru (opsional, JPG/PNG maks. 2 MB)" />
            <input id="driver_photo" name="driver_photo" type="file" accept=".jpg,.jpeg,.png,image/jpeg,image/png" class="mt-1 block w-full text-sm">
            <x-input-error :messages="$errors->get('driver_photo')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="license_number" value="Nomor SIM" />
            <x-text-input id="license_number" name="license_number" class="mt-1 block w-full" :value="old('license_number', $profile->license_number)" required />
            <x-input-error :messages="$errors->get('license_number')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="license_photo" value="Foto SIM baru (opsional, JPG/PNG maks. 2 MB)" />
            <input id="license_photo" name="license_photo" type="file" accept=".jpg,.jpeg,.png,image/jpeg,image/png" class="mt-1 block w-full text-sm">
            <x-input-error :messages="$errors->get('license_photo')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="national_id" value="Nomor KTP (opsional)" />
            <x-text-input id="national_id" name="national_id" class="mt-1 block w-full" :value="old('national_id', $profile->national_id)" />
            <x-input-error :messages="$errors->get('national_id')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="national_id_photo" value="Foto KTP baru (opsional, JPG/PNG maks. 2 MB)" />
            <input id="national_id_photo" name="national_id_photo" type="file" accept=".jpg,.jpeg,.png,image/jpeg,image/png" class="mt-1 block w-full text-sm">
            <x-input-error :messages="$errors->get('national_id_photo')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="emergency_contact_name" value="Nama kontak darurat" />
            <x-text-input id="emergency_contact_name" name="emergency_contact_name" class="mt-1 block w-full" :value="old('emergency_contact_name', $profile->emergency_contact_name)" required />
            <x-input-error :messages="$errors->get('emergency_contact_name')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="emergency_contact_phone" value="Nomor HP kontak darurat" />
            <x-text-input id="emergency_contact_phone" name="emergency_contact_phone" type="tel" class="mt-1 block w-full" :value="old('emergency_contact_phone', $profile->emergency_contact_phone)" required />
            <x-input-error :messages="$errors->get('emergency_contact_phone')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between pt-2">
            <a href="{{ route('driver.status') }}" class="text-sm text-gray-600 underline">Kembali</a>
            <x-primary-button>Ajukan Ulang</x-primary-button>
        </div>
    </form>
</x-guest-layout>
