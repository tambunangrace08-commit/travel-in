<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SearchTripRequest extends FormRequest
{
    private const SORT_OPTIONS = ['terdekat', 'termurah', 'rating', 'terbaru_dibuka'];

    protected function prepareForValidation(): void
    {
        $sort = $this->query('urut');
        $hasRouteInput = collect(['origin_city_id', 'destination_city_id', 'departure_date', 'seats'])
            ->contains(fn (string $field): bool => $this->query->has($field));

        $this->merge([
            'urut' => is_string($sort) && in_array($sort, self::SORT_OPTIONS, true)
                ? $sort
                : 'terdekat',
        ]);

        if ($this->filled('passenger_lat') && $this->filled('passenger_lng')) {
            $this->merge(['urut' => 'terdekat']);
        }

        if ($hasRouteInput && ! $this->query->has('seats')) {
            $this->merge(['seats' => 1]);
        }
    }

    public function rules(): array
    {
        $searching = $this->hasSearch();
        $required = $searching ? 'required' : 'nullable';

        return [
            'origin_city_id' => [$required, 'integer', 'exists:cities,id'],
            'destination_city_id' => [$required, 'integer', 'different:origin_city_id', 'exists:cities,id'],
            'departure_date' => [$required, 'date_format:Y-m-d'],
            'seats' => [$required, 'integer', 'between:1,8'],
            'passenger_lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:passenger_lng'],
            'passenger_lng' => ['nullable', 'numeric', 'between:-180,180', 'required_with:passenger_lat'],
            'urut' => ['required', 'in:'.implode(',', self::SORT_OPTIONS)],
        ];
    }

    public function hasSearch(): bool
    {
        return collect(['origin_city_id', 'destination_city_id', 'departure_date', 'seats'])
            ->contains(fn (string $field): bool => $this->query->has($field));
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'exists' => ':attribute yang dipilih tidak tersedia.',
            'different' => 'Kota asal dan tujuan harus berbeda.',
            'departure_date.date_format' => 'Format tanggal mulai menerima penumpang tidak valid.',
            'seats.between' => 'Jumlah kursi harus antara 1 dan 8.',
            'passenger_lat.required_with' => 'Tentukan latitude dan longitude lokasi Anda.',
            'passenger_lng.required_with' => 'Tentukan latitude dan longitude lokasi Anda.',
        ];
    }

    public function attributes(): array
    {
        return [
            'origin_city_id' => 'kota asal',
            'destination_city_id' => 'kota tujuan',
            'departure_date' => 'tanggal mulai menerima penumpang',
            'seats' => 'jumlah kursi',
            'passenger_lat' => 'latitude lokasi Anda',
            'passenger_lng' => 'longitude lokasi Anda',
            'urut' => 'urutan hasil',
        ];
    }
}
