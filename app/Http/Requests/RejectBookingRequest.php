<?php

namespace App\Http\Requests;

class RejectBookingRequest extends RespondToBookingRequest
{
    public function rules(): array
    {
        return [
            'reason' => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return ['reason.max' => 'Alasan penolakan maksimal 500 karakter.'];
    }
}
