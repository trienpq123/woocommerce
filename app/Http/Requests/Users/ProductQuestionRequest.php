<?php

namespace App\Http\Requests\Users;

class ProductQuestionRequest extends ChatRequest
{
    /** Cần cả công tắc tổng và công tắc riêng của hỏi đáp trang sản phẩm; tắt thì 404 trước cả bước validate. */
    public function authorize(): bool
    {
        return (bool) config('ai.enabled') && (bool) config('ai.product_qa.enabled');
    }
}
