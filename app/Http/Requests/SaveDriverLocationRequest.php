<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveDriverLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'driver';
    }

    public function rules(): array
    {
        return [
            'last_lat' => ['required', 'numeric', 'between:-90,90'],
            'last_lng' => ['required', 'numeric', 'between:-180,180'],
            'last_address' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'last_lat.required' => 'Pilih lokasi Anda pada peta.',
            'last_lat.numeric' => 'Koordinat latitude tidak valid.',
            'last_lat.between' => 'Koordinat latitude harus antara -90 dan 90.',
            'last_lng.required' => 'Pilih lokasi Anda pada peta.',
            'last_lng.numeric' => 'Koordinat longitude tidak valid.',
            'last_lng.between' => 'Koordinat longitude harus antara -180 dan 180.',
            'last_address.max' => 'Alamat maksimal 255 karakter.',
        ];
    }
}
