<?php

namespace App\Services\Security;

use Stevebauman\Purify\Facades\Purify;

/**
 * Allowlist-based HTML sanitizer for admin-authored rich content (SEC-25).
 *
 * Backed by HTMLPurifier (stevebauman/purify) with the `rich_content` config
 * in config/purify.php.
 */
class HtmlSanitizer
{
    public const CONFIG = 'rich_content';

    /** Per-request memo so repeated reads of the same value are cheap. */
    private static array $memo = [];

    private const MEMO_LIMIT = 200;

    public static function clean(?string $html): ?string
    {
        if ($html === null || $html === '') {
            return $html;
        }

        $key = md5($html);

        if (array_key_exists($key, self::$memo)) {
            return self::$memo[$key];
        }

        $clean = Purify::config(self::CONFIG)->clean($html);

        if (count(self::$memo) >= self::MEMO_LIMIT) {
            self::$memo = [];
        }

        return self::$memo[$key] = $clean;
    }
}
