<?php

namespace App\Services\Ai\Data;

final readonly class RagAnswer
{
    /** @param list<SearchHit> $sources */
    public function __construct(
        public string $text,
        public array $sources,
        public bool $answered, // false = LLM không được gọi hoặc câu trả lời bị loại
        public ?string $reason = null, // no_context | out_of_scope | filtered (khi answered=false)
    ) {}
}
