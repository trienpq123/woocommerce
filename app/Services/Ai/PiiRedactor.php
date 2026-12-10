<?php

namespace App\Services\Ai;

/** Che thông tin cá nhân trước khi văn bản rời khỏi hệ thống (gửi tới nhà cung cấp AI). */
class PiiRedactor
{
    public function redact(string $text): string
    {
        $patterns = [
            '/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i' => '[email]',
            '/(?<!\d)(?:\d[ -]?){13,19}(?!\d)/' => '[card]',
            '/(?<!\d)\d{12}(?!\d)/' => '[id]',
            '/(?<![\d.])(?:\+?84|0)(?:[ .\-]?\d){9}(?![\d])/' => '[phone]',
        ];

        return preg_replace(array_keys($patterns), array_values($patterns), $text) ?? $text;
    }
}
