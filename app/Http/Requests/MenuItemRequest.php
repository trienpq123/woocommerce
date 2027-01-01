<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class MenuItemRequest extends FormRequest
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'menu_id' => ['required', 'integer'],
            'label' => ['required', 'string'],
            'url' => ['nullable', 'string'],
            'target' => ['required', 'string'],
            'icon' => ['nullable', 'string'],
            'parent_id' => ['nullable', 'integer'],
            'order' => ['required', 'integer'],
            'status' => ['required', 'string'],
            'type' => ['nullable', 'string'],
            'layout' => ['nullable', 'integer'],
            'referenced_id' => ['nullable'],
        ];
    }
}
