<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateRejectedDriverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'driver'
            && $this->user()->driverProfile?->status === 'rejected';
    }

    public function rules(): array
    {
        $user = $this->user();
        $profile = $user?->driverProfile;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone' => ['required', 'string', 'regex:/^(?:\+62|62|0)8[1-9][0-9]{6,11}$/', Rule::unique('users', 'phone')->ignore($user?->id)],
            'password' => ['nullable', 'confirmed', Password::defaults()],
            'vehicle_type' => ['required', 'string', 'max:100'],
            'vehicle_model' => ['required', 'string', 'max:100'],
            'vehicle_year' => ['required', 'integer', 'between:1990,'.(now()->year + 1)],
            'vehicle_color' => ['required', 'string', 'max:50'],
            'license_plate' => [
                'required',
                'string',
                'max:20',
                'regex:/^[A-Z0-9 ]+$/',
                Rule::unique('driver_profiles', 'license_plate')->ignore($profile?->id),
            ],
            'passenger_seats' => ['required', 'integer', 'between:1,8'],
            'car_photos' => ['sometimes', 'array', 'min:1', 'max:3'],
            'car_photos.*' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'driver_photo' => ['sometimes', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'license_number' => ['required', 'string', 'max:100'],
            'license_photo' => ['sometimes', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'national_id' => ['nullable', 'string', 'max:32'],
            'national_id_photo' => ['sometimes', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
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
            'phone.regex' => 'Nomor HP harus memakai format Indonesia.',
            'emergency_contact_phone.regex' => 'Nomor kontak darurat harus memakai format HP Indonesia.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'license_plate.unique' => 'Plat nomor tersebut sudah terdaftar.',
            'car_photos.min' => 'Unggah minimal satu foto mobil jika ingin mengganti foto.',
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
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama',
            'email' => 'email',
            'phone' => 'nomor HP',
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
            'emergency_contact_phone' => 'nomor HP kontak darurat',
        ];
    }
}
