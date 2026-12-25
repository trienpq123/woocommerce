<?php

namespace Tests\Feature\Ai;

use App\Contracts\Ai\KnowledgeSource;
use App\Contracts\Ai\VectorStore;
use App\Models\AiDocument;
use App\Services\Ai\Data\Document;
use App\Services\Ai\Indexer;
use App\Services\Ai\Retriever;

class VectorStoreAndIndexerTest extends AiTestCase
{
    /** @var array<string,string> */
    public array $items = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->items = [
            '1' => 'iPhone 15 Pro camera chụp đêm đẹp pin tốt',
            '2' => 'Samsung Galaxy A15 giá rẻ pin trâu màn hình lớn',
            '3' => 'Ốp lưng silicon chống sốc',
        ];

        $test = $this;
        config(['ai.knowledge.test' => FakeSource::class]);
        FakeSource::$items = &$test->items;
    }

    public function test_search_ranks_relevant_document_first_and_respects_filter(): void
    {
        app(Indexer::class)->indexCollection('test');

        $hits = app(Retriever::class)->retrieve('test', 'camera chụp đêm', 3, 0.0);
        $this->assertSame('1', $hits[0]->sourceId);
        $this->assertGreaterThan($hits[1]->score, $hits[0]->score);

        $this->assertSame([], app(Retriever::class)->retrieve('test', 'camera chụp đêm', 3, 0.0, ['kind' => 'khong-co']));
        $this->assertNotEmpty(app(Retriever::class)->retrieve('test', 'camera chụp đêm', 3, 0.0, ['kind' => 'x']));
    }

    public function test_second_run_does_not_embed_again_and_changes_are_picked_up(): void
    {
        $indexer = app(Indexer::class);

        $this->assertSame(['indexed' => 3, 'skipped' => 0, 'deleted' => 0], $indexer->indexCollection('test'));
        $calls = $this->embedder->calls;

        $this->assertSame(['indexed' => 0, 'skipped' => 3, 'deleted' => 0], $indexer->indexCollection('test'));
        $this->assertSame($calls, $this->embedder->calls, 'Không đổi gì thì không được gọi embedding.');

        $this->items['2'] = 'Samsung Galaxy A15 bản mới sạc nhanh';
        unset($this->items['3']);

        $this->assertSame(['indexed' => 1, 'skipped' => 1, 'deleted' => 1], $indexer->indexCollection('test'));
        $this->assertSame(2, AiDocument::where('collection', 'test')->count());
        $this->assertStringContainsString('sạc nhanh', AiDocument::where('source_id', '2')->value('content'));
    }

    public function test_changing_embedding_model_reindexes_everything(): void
    {
        app(Indexer::class)->indexCollection('test');

        $other = new \App\Services\Ai\Embedding\FakeEmbedder(32);
        $this->app->instance(\App\Contracts\Ai\Embedder::class, $other);

        $result = $this->app->make(Indexer::class)->indexCollection('test');

        $this->assertSame(3, $result['indexed']);
        $this->assertSame('fake-32', AiDocument::first()->embedding_model);
    }

    public function test_index_source_syncs_and_removes_single_record(): void
    {
        $indexer = app(Indexer::class);
        $indexer->indexCollection('test');

        unset($this->items['1']);
        $indexer->indexSource('test', '1');
        $this->assertSame(0, AiDocument::where('source_id', '1')->count());

        $this->items['4'] = 'Tai nghe bluetooth chống ồn';
        $indexer->indexSource('test', '4');
        $this->assertSame(1, AiDocument::where('source_id', '4')->count());
    }

    public function test_saving_unchanged_record_does_not_embed_again(): void
    {
        $indexer = app(Indexer::class);
        $indexer->indexCollection('test');
        $calls = $this->embedder->calls;

        $indexer->indexSource('test', '1');
        $this->assertSame($calls, $this->embedder->calls);

        $this->items['1'] = 'iPhone 15 Pro nội dung mới';
        $indexer->indexSource('test', '1');
        $this->assertSame($calls + 1, $this->embedder->calls);
    }

    public function test_prune_removes_only_stale_chunks(): void
    {
        $store = app(VectorStore::class);
        foreach ([0, 1, 2] as $chunk) {
            $store->upsert(new Document('test', '9', "chunk $chunk", [], $chunk), [1.0, 0.0], 'h', 'm');
        }

        $store->prune('test', '9', [0]);

        $this->assertSame(['9#0' => 'h'], $store->hashes('test', '9'));
    }

    public function test_content_sent_to_embedding_service_is_redacted(): void
    {
        $this->items = ['1' => 'Liên hệ 0912345678 hoặc ban@shop.vn để đặt hàng'];
        $captured = [];
        $this->app->instance(\App\Contracts\Ai\Embedder::class, new class($captured) extends \App\Services\Ai\Embedding\FakeEmbedder
        {
            public function __construct(public array &$seen)
            {
                parent::__construct(64);
            }

            public function embed(array $texts): array
            {
                array_push($this->seen, ...$texts);

                return parent::embed($texts);
            }
        });

        $this->app->make(Indexer::class)->indexCollection('test');

        $this->assertSame(['Liên hệ [phone] hoặc [email] để đặt hàng'], $captured);
    }

    public function test_fresh_reindex_never_leaves_the_collection_empty(): void
    {
        app(Indexer::class)->indexCollection('test');

        $failing = new class extends \App\Services\Ai\Embedding\FakeEmbedder
        {
            public function embed(array $texts): array
            {
                throw new \App\Services\Ai\Exceptions\AiException('API down');
            }
        };
        $this->app->instance(\App\Contracts\Ai\Embedder::class, $failing);

        try {
            $this->app->make(Indexer::class)->indexCollection('test', fresh: true);
            $this->fail('Phải ném AiException.');
        } catch (\App\Services\Ai\Exceptions\AiException) {
        }

        $this->assertSame(3, AiDocument::where('collection', 'test')->count(), 'Dữ liệu cũ phải còn nguyên khi nhúng lỗi.');
    }

    public function test_vectors_of_another_dimension_are_never_returned(): void
    {
        app(Indexer::class)->indexCollection('test');
        $store = app(VectorStore::class);

        $this->assertSame([], $store->search('test', [1.0, 0.0], 5, 0.0), 'Khác số chiều thì bỏ, không cho điểm 0.');
    }

    public function test_changing_only_pii_does_not_trigger_paid_embedding(): void
    {
        $this->items = ['1' => 'Liên hệ 0912345678 mua hàng'];
        $indexer = app(Indexer::class);
        $indexer->indexCollection('test');
        $calls = $this->embedder->calls;

        $this->items = ['1' => 'Liên hệ 0987654321 mua hàng'];

        $this->assertSame(1, $indexer->indexCollection('test')['skipped']);
        $this->assertSame($calls, $this->embedder->calls);
    }

    public function test_fresh_rebuilds_and_store_delete_by_source(): void
    {
        $indexer = app(Indexer::class);
        $indexer->indexCollection('test');

        $this->assertSame(3, $indexer->indexCollection('test', fresh: true)['indexed']);

        app(VectorStore::class)->delete('test', '1');
        $this->assertSame(2, AiDocument::count());
    }
}

class FakeSource implements KnowledgeSource
{
    /** @var array<string,string> */
    public static array $items = [];

    public function collection(): string
    {
        return 'test';
    }

    public function documents(): iterable
    {
        foreach (self::$items as $id => $text) {
            yield new Document('test', (string) $id, $text, ['kind' => 'x']);
        }
    }

    public function documentsFor(string $sourceId): iterable
    {
        if (isset(self::$items[$sourceId])) {
            yield new Document('test', $sourceId, self::$items[$sourceId], ['kind' => 'x']);
        }
    }
}
