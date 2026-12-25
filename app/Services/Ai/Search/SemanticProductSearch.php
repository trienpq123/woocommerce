<?php

namespace App\Services\Ai\Search;

use App\Services\Ai\Exceptions\AiRateLimitedException;
use App\Services\Ai\Guard\AskLimiter;
use App\Services\Ai\Retriever;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Tìm sản phẩm theo ý nghĩa câu hỏi (không cần trùng từ khóa). Không gọi LLM, chỉ gọi embedding.
 *
 * Quy ước quan trọng: tìm kiếm là chức năng cốt lõi của cửa hàng, nên AI lỗi/tắt/hết lượt
 * KHÔNG bao giờ được làm hỏng trang. Mọi tình huống đó trả `null` để caller quay về tìm kiếm thường.
 */
class SemanticProductSearch
{
    public const COLLECTION = 'products';

    public function __construct(private Retriever $retriever, private AskLimiter $limiter) {}

    public function enabled(): bool
    {
        return (bool) config('ai.enabled') && (bool) config('ai.search.enabled');
    }

    /**
     * @return list<int>|null id sản phẩm theo thứ tự liên quan giảm dần; [] nếu không có gì liên quan;
     *                        null nếu không dùng được AI (caller phải quay về tìm kiếm thường)
     */
    public function rankedIds(string $query, string $actor): ?array
    {
        $query = mb_substr(trim($query), 0, (int) config('ai.limits.max_question_chars')); // chặn câu tìm quá dài tốn embedding
        if (! $this->enabled() || $query === '') {
            return null;
        }

        try {
            $this->limiter->hit(
                $actor,
                'search.products',
                (int) config('ai.search.per_minute'),
                (int) config('ai.search.per_day'),
            );

            $hits = $this->retriever->retrieve(self::COLLECTION, $query, (int) config('ai.search.limit'));
        } catch (AiRateLimitedException) {
            return null; // người này tìm quá nhiều: vẫn cho tìm thường, chỉ không dùng AI
        } catch (Throwable $e) {
            Log::warning('Semantic search unavailable, falling back to keyword search.', ['error' => class_basename($e)]);

            return null;
        }

        $ids = [];
        foreach ($hits as $hit) {           // các chunk của cùng một sản phẩm gộp thành một, giữ thứ tự điểm cao nhất
            $id = (int) $hit->sourceId;
            if ($id > 0 && ! in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }

        return $ids;
    }
}
