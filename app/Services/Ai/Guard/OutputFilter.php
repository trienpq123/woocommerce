<?php

namespace App\Services\Ai\Guard;

use Illuminate\Support\Str;

/**
 * Làm sạch câu trả lời của LLM trước khi hiển thị cho khách (coi đầu ra là không tin cậy):
 *  - bỏ thẻ HTML thật (giữ nguyên chữ như "giá <5 triệu");
 *  - bỏ ảnh markdown (kênh rò dữ liệu qua URL ảnh tự tải), mọi dạng "reference" và liên kết tới tên miền lạ (chống phishing);
 *  - phát hiện rò rỉ chỉ dẫn hệ thống;
 *  - cắt độ dài.
 * Trả về null nếu câu trả lời không dùng được, caller phải thay bằng câu từ chối.
 */
class OutputFilter
{
    private const HIDDEN = '[liên kết đã bị ẩn]';

    /**
     * @param  list<string>  $secrets  các đoạn chỉ dẫn hệ thống không được xuất hiện trong câu trả lời
     */
    public function filter(string $text, array $secrets = []): ?string
    {
        $text = preg_replace('/\p{Cf}+/u', '', $text) ?? '';                               // ký tự tàng hình (zero-width...)
        $text = preg_replace('/<!--.*?-->/su', '', $text) ?? '';
        $text = preg_replace('~</?[a-zA-Z][^>]*>~u', '', $text) ?? '';              // chỉ bỏ thẻ thật, không đụng "<5 triệu"

        if ($this->leaks($text, $secrets)) {
            return null;
        }

        $text = preg_replace('/^[ \t]*\[[^\]\n]{1,200}\]:[^\n]*$/mu', '', $text) ?? '';    // định nghĩa link kiểu reference
        $text = preg_replace('/!\[[^\]]{0,200}\]\s*(\([^)]{0,2000}\)|\[[^\]]*\])/u', '', $text) ?? ''; // ảnh (inline + reference)
        $text = preg_replace('/\[([^\]]{0,200})\]\[[^\]]*\]/u', '$1', $text) ?? '';          // link reference -> chỉ giữ chữ
        $text = preg_replace_callback('/\[([^\]]{0,200})\]\(([^)\n]{0,2000})\)/u', fn ($m) => $this->allowed(trim(strtok($m[2].' ', ' '))) ? $m[0] : $m[1], $text) ?? '';
        $text = preg_replace_callback('~\bhttps?://[^\s<>)\]]{1,2000}~iu', fn ($m) => $this->allowed($m[0]) ? $m[0] : self::HIDDEN, $text) ?? '';
        $text = preg_replace('~(?<![\w./@:-])www\.[^\s<>)\]]{1,2000}~iu', self::HIDDEN, $text) ?? '';

        $max = (int) config('ai.guard.max_output_chars');
        $text = trim($max > 0 ? mb_substr($text, 0, $max) : $text);

        return $text === '' ? null : $text;
    }

    /** Chỉ cho đường dẫn nội bộ an toàn hoặc http(s) tới tên miền được phép. Mọi thứ khác (kể cả URL lạ dạng `\`, `@`) bị chặn. */
    private function allowed(string $url): bool
    {
        if ($url === '' || preg_match('/[\\\\\s\x00-\x1F\x7F]/', $url) === 1) {
            return false;
        }

        if ($url[0] === '/') {
            return ! str_starts_with($url, '//');
        }

        $parts = parse_url($url);
        if ($parts === false || ! in_array(Str::lower($parts['scheme'] ?? ''), ['http', 'https'], true) || isset($parts['user']) || ! isset($parts['host'])) {
            return false;
        }

        $allowed = array_filter([
            parse_url((string) config('app.url'), PHP_URL_HOST),
            ...array_map('strval', (array) config('ai.guard.allowed_hosts')),
        ]);

        return in_array(Str::lower($parts['host']), array_map(Str::lower(...), $allowed), true);
    }

    /** @param list<string> $secrets */
    private function leaks(string $text, array $secrets): bool
    {
        $haystack = $this->normalize($text);

        foreach ($secrets as $secret) {
            foreach (preg_split('/[.!?\n]+/u', $secret) ?: [] as $sentence) {
                $sentence = $this->normalize($sentence);
                if (mb_strlen($sentence) >= 30 && str_contains($haystack, $sentence)) {
                    return true;
                }
            }
        }

        return false;
    }

    /** Chữ thường, bỏ ký tự tàng hình và dấu câu, gộp khoảng trắng: để so khớp không bị lách bằng định dạng. */
    private function normalize(string $text): string
    {
        $text = preg_replace(['/\p{Cf}+/u', '/[^\p{L}\p{N}]+/u'], ['', ' '], Str::lower($text)) ?? '';

        return trim($text);
    }
}
