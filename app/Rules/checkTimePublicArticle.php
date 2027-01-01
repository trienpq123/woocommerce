<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class checkTimePublicArticle implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Only validate time for create requests (POST)
        if (request()->isMethod('POST') && strtotime($value) < time()) {
            $fail(__('admin.article.public_time_error'));
        }
    }
}
