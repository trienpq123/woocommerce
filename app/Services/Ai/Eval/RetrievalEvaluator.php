<?php

namespace App\Services\Ai\Eval;

use App\Services\Ai\Retriever;

/** Chấm chất lượng tìm kiếm bằng đúng `Retriever` mà tính năng thật sẽ dùng (không có đường tắt riêng). */
class RetrievalEvaluator
{
    public function __construct(private Retriever $retriever) {}

    /** @param list<EvalCase> $cases */
    public function run(string $collection, array $cases, ?int $k = null, ?float $minScore = null): EvalReport
    {
        $k ??= (int) config('ai.rag.top_k');
        $results = [];

        foreach ($cases as $case) {
            $hits = $this->retriever->retrieve($collection, $case->question, $k, $minScore);

            $rank = null;
            foreach ($hits as $i => $hit) {
                if ($case->matches($hit)) {
                    $rank = $i + 1;
                    break;
                }
            }

            $results[] = [
                'case' => $case,
                'rank' => $rank,
                'passed' => $case->isNegative() ? $hits === [] : $rank !== null,
                'hits' => array_map(fn ($h) => $h->sourceId, $hits),
            ];
        }

        return new EvalReport($results, $k);
    }
}
