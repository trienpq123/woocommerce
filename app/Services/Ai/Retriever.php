<?php

namespace App\Services\Ai;

use App\Contracts\Ai\Embedder;
use App\Contracts\Ai\VectorStore;
use App\Services\Ai\Data\SearchHit;

/** Tìm kiếm ngữ nghĩa trong một collection. Dùng độc lập được (vd. ô tìm kiếm), không cần LLM. */
class Retriever
{
    public function __construct(
        private Embedder $embedder,
        private VectorStore $store,
        private PiiRedactor $redactor,
    ) {}

    /**
     * @param  array<string,scalar>  $filter
     * @return list<SearchHit>
     */
    public function retrieve(string $collection, string $query, ?int $limit = null, ?float $minScore = null, array $filter = []): array
    {
        $query = trim($this->redactor->redact($query));
        if ($query === '') {
            return [];
        }

        [$vector] = $this->embedder->embed([$query]);

        return $this->store->search(
            $collection,
            $vector,
            $limit ?? (int) config('ai.rag.top_k'),
            $minScore ?? (float) config('ai.rag.min_score'),
            $filter,
        );
    }
}
