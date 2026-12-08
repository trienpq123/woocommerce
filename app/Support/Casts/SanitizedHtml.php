<?php

namespace App\Support\Casts;

use App\Services\Security\HtmlSanitizer;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Sanitizes HTML when it is written (so the DB holds clean HTML) and again
 * when it is read, so legacy rows saved before SEC-25 render safely too.
 */
class SanitizedHtml implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : HtmlSanitizer::clean((string) $value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : HtmlSanitizer::clean((string) $value);
    }
}
