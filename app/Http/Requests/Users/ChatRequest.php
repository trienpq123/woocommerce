<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;

class ChatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // khách vãng lai được hỏi; chống lạm dụng bằng giới hạn lượt theo người
    }

    public function rules(): array
    {
        return [
            // Giới hạn cứng ở đây để câu quá dài bị từ chối rõ ràng, thay vì bị cắt âm thầm ở tầng sau.
            'message' => ['required', 'string', 'min:2', 'max:'.(int) config('ai.limits.max_question_chars', 1000)],
        ];
    }

    public function messages(): array
    {
        return [
            'message.required' => 'Bạn hãy nhập câu hỏi.',
            'message.min' => 'Câu hỏi quá ngắn.',
            'message.max' => 'Câu hỏi quá dài, vui lòng rút gọn.',
        ];
    }
}
