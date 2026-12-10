<?php

namespace App\Http\Requests;

use App\Models\Trip;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

class UpdateTripRequest extends FormRequest
{
    public function authorize(): bool
    {
        $trip = $this->route('trip');

        return $trip instanceof Trip && Gate::allows('update', $trip);
    }

    public function rules(): array
    {
        $capacity = $this->user()->driverProfile->passenger_seats;

        return [
            'origin_city_id' => ['sometimes', 'required', 'integer', 'exists:cities,id'],
            'destination_city_id' => ['sometimes', 'required', 'integer', 'exists:cities,id'],
            'driver_lat' => ['sometimes', 'required', 'numeric', 'between:-90,90'],
            'driver_lng' => ['sometimes', 'required', 'numeric', 'between:-180,180'],
            'driver_address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'open_at' => ['sometimes', 'required', 'date_format:Y-m-d\TH:i'],
            'price_per_seat' => ['sometimes', 'required', 'numeric', 'min:1000'],
            'total_seats' => ['sometimes', 'required', 'integer', 'between:1,'.$capacity],
            'notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $trip = $this->route('trip');

            if (! $trip instanceof Trip || $validator->errors()->has('open_at') || ! $this->exists('open_at')) {
                return;
            }

            $openAt = Carbon::parse($this->input('open_at'), config('app.display_timezone'))->utc();
            if ($openAt->format('Y-m-d H:i') === $trip->open_at->format('Y-m-d H:i')) {
                return;
            }

            if ($openAt->lt(now()->subMinutes(5))) {
                $validator->errors()->add('open_at', 'Waktu mulai menerima penumpang tidak boleh lebih dari 5 menit yang lalu.');
            } elseif ($openAt->gt(now()->addDays(7))) {
                $validator->errors()->add('open_at', 'Waktu mulai menerima penumpang maksimal 7 hari dari sekarang.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'exists' => ':attribute yang dipilih tidak tersedia.',
            'different' => 'Kota asal dan tujuan harus berbeda.',
            'driver_lat.required' => 'Pilih lokasi penjemputan di peta.',
            'driver_lng.required' => 'Pilih lokasi penjemputan di peta.',
            'driver_lat.between' => 'Pilih lokasi penjemputan di peta.',
            'driver_lng.between' => 'Pilih lokasi penjemputan di peta.',
            'open_at.date_format' => 'Masukkan tanggal dan waktu mulai menerima penumpang yang valid.',
            'price_per_seat.min' => 'Harga per kursi minimal Rp1.000.',
            'total_seats.between' => 'Jumlah kursi melebihi kapasitas kendaraan.',
        ];
    }

    public function attributes(): array
    {
        return [
            'origin_city_id' => 'kota asal',
            'destination_city_id' => 'kota tujuan',
            'driver_lat' => 'latitude lokasi penjemputan',
            'driver_lng' => 'longitude lokasi penjemputan',
            'driver_address' => 'alamat lokasi penjemputan',
            'open_at' => 'waktu mulai menerima penumpang',
            'price_per_seat' => 'harga per kursi',
            'total_seats' => 'jumlah kursi',
            'notes' => 'catatan',
        ];
    }
}
