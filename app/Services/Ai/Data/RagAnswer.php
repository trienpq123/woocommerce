<?php

namespace App\Services\Ai\Data;

final readonly class RagAnswer
{
    /** @param list<SearchHit> $sources */
    public function __construct(
        public string $text,
        public array $sources,
        public bool $answered, // false = không có tài liệu liên quan, LLM không được gọi
    ) {}
}
