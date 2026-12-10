<?php

namespace App\Services\Ai\Vector;

use App\Contracts\Ai\VectorStore;
use App\Models\AiDocument;
use App\Services\Ai\Data\Document;
use App\Services\Ai\Data\SearchHit;

/**
 * Kho vector bằng chính database của app (bảng ai_documents). Tính cosine bằng PHP,
 * phù hợp vài nghìn tài liệu. Vượt mức đó thì thay bằng driver Qdrant/Meilisearch
 * mà không phải sửa tính năng nào (chỉ implement VectorStore).
 */
class DatabaseVectorStore implements VectorStore
{
    public function upsert(Document $document, array $vector, string $hash, string $model): void
    {
        AiDocument::updateOrCreate(
            ['collection' => $document->collection, 'source_id' => $document->sourceId, 'chunk' => $document->chunk],
            [
                'content' => $document->content,
                'metadata' => $document->metadata,
                'embedding' => json_encode($vector),
                'embedding_model' => $model,
                'content_hash' => $hash,
            ],
        );
    }

    public function hashes(string $collection, ?string $sourceId = null): array
    {
        return AiDocument::where('collection', $collection)
            ->when($sourceId !== null, fn ($q) => $q->where('source_id', $sourceId))
            ->get(['source_id', 'chunk', 'content_hash'])
            ->mapWithKeys(fn ($r) => [$r->source_id.'#'.$r->chunk => $r->content_hash])
            ->all();
    }

    public function prune(string $collection, string $sourceId, array $keepChunks): void
    {
        AiDocument::where('collection', $collection)
            ->where('source_id', $sourceId)
            ->whereNotIn('chunk', $keepChunks)
            ->delete();
    }

    public function delete(string $collection, ?string $sourceId = null): void
    {
        AiDocument::where('collection', $collection)
            ->when($sourceId !== null, fn ($q) => $q->where('source_id', $sourceId))
            ->delete();
    }

    public function search(string $collection, array $vector, int $limit, float $minScore = 0.0, array $filter = []): array
    {
        $hits = [];

        foreach (AiDocument::where('collection', $collection)->cursor() as $row) {
            $metadata = $row->metadata ?? [];
            foreach ($filter as $key => $value) {
                if (($metadata[$key] ?? null) != $value) {
                    continue 2;
                }
            }

            $stored = json_decode($row->embedding, true) ?: [];
            if (count($stored) !== count($vector)) {
                continue; // vector của mô hình khác (đang đổi mô hình, chưa lập lại chỉ mục): bỏ, không cho điểm 0
            }

            $score = $this->cosine($vector, $stored);
            if ($score >= $minScore) {
                $hits[] = new SearchHit($row->source_id, (int) $row->chunk, $row->content, $metadata, $score);
            }
        }

        usort($hits, fn (SearchHit $a, SearchHit $b) => $b->score <=> $a->score);

        return array_slice($hits, 0, max(0, $limit));
    }

    /** @param list<float> $a @param list<float> $b */
    private function cosine(array $a, array $b): float
    {
        if (count($a) !== count($b) || $a === []) {
            return 0.0; // khác số chiều (đổi mô hình mà chưa lập chỉ mục lại): coi như không liên quan
        }

        $dot = $na = $nb = 0.0;
        foreach ($a as $i => $x) {
            $y = $b[$i];
            $dot += $x * $y;
            $na += $x * $x;
            $nb += $y * $y;
        }

        return ($na > 0 && $nb > 0) ? $dot / (sqrt($na) * sqrt($nb)) : 0.0;
    }
}
