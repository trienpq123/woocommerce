<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'full_name'       => ['required', 'string', 'max:255'],
            'phone_number'    => ['required', 'string', 'max:20'],
            'email_address'   => ['nullable', 'email', 'max:255'],
            'address'         => ['required', 'string', 'max:255'],
            'province_code'   => ['nullable', 'string'],
            'province_name'   => ['nullable', 'string'],
            'district_code'   => ['nullable', 'string'],
            'district_name'   => ['nullable', 'string'],
            'ward_code'       => ['nullable', 'string'],
            'ward_name'       => ['nullable', 'string'],
            'notes'           => ['nullable', 'string'],
        ];
    }
}
