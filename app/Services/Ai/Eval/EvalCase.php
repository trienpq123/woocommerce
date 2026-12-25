<?php

namespace App\Services\Ai\Eval;

use App\Services\Ai\Data\SearchHit;

/**
 * Một câu hỏi mẫu kèm đáp án mong đợi.
 *
 * `expect` là danh sách "bộ khớp"; kết quả tìm kiếm đúng nếu khớp BẤT KỲ bộ nào.
 * Trong một bộ, mọi khóa phải khớp (AND). Khóa `sourceId` so với id nguồn, các khóa khác so với metadata
 * (vd. {"slug": "iphone-15-pro"}). `expect` rỗng = câu hỏi ngoài phạm vi: đúng khi KHÔNG có kết quả nào vượt ngưỡng.
 */
final readonly class EvalCase
{
    /** @param list<array<string,scalar>> $expect */
    public function __construct(
        public string $question,
        public array $expect,
        public ?string $label = null,
    ) {}

    public function isNegative(): bool
    {
        return $this->expect === [];
    }

    public function matches(SearchHit $hit): bool
    {
        foreach ($this->expect as $matcher) {
            foreach ($matcher as $key => $value) {
                if ($key !== 'sourceId' && ! array_key_exists($key, $hit->metadata)) {
                    continue 2; // thiếu khóa thì không bao giờ khớp, kể cả khi đáp án mong đợi là chuỗi rỗng
                }
                $actual = $key === 'sourceId' ? $hit->sourceId : $hit->metadata[$key];
                if ((string) $actual !== (string) $value) {
                    continue 2;
                }
            }

            return true;
        }

        return false;
    }
}
