<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterDriverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'regex:/^(?:\+62|62|0)8[1-9][0-9]{6,11}$/', 'unique:users,phone'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'vehicle_type' => ['required', 'string', 'max:100'],
            'vehicle_model' => ['required', 'string', 'max:100'],
            'vehicle_year' => ['required', 'integer', 'between:1990,'.(now()->year + 1)],
            'vehicle_color' => ['required', 'string', 'max:50'],
            'license_plate' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9 ]+$/', 'unique:driver_profiles,license_plate'],
            'passenger_seats' => ['required', 'integer', 'between:1,8'],
            'car_photos' => ['required', 'array', 'min:1', 'max:3'],
            'car_photos.*' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'driver_photo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'license_number' => ['required', 'string', 'max:100'],
            'license_photo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'national_id' => ['nullable', 'string', 'max:32'],
            'national_id_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'emergency_contact_name' => ['required', 'string', 'max:255'],
            'emergency_contact_phone' => ['required', 'string', 'regex:/^(?:\+62|62|0)8[1-9][0-9]{6,11}$/'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $data = [];

        if (is_string($this->input('email'))) {
            $data['email'] = strtolower(trim($this->input('email')));
        }

        if (is_string($this->input('license_plate'))) {
            $data['license_plate'] = preg_replace('/\s+/u', ' ', strtoupper(trim($this->input('license_plate'))));
        }

        if ($data !== []) {
            $this->merge($data);
        }
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'max' => ':attribute melebihi batas maksimum.',
            'email' => 'Masukkan alamat email yang valid.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'unique' => ':attribute sudah digunakan.',
            'email.unique' => 'Email tersebut sudah terdaftar.',
            'regex' => 'Format :attribute tidak valid.',
            'phone.regex' => 'Nomor HP harus memakai format Indonesia, misalnya 081234567890 atau +6281234567890.',
            'phone.unique' => 'Nomor HP tersebut sudah terdaftar.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal :min karakter.',
            'confirmed' => 'Konfirmasi :attribute tidak cocok.',
            'integer' => ':attribute harus berupa angka bulat.',
            'between' => ':attribute harus berada dalam rentang yang diizinkan.',
            'array' => ':attribute harus berupa daftar file.',
            'image' => ':attribute harus berupa gambar.',
            'mimes' => ':attribute harus berformat JPG atau PNG.',
            'license_plate.regex' => 'Plat nomor hanya boleh berisi huruf, angka, dan spasi.',
            'license_plate.unique' => 'Plat nomor tersebut sudah terdaftar.',
            'passenger_seats.between' => 'Jumlah kursi penumpang harus antara 1 sampai 8.',
            'car_photos.min' => 'Unggah minimal satu foto mobil.',
            'car_photos.max' => 'Unggah maksimal tiga foto mobil.',
            'car_photos.*.image' => 'Setiap foto mobil harus berupa gambar.',
            'car_photos.*.mimes' => 'Foto mobil harus berformat JPG atau PNG.',
            'car_photos.*.max' => 'Ukuran setiap foto mobil maksimal 2 MB.',
            'driver_photo.image' => 'Foto driver harus berupa gambar.',
            'driver_photo.mimes' => 'Foto driver harus berformat JPG atau PNG.',
            'driver_photo.max' => 'Ukuran foto driver maksimal 2 MB.',
            'license_photo.image' => 'Foto SIM harus berupa gambar.',
            'license_photo.mimes' => 'Foto SIM harus berformat JPG atau PNG.',
            'license_photo.max' => 'Ukuran foto SIM maksimal 2 MB.',
            'national_id_photo.image' => 'Foto KTP harus berupa gambar.',
            'national_id_photo.mimes' => 'Foto KTP harus berformat JPG atau PNG.',
            'national_id_photo.max' => 'Ukuran foto KTP maksimal 2 MB.',
            'emergency_contact_phone.regex' => 'Nomor kontak darurat harus memakai format nomor HP Indonesia.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama',
            'email' => 'email',
            'phone' => 'nomor HP',
            'password' => 'kata sandi',
            'vehicle_type' => 'merek mobil',
            'vehicle_model' => 'model mobil',
            'vehicle_year' => 'tahun mobil',
            'vehicle_color' => 'warna mobil',
            'license_plate' => 'plat nomor',
            'passenger_seats' => 'jumlah kursi penumpang',
            'car_photos' => 'foto mobil',
            'driver_photo' => 'foto driver',
            'license_number' => 'nomor SIM',
            'license_photo' => 'foto SIM',
            'national_id' => 'nomor KTP',
            'national_id_photo' => 'foto KTP',
            'emergency_contact_name' => 'nama kontak darurat',
            'emergency_contact_phone' => 'nomor kontak darurat',
        ];
    }
}
