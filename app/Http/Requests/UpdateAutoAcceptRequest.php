<?php

namespace App\Http\Requests;

use App\Models\Trip;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateAutoAcceptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('toggleAutoAccept', Trip::class);
    }

    public function rules(): array
    {
        return [
            'auto_accept' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['auto_accept.boolean' => 'Pilihan terima otomatis tidak valid.'];
    }
}
