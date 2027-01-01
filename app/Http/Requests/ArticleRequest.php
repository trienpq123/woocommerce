<?php

namespace App\Http\Requests;

use App\Enums\ArticleStatus;
use App\Rules\checkTimePublicArticle;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ArticleRequest extends FormRequest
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
            'title' => ['required', 'string'],
            'slug' => ['nullable', 'string'],
            'content' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'extensions:jpg,jpeg,png,webp,gif', 'max:4096'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'meta_title' => ['nullable', 'string'],
            'meta_description' => ['nullable', 'string'],
            'meta_keywords' => ['nullable', 'string'],
            'published_at' => ['nullable', 'date', new checkTimePublicArticle],
            'status' => ['nullable', Rule::in(ArticleStatus::getAllValue())],
            'tags' => ['nullable', 'string'],
            'topic_id' => ['nullable', 'exists:topics,id'],
        ];
    }
}
