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

            $expect = $row['expect'] ?? [];
            if (! is_array($expect)) {
                throw new InvalidArgumentException("Câu #$n: 'expect' phải là danh sách.");
            }
            foreach ($expect as $matcher) {
                if (! is_array($matcher) || $matcher === [] || array_filter($matcher, fn ($v) => ! is_scalar($v)) !== []) {
                    throw new InvalidArgumentException("Câu #$n: mỗi phần tử 'expect' phải là object khác rỗng, giá trị là chuỗi/số.");
                }
            }

            $cases[] = new EvalCase($question, array_values($expect), isset($row['label']) ? (string) $row['label'] : null);
        }

        return $cases;
    }
}
