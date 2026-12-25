<?php

namespace App\Services\Ai\Data;

final readonly class SearchHit
{
    /** @param array<string,scalar|null> $metadata */
    public function __construct(
        public string $sourceId,
        public int $chunk,
        public string $content,
        public array $metadata,
        public float $score,
    ) {}
}
