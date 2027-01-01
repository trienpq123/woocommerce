<?php

namespace App\Http\Requests\Users\Payments;

use App\Enums\PaymentMethod;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'payment_method' => ['required', 'integer', 'in:'.implode(',', array_column(PaymentMethod::enabledCases(), 'value'))],
        ];
    }

    public function messages()
    {
        return [
            'payment_method.required' => 'Phương thức thanh toán là bắt buộc.',
            'payment_method.integer' => 'Phương thức thanh toán không hợp lệ.',
            'payment_method.in' => 'Phương thức thanh toán không hợp lệ.',
        ];
    }
}
