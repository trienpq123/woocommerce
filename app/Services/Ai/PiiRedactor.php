<?php

namespace App\Services\Ai;

/**
 * Che thông tin cá nhân trước khi văn bản rời khỏi hệ thống (gửi tới nhà cung cấp AI).
 * Đây là lớp bảo vệ cơ bản bằng regex, không bắt được mọi dạng (vd. số viết bằng chữ);
 * không thay thế việc không đưa dữ liệu nhạy cảm vào prompt.
 */
class PiiRedactor
{
    /** Văn bản dài hơn mức này bị cắt trước khi che, để regex không bị tấn công bằng chuỗi cực dài. */
    private const MAX_LENGTH = 50000;

    public function redact(string $text): string
    {
        // PHP 8.3 may replace malformed bytes during mb_substr instead of preserving them.
        // Reject invalid input before truncating so this boundary always fails closed.
        if (! mb_check_encoding($text, 'UTF-8')) {
            return '';
        }

        $text = mb_substr($text, 0, self::MAX_LENGTH, 'UTF-8');

        $patterns = [
            '/[\w.%+\-]{1,64}@[\w.\-]{1,190}\.[a-z]{2,}/iu' => '[email]',
            '/(?<!\d)(?:\d[ -]?){13,}(?!\d)/u' => '[card]', // gồm cả chuỗi số dài bất thường
            '/(?<!\d)\d{12}(?!\d)/u' => '[id]',
            '/(?<!\d)(?:\(?\+?84\)?|0)(?:[ .\-]?\d){9}(?!\d)/u' => '[phone]',
        ];

        $result = preg_replace(array_keys($patterns), array_values($patterns), $text);

        // Fail-closed: regex lỗi (giới hạn backtrack...) thì bỏ cả văn bản, không gửi bản chưa che.
        return $result ?? '';
    }
}
