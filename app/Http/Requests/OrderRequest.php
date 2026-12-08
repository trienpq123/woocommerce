<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Log;

class OrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'payment_method' => ['required', 'string', 'max:255'],
            'payment_status' => ['required', 'string', 'max:255'],
            'total' => ['required'],
            'note' => ['required', 'string'],
            'products' => ['required', 'array'],
            'products.*.id' => ['required'],
            'products.*.name' => ['required', 'string', 'max:255'],
            'products.*.price' => ['required'],
            'products.*.quantity' => ['required'],
        ];
    }

    // check log validation
    public function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        Log::info($validator->errors());
        throw new \Illuminate\Validation\ValidationException($validator);
    }
}
