<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UserRequest extends FormRequest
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
            'first_name' => [
                'required',
                'string',
                'max:255',
                // 'regex:/^[a-zA-Z\s]+$/'
            ],
            'last_name' => [
                'required',
                'string',
                'max:255',
                // 'regex:/^[a-zA-Z\s]+$/'
            ],
            'email' => [
                'required',
                'unique:users,email',
                'max:255',
            ],
            'password' => [
                'nullable',
                'string',
                'min:12',
            ],
            'role' => [
                'required',
                'string',
                'in:user,admin',
            ],
            'roles' => [
                'nullable',
                'array',
                'min:1',
            ],
            'roles.*' => [
                'required',
                'string',
                'exists:roles,name',
            ],
            'permissions' => [
                'nullable',
                'array',
                'min:1',
            ],
            'permissions.*' => [
                'required',
                'string',
                'exists:permissions,name',
            ],
        ];
    }
}
