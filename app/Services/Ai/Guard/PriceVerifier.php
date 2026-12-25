<?php

namespace App\Services\Ai\Guard;

/**
 * Kiểm tra mọi số tiền AI nhắc tới có khớp giá thật của các sản phẩm đã đưa cho nó không.
 * Chặn lỗi "bịa giá" (rủi ro uy tín lớn nhất của chatbot bán hàng).
 *
 * Nhận dạng: số kèm đơn vị tiền (đ, đồng, vnđ, triệu, tr, k, nghìn), dạng "9tr5" / "9 triệu 500",
 * dấu nghìn bằng chấm/phẩy/khoảng trắng, số trần dạng nhóm nghìn ("9.990.000") hoặc từ 6 chữ số, và số viết bằng chữ
 * ("chín triệu rưỡi"). Thông số như "5000mAh", "12MP", "120Hz", số điện thoại không bị nhầm là giá.
 *
 * Giới hạn đã biết: chỉ so với TẬP giá của các sản phẩm được gợi ý, không gán đúng giá cho đúng sản phẩm.
 */
class PriceVerifier
{
    private const MONEY_UNIT = 'vn[đd]|đồng|dong|đ|₫|tri[eệ]u|tr|ngh[iì]n|ng[aà]n|k';

    private const TOLERANCE = 0.01; // "khoảng 9 triệu" cho giá 8.990.000đ vẫn hợp lệ, "9 triệu" cho 9,5 triệu thì không

    private const WORDS = ['một' => 1, 'hai' => 2, 'ba' => 3, 'bốn' => 4, 'năm' => 5, 'sáu' => 6, 'bảy' => 7, 'tám' => 8, 'chín' => 9, 'mười' => 10];

    /**
     * @param  list<float|int>  $allowed  các giá thật (VND) được phép xuất hiện
     * @return list<float> các số tiền trong câu trả lời KHÔNG khớp giá nào (rỗng = hợp lệ)
     */
    public function unverified(string $text, array $allowed): array
    {
        $bad = [];

        foreach ($this->amounts(mb_strtolower($text)) as $amount) {
            if (! $this->matchesAny($amount, $allowed)) {
                $bad[] = $amount;
            }
        }

        return $bad;
    }

    /** @return list<float> */
    private function amounts(string $text): array
    {
        $out = [];
        $unit = self::MONEY_UNIT;
        $sep = '[.,\s\x{00A0}]';
        $number = "(\\d{1,3}(?:{$sep}\\d{3})+|\\d+(?:[.,]\\d+)?)";

        // 1) Số + đơn vị (kèm phần lẻ sau triệu/nghìn: "9tr5", "9 triệu 500")
        preg_match_all('/(?<![\p{L}\p{N}.,])'.$number.'\s*('.$unit.')(?:\s*(\d{1,3}))?(?![\p{L}\p{N}])/u', $text, $m, PREG_SET_ORDER);
        foreach ($m as $x) {
            $base = $this->toVnd($x[1], $x[2]);
            $mult = $this->multiplier($x[2]);
            if (isset($x[3]) && $x[3] !== '' && $mult > 1) {
                $base += ((int) $x[3] / (10 ** strlen($x[3]))) * $mult;
            }
            $out[] = $base;
        }

        // 2) Số trần: có dấu phân nhóm nghìn ("250.000", "9.990.000") hoặc 6–9 chữ số liền không bắt đầu bằng 0 ("9990000");
        //    không dính chữ cái phía sau (nên "5.000 mAh" không bị nhầm là giá)
        preg_match_all('/(?<![\p{L}\p{N}.,])(\d{1,3}(?:[.,]\d{3})+|[1-9]\d{5,8})(?![\p{L}\p{N}]|[.,]\d)(?!\s*(?:mah|mp|hz|ghz|mhz|gb|mb|tb|kb|w|mm|cm|kg|g|nits|ppi|inch|lượt|lần|người|sản phẩm|đánh giá|bình luận)(?![\p{L}]))/u', $text, $m);
        foreach ($m[1] as $bare) {
            $out[] = (float) preg_replace('/\D/', '', $bare);
        }

        // 3a) Số bằng chữ có "trăm": "hai trăm nghìn", "hai trăm năm mươi nghìn", "một trăm triệu"
        $w = implode('|', array_keys(self::WORDS));
        $composite = '/(?<![\p{L}])('.$w.')\s+tr[aă]m(?:\s+(m[uư][oờ]i|(?:'.$w.')\s+m[uư][oơ]i)(?:\s+('.$w.'))?|\s+l[eẻ]\s+('.$w.'))?\s*(tri[eệ]u|ngh[iì]n|ng[aà]n)/u';
        preg_match_all($composite, $text, $m, PREG_SET_ORDER);
        foreach ($m as $x) {
            $tens = 0;
            if (! empty($x[2])) {
                $tens = str_starts_with($x[2], 'm') ? 10 : (self::WORDS[trim(explode(' ', $x[2])[0])] * 10);
            }
            $ones = ! empty($x[3]) ? self::WORDS[$x[3]] : (! empty($x[4]) ? self::WORDS[$x[4]] : 0);
            $out[] = (self::WORDS[$x[1]] * 100 + $tens + $ones) * $this->multiplier($x[5]);
        }
        // Còn "trăm ... nghìn/triệu" mà không đọc được theo mẫu trên: không đoán, coi là chưa xác minh (không khớp giá nào).
        $unparsed = preg_match_all('/tr[aă]m.{0,30}?(tri[eệ]u|ngh[iì]n|ng[aà]n)/u', $text) - count($m);
        for ($i = 0; $i < $unparsed; $i++) {
            $out[] = -1.0;
        }

        // 3) Số bằng chữ: "chín triệu", "chín triệu rưỡi", "hai trăm nghìn" (chỉ các dạng thông dụng)
        $words = implode('|', array_keys(self::WORDS));
        preg_match_all('/(?<![\p{L}])('.$words.')\s*(tri[eệ]u|ngh[iì]n|ng[aà]n)(\s*r[uư][oơờởỡớợ]i)?/u', $text, $m, PREG_SET_ORDER);
        foreach ($m as $x) {
            $out[] = (self::WORDS[$x[1]] + (! empty($x[3]) ? 0.5 : 0)) * $this->multiplier($x[2]);
        }

        return $out;
    }

    private function multiplier(string $unit): int
    {
        return match (true) {
            str_starts_with($unit, 'tri'), $unit === 'tr' => 1_000_000,
            str_starts_with($unit, 'ng'), $unit === 'k' => 1_000,
            default => 1,
        };
    }

    private function toVnd(string $number, string $unit): float
    {
        $grouped = preg_match('/^\d{1,3}(?:[.,\s\x{00A0}]\d{3})+$/u', $number) === 1; // 9.990.000 / 9 000 000 là hàng nghìn, 9,5 là thập phân
        $value = (float) ($grouped ? preg_replace('/\D/u', '', $number) : str_replace(',', '.', $number));

        return $value * $this->multiplier($unit);
    }

    /** @param list<float|int> $allowed */
    private function matchesAny(float $amount, array $allowed): bool
    {
        foreach ($allowed as $price) {
            if ($price > 0 && abs($amount - $price) / $price <= self::TOLERANCE) {
                return true;
            }
        }

        return false;
    }
}
