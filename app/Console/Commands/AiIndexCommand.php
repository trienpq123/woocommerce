<?php

namespace App\Console\Commands;

use App\Services\Ai\Indexer;
use App\Services\Ai\KnowledgeRegistry;
use Illuminate\Console\Command;

class AiIndexCommand extends Command
{
    protected $signature = 'ai:index {collection? : Tên collection (mặc định: tất cả)} {--fresh : Xóa chỉ mục cũ rồi lập lại}';

    protected $description = 'Lập chỉ mục tri thức cho AI (chỉ nhúng lại phần đã thay đổi)';

    public function handle(Indexer $indexer, KnowledgeRegistry $registry): int
    {
        $collections = $this->argument('collection') ? [$this->argument('collection')] : $registry->collections();

        foreach ($collections as $collection) {
            $r = $indexer->indexCollection($collection, (bool) $this->option('fresh'));
            $this->info("$collection: nhúng {$r['indexed']}, bỏ qua {$r['skipped']}, xóa {$r['deleted']}");
        }

        return self::SUCCESS;
    }
}
