<?php

namespace App\Http\Requests;

use App\Models\Trip;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class CompleteTripRequest extends FormRequest
{
    public function authorize(): bool
    {
        $trip = $this->route('trip');

        return $trip instanceof Trip && Gate::allows('complete', $trip);
    }

    public function rules(): array
    {
        return ['confirm' => ['required', 'accepted']];
    }

    public function messages(): array
    {
        return ['confirm.accepted' => 'Konfirmasi penyelesaian perjalanan wajib diberikan.'];
    }
}
