<?php

namespace App\Jobs\Ai;

use App\Services\Ai\Indexer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** Đồng bộ chỉ mục AI cho một bản ghi sau khi dữ liệu nguồn đổi. */
class SyncKnowledgeSource implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** Giãn thời gian thử lại để qua được sự cố ngắn của dịch vụ embedding. */
    public array $backoff = [30, 120];

    public function __construct(public string $collection, public string $sourceId)
    {
        $this->afterCommit();
    }

    public function handle(Indexer $indexer): void
    {
        $indexer->indexSource($this->collection, $this->sourceId);
    }
}
