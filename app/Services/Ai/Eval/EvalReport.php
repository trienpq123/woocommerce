<?php

namespace App\Services\Ai\Eval;

/**
 * Kết quả chấm. `results[i]` gồm: case, rank (vị trí đáp án đúng đầu tiên, 1-based; null nếu không thấy),
 * passed, hits (id nguồn trả về, theo thứ tự).
 */
final readonly class EvalReport
{
    /** @param list<array{case:EvalCase,rank:?int,passed:bool,hits:list<string>}> $results */
    public function __construct(public array $results, public int $k) {}

    public function total(): int
    {
        return count($this->results);
    }

    public function passed(): int
    {
        return count(array_filter($this->results, fn ($r) => $r['passed']));
    }

    /** Tỉ lệ câu đạt (với câu thường: đáp án nằm trong top-k; với câu ngoài phạm vi: không có kết quả). */
    public function hitRate(): float
    {
        return $this->total() > 0 ? $this->passed() / $this->total() : 0.0;
    }

    /** Mean Reciprocal Rank, chỉ tính câu thường: đáp án càng đứng đầu càng cao (1, 1/2, 1/3...). */
    public function mrr(): float
    {
        $positive = array_filter($this->results, fn ($r) => ! $r['case']->isNegative());
        if ($positive === []) {
            return 0.0;
        }

        return array_sum(array_map(fn ($r) => $r['rank'] ? 1 / $r['rank'] : 0.0, $positive)) / count($positive);
    }

    /** @return list<array{case:EvalCase,rank:?int,passed:bool,hits:list<string>}> */
    public function failures(): array
    {
        return array_values(array_filter($this->results, fn ($r) => ! $r['passed']));
    }
}
