<?php

namespace App\Services\Ai\Embedding;

use App\Contracts\Ai\Embedder;

/**
 * Embedding giả nhưng có nghĩa: băm từng từ vào một vector cố định rồi chuẩn hóa,
 * nên hai văn bản dùng chung từ sẽ gần nhau. Đủ để test và chạy thử không cần API.
 */
class FakeEmbedder implements Embedder
{
    public int $calls = 0;

    public function __construct(private int $dimensions = 64) {}

    public function model(): string
    {
        return 'fake-'.$this->dimensions;
    }

    public function embed(array $texts): array
    {
        $this->calls++;

        return array_map(fn (string $t) => $this->vectorize($t), array_values($texts));
    }

    /** @return list<float> */
    private function vectorize(string $text): array
    {
        $vector = array_fill(0, $this->dimensions, 0.0);
        preg_match_all('/[\p{L}\p{N}]+/u', mb_strtolower($text), $m);

        foreach ($m[0] as $word) {
            $vector[crc32($word) % $this->dimensions] += 1.0;
        }

        $norm = sqrt(array_sum(array_map(fn ($x) => $x * $x, $vector)));

        return $norm > 0 ? array_map(fn ($x) => $x / $norm, $vector) : $vector;
    }
}
