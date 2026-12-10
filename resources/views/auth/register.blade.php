<x-guest-layout>
    <div x-data="{ role: @js(old('account_role', 'passenger')) }">
        <h1 class="text-xl font-semibold text-gray-900">Buat akun Travelin</h1>

        <form
            class="mt-6 space-y-4"
            method="POST"
            action="{{ route('register.passenger') }}"
            x-bind:action="role === 'driver' ? '{{ route('register.driver') }}' : '{{ route('register.passenger') }}'"
            enctype="multipart/form-data"
        >
            @csrf

            <fieldset>
                <legend class="text-sm font-medium text-gray-700">Daftar sebagai</legend>
                <div class="mt-2 flex gap-6">
                    <label class="inline-flex items-center gap-2">
                        <input type="radio" name="account_role" value="passenger" x-model="role">
                        <span>Saya Penumpang</span>
                    </label>
                    <label class="inline-flex items-center gap-2">
                        <input type="radio" name="account_role" value="driver" x-model="role">
                        <span>Saya Driver</span>
                    </label>
                </div>
            </fieldset>

            <div>
                <x-input-label for="name" value="Nama lengkap" />
                <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autocomplete="name" />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="email" value="Email" />
                <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="email" />
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="phone" value="Nomor HP" />
                <x-text-input id="phone" class="block mt-1 w-full" type="tel" name="phone" :value="old('phone')" placeholder="081234567890 atau +6281234567890" required autocomplete="tel" />
                <x-input-error :messages="$errors->get('phone')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="password" value="Kata sandi" />
                <x-text-input id="password" class="block mt-1 w-full" type="password" name="password" required autocomplete="new-password" />
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="password_confirmation" value="Konfirmasi kata sandi" />
                <x-text-input id="password_confirmation" class="block mt-1 w-full" type="password" name="password_confirmation" required autocomplete="new-password" />
                <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
            </div>

            <section x-show="role === 'driver'" x-cloak class="space-y-4 border-t pt-4">
                <h2 class="font-semibold text-gray-900">Data kendaraan dan verifikasi driver</h2>

                <div>
                    <x-input-label for="vehicle_type" value="Merek mobil" />
                    <x-text-input id="vehicle_type" class="block mt-1 w-full" type="text" name="vehicle_type" :value="old('vehicle_type')" x-bind:disabled="role !== 'driver'" x-bind:required="role === 'driver'" />
                    <x-input-error :messages="$errors->get('vehicle_type')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="vehicle_model" value="Model mobil" />
                    <x-text-input id="vehicle_model" class="block mt-1 w-full" type="text" name="vehicle_model" :value="old('vehicle_model')" x-bind:disabled="role !== 'driver'" x-bind:required="role === 'driver'" />
                    <x-input-error :messages="$errors->get('vehicle_model')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="vehicle_year" value="Tahun mobil" />
                    <x-text-input id="vehicle_year" class="block mt-1 w-full" type="number" name="vehicle_year" :value="old('vehicle_year')" min="1990" max="{{ now()->year + 1 }}" x-bind:disabled="role !== 'driver'" x-bind:required="role === 'driver'" />
                    <x-input-error :messages="$errors->get('vehicle_year')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="vehicle_color" value="Warna mobil" />
                    <x-text-input id="vehicle_color" class="block mt-1 w-full" type="text" name="vehicle_color" :value="old('vehicle_color')" x-bind:disabled="role !== 'driver'" x-bind:required="role === 'driver'" />
                    <x-input-error :messages="$errors->get('vehicle_color')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="license_plate" value="Plat nomor" />
                    <x-text-input id="license_plate" class="block mt-1 w-full uppercase" type="text" name="license_plate" :value="old('license_plate')" placeholder="BE 1234 AB" x-bind:disabled="role !== 'driver'" x-bind:required="role === 'driver'" />
                    <x-input-error :messages="$errors->get('license_plate')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="passenger_seats" value="Jumlah kursi penumpang (1–8, tidak termasuk driver)" />
                    <x-text-input id="passenger_seats" class="block mt-1 w-full" type="number" name="passenger_seats" :value="old('passenger_seats')" min="1" max="8" x-bind:disabled="role !== 'driver'" x-bind:required="role === 'driver'" />
                    <x-input-error :messages="$errors->get('passenger_seats')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="car_photos" value="Foto mobil (1–3 foto, JPG/PNG, maks. 2 MB per foto)" />
                    <input id="car_photos" class="block mt-1 w-full text-sm" type="file" name="car_photos[]" accept=".jpg,.jpeg,.png,image/jpeg,image/png" multiple x-bind:disabled="role !== 'driver'" x-bind:required="role === 'driver'">
                    <x-input-error :messages="$errors->get('car_photos')" class="mt-2" />
                    <x-input-error :messages="$errors->get('car_photos.0')" class="mt-2" />
                    <x-input-error :messages="$errors->get('car_photos.*')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="driver_photo" value="Foto driver (JPG/PNG, maks. 2 MB)" />
                    <input id="driver_photo" class="block mt-1 w-full text-sm" type="file" name="driver_photo" accept=".jpg,.jpeg,.png,image/jpeg,image/png" x-bind:disabled="role !== 'driver'" x-bind:required="role === 'driver'">
                    <x-input-error :messages="$errors->get('driver_photo')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="license_number" value="Nomor SIM" />
                    <x-text-input id="license_number" class="block mt-1 w-full" type="text" name="license_number" :value="old('license_number')" x-bind:disabled="role !== 'driver'" x-bind:required="role === 'driver'" />
                    <x-input-error :messages="$errors->get('license_number')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="license_photo" value="Foto SIM (JPG/PNG, maks. 2 MB)" />
                    <input id="license_photo" class="block mt-1 w-full text-sm" type="file" name="license_photo" accept=".jpg,.jpeg,.png,image/jpeg,image/png" x-bind:disabled="role !== 'driver'" x-bind:required="role === 'driver'">
                    <x-input-error :messages="$errors->get('license_photo')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="national_id" value="Nomor KTP (opsional)" />
                    <x-text-input id="national_id" class="block mt-1 w-full" type="text" name="national_id" :value="old('national_id')" x-bind:disabled="role !== 'driver'" />
                    <x-input-error :messages="$errors->get('national_id')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="national_id_photo" value="Foto KTP (opsional, JPG/PNG, maks. 2 MB)" />
                    <input id="national_id_photo" class="block mt-1 w-full text-sm" type="file" name="national_id_photo" accept=".jpg,.jpeg,.png,image/jpeg,image/png" x-bind:disabled="role !== 'driver'">
                    <x-input-error :messages="$errors->get('national_id_photo')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="emergency_contact_name" value="Nama kontak darurat" />
                    <x-text-input id="emergency_contact_name" class="block mt-1 w-full" type="text" name="emergency_contact_name" :value="old('emergency_contact_name')" x-bind:disabled="role !== 'driver'" x-bind:required="role === 'driver'" />
                    <x-input-error :messages="$errors->get('emergency_contact_name')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="emergency_contact_phone" value="Nomor HP kontak darurat" />
                    <x-text-input id="emergency_contact_phone" class="block mt-1 w-full" type="tel" name="emergency_contact_phone" :value="old('emergency_contact_phone')" placeholder="081234567890" x-bind:disabled="role !== 'driver'" x-bind:required="role === 'driver'" />
                    <x-input-error :messages="$errors->get('emergency_contact_phone')" class="mt-2" />
                </div>

                <p class="text-sm text-gray-600">Foto SIM dan KTP hanya dapat dilihat oleh Anda dan admin.</p>
            </section>

            <x-input-error :messages="$errors->get('registration')" />

            <div class="flex items-center justify-between pt-2">
                <a class="underline text-sm text-gray-600 hover:text-gray-900" href="{{ route('login') }}">Sudah punya akun? Masuk</a>
                <x-primary-button>
                    <span x-text="role === 'driver' ? 'Daftar sebagai driver' : 'Daftar sebagai penumpang'">Daftar</span>
                </x-primary-button>
            </div>
        </form>
    </div>
</x-guest-layout>
