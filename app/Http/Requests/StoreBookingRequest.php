<?php

namespace App\Http\Requests;

use App\Models\Booking;
use App\Models\Trip;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $trip = $this->route('trip');

        return $trip instanceof Trip && Gate::allows('create', [Booking::class, $trip]);
    }

    public function rules(): array
    {
        return [
            'seats' => ['required', 'integer', 'between:1,8'],
            'pickup_lat' => ['required', 'numeric', 'between:-90,90'],
            'pickup_lng' => ['required', 'numeric', 'between:-11,141'],
            'pickup_address' => ['required', 'string', 'max:255'],
            'pickup_note' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'seats.between' => 'Jumlah kursi harus antara 1 dan 8.',
            'pickup_lat.required' => 'Pilih titik jemput pada peta.',
            'pickup_lng.required' => 'Pilih titik jemput pada peta.',
            'pickup_lat.between' => 'Koordinat latitude tidak berada di wilayah yang valid.',
            'pickup_lng.between' => 'Koordinat longitude harus berada di wilayah Indonesia.',
            'pickup_address.required' => 'Alamat titik jemput wajib diisi.',
            'pickup_address.max' => 'Alamat titik jemput maksimal 255 karakter.',
            'pickup_note.max' => 'Catatan titik jemput maksimal 500 karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'seats' => 'jumlah kursi',
            'pickup_lat' => 'latitude titik jemput',
            'pickup_lng' => 'longitude titik jemput',
            'pickup_address' => 'alamat titik jemput',
            'pickup_note' => 'catatan titik jemput',
            'notes' => 'catatan',
        ];
    }
}
