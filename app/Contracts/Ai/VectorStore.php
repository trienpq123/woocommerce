<?php

namespace App\Contracts\Ai;

use App\Services\Ai\Data\Document;
use App\Services\Ai\Data\SearchHit;

interface VectorStore
{
    /** @param list<float> $vector */
    public function upsert(Document $document, array $vector, string $hash, string $model): void;

    /** @return array<string,string> khóa "sourceId#chunk" => hash hiện có, để so sánh khi lập chỉ mục */
    public function hashes(string $collection, ?string $sourceId = null): array;

    /** Xóa các chunk của một nguồn không còn nằm trong danh sách giữ lại (khi bản ghi ngắn đi). */
    public function prune(string $collection, string $sourceId, array $keepChunks): void;

    /** Xóa cả collection, hoặc chỉ một nguồn (mọi chunk của nó). */
    public function delete(string $collection, ?string $sourceId = null): void;

    /**
     * @param  list<float>  $vector
     * @param  array<string,scalar>  $filter  lọc bằng với metadata, vd. ['status' => 'published']
     * @return list<SearchHit> điểm giảm dần
     */
    public function search(string $collection, array $vector, int $limit, float $minScore = 0.0, array $filter = []): array;
}
