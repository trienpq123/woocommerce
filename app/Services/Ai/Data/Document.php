<?php

namespace App\Services\Ai\Data;

final readonly class Document
{
    /** @param array<string,scalar|null> $metadata */
    public function __construct(
        public string $collection,
        public string $sourceId,
        public string $content,
        public array $metadata = [],
        public int $chunk = 0,
    ) {}

    public function key(): string
    {
        return $this->sourceId.'#'.$this->chunk;
    }
}
