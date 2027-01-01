<?php

namespace App\Http\Requests\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Orders;
use App\Services\Admin\OrdersService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Admin order edit: status, payment status, recipient info and note only.
 * Any other input (products, total, user_id, payment_method, email...) is ignored.
 */
class UpdateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Access is controlled by the admin route middleware (auth:admin + 2fa, permissions from T13).
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['sometimes', 'required', Rule::enum(OrderStatus::class)],
            'payment_status' => ['sometimes', 'required', Rule::enum(PaymentStatus::class)],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'phone' => ['sometimes', 'required', 'string', 'max:30'],
            'address' => ['sometimes', 'required', 'string', 'max:255'],
            'province' => ['sometimes', 'nullable', 'string', 'max:255'],
            'district' => ['sometimes', 'nullable', 'string', 'max:255'],
            'ward' => ['sometimes', 'nullable', 'string', 'max:255'],
            'note' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'cancel_reason' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->hasAny(['status', 'payment_status'])) {
                    return;
                }

                $order = Orders::find($this->route('order'));
                if (! $order) {
                    return;
                }

                $toStatus = $this->filled('status') ? OrderStatus::from((int) $this->input('status')) : $order->status;
                $toPayment = $this->filled('payment_status')
                    ? PaymentStatus::from((int) $this->input('payment_status'))
                    : $order->payment_status;

                if ($toPayment === null) {
                    return;
                }

                foreach (OrdersService::transitionErrors($order->status, $toStatus, $order->payment_status, $toPayment) as $field => $message) {
                    $validator->errors()->add($field, $message);
                }
            },
        ];
    }
}
