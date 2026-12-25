<?php

namespace App\Services\Ai\Eval;

use InvalidArgumentException;

/** Đọc bộ câu hỏi mẫu từ file JSON và kiểm tra định dạng (lỗi nói rõ câu số mấy). */
final class EvalSet
{
    /** @return list<EvalCase> */
    public static function fromFile(string $path): array
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new InvalidArgumentException("Không đọc được file bộ câu hỏi: $path");
        }

        return self::fromJson((string) file_get_contents($path));
    }

    /** @return list<EvalCase> */
    public static function fromJson(string $json): array
    {
        $data = json_decode($json, true);
        $rows = is_array($data) ? ($data['cases'] ?? null) : null;

        if (! is_array($rows) || $rows === []) {
            throw new InvalidArgumentException('File phải là JSON dạng {"cases": [ ... ]} và có ít nhất một câu hỏi.');
        }

        $cases = [];
        foreach (array_values($rows) as $i => $row) {
            $n = $i + 1;
            $question = is_array($row) ? ($row['question'] ?? null) : null;
            if (! is_string($question) || trim($question) === '') {
                throw new InvalidArgumentException("Câu #$n: thiếu 'question'.");
            }

            if (! array_key_exists('expect', $row)) {
                throw new InvalidArgumentException("Câu #$n: thiếu 'expect' (dùng [] nếu đây là câu ngoài phạm vi).");
            }
            $expect = $row['expect'];
            if (! is_array($expect) || ! array_is_list($expect)) {
                throw new InvalidArgumentException("Câu #$n: 'expect' phải là danh sách.");
            }
            foreach ($expect as $matcher) {
                if (! is_array($matcher) || $matcher === [] || array_is_list($matcher)
                    || array_filter($matcher, fn ($v) => ! is_string($v) && ! is_int($v) && ! is_float($v)) !== []) {
                    throw new InvalidArgumentException("Câu #$n: mỗi phần tử 'expect' phải là object khác rỗng, giá trị là chuỗi hoặc số.");
                }
            }

            $label = $row['label'] ?? null;
            if ($label !== null && ! is_string($label)) {
                throw new InvalidArgumentException("Câu #$n: 'label' phải là chuỗi.");
            }

            $cases[] = new EvalCase($question, $expect, $label !== null && trim($label) !== '' ? $label : null);
        }

        return $cases;
    }
}
