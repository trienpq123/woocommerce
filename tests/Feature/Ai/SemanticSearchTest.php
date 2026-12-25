<?php

namespace Tests\Feature\Ai;

use App\Contracts\Ai\Embedder;
use App\Enums\ProductStatus;
use App\Models\Product;
use App\Services\Ai\Indexer;
use Illuminate\Support\Facades\DB;

class SemanticSearchTest extends AiTestCase
{
    private Product $camera;

    private Product $battery;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ai.search.enabled' => true, 'ai.rag.min_score' => 0.05, 'ai.search.per_minute' => 100, 'ai.search.per_day' => 1000]);

        // Mô tả không chứa nguyên cụm "chụp đêm ảnh zoom", nên tìm từ khóa (LIKE) sẽ KHÔNG ra, chỉ tìm theo ý nghĩa mới ra.
        $this->camera = Product::factory()->create(['title' => 'Alpha Camera', 'description' => 'chụp đêm ảnh đẹp zoom xa', 'status' => 'published', 'price' => 9000000, 'sale_price' => 9000000]);
        $this->battery = Product::factory()->create(['title' => 'Beta Battery', 'description' => 'pin trâu sạc nhanh', 'status' => 'published', 'price' => 3000000, 'sale_price' => 3000000]);
        app(Indexer::class)->indexCollection('products');
    }

    private function search(string $query, array $params = [])
    {
        return $this->get('/search?'.http_build_query(['query' => $query] + $params));
    }

    private function ids($response): array
    {
        return collect($response->viewData('products')->items())->pluck('id')->all();
    }

    public function test_natural_language_query_finds_product_that_keyword_search_misses(): void
    {
        $ids = $this->ids($this->search('chụp đêm ảnh zoom')->assertOk());

        $this->assertSame($this->camera->id, $ids[0], 'sản phẩm liên quan nhất đứng đầu');
    }

    public function test_falls_back_to_keyword_search_when_feature_flag_is_off(): void
    {
        config(['ai.search.enabled' => false]);
        $embedCalls = $this->embedder->calls;

        $this->assertSame([], $this->ids($this->search('chụp đêm ảnh zoom')->assertOk()), 'tìm từ khóa không khớp cụm này');
        $this->assertSame([$this->camera->id], $this->ids($this->search('Alpha')->assertOk()), 'tìm từ khóa vẫn hoạt động như cũ');
        $this->assertSame($embedCalls, $this->embedder->calls, 'không tốn embedding khi tắt');
    }

    public function test_falls_back_when_master_kill_switch_is_off(): void
    {
        config(['ai.enabled' => false]);
        $embedCalls = $this->embedder->calls;

        $this->assertSame([$this->camera->id], $this->ids($this->search('Alpha')->assertOk()));
        $this->assertSame($embedCalls, $this->embedder->calls, 'công tắc tổng tắt thì không gửi gì cho embedding');
    }

    public function test_embedding_failure_never_breaks_the_search_page(): void
    {
        $this->app->instance(Embedder::class, new class implements Embedder
        {
            public function model(): string
            {
                return 'broken';
            }

            public function embed(array $texts): array
            {
                throw new \RuntimeException('provider down');
            }
        });

        $this->assertSame([$this->camera->id], $this->ids($this->search('Alpha')->assertOk()));
    }

    public function test_rate_limited_searcher_still_gets_keyword_results(): void
    {
        config(['ai.search.per_minute' => 1]);

        $this->search('chụp đêm ảnh zoom')->assertOk();
        $second = $this->search('Alpha')->assertOk();

        $this->assertSame([$this->camera->id], $this->ids($second), 'hết lượt AI thì tìm thường, không lỗi 429/500');
    }

    public function test_query_with_no_relevant_product_falls_back_instead_of_showing_junk(): void
    {
        config(['ai.rag.min_score' => 0.5]);

        // 'lpha' không khớp từ nào của embedding giả nhưng khớp tên bằng LIKE: có kết quả nghĩa là đã quay về tìm từ khóa.
        $this->assertSame([$this->camera->id], $this->ids($this->search('lpha')->assertOk()));
    }

    public function test_index_with_only_stale_ids_still_falls_back_to_keyword_search(): void
    {
        $stale = Product::factory()->create(['title' => 'Gamma Ghost', 'description' => 'xyzzy plugh', 'status' => 'published']);
        app(Indexer::class)->indexCollection('products');
        DB::table('products')->where('id', $stale->id)->update(['status' => ProductStatus::UNPUBLISHED->value]);
        Product::factory()->create(['title' => 'xyzzy plugh thing', 'description' => 'a', 'status' => 'published']); // chưa lập chỉ mục

        config(['ai.rag.min_score' => 0.5]);
        $titles = collect($this->search('xyzzy plugh')->assertOk()->viewData('products')->items())->pluck('title')->all();

        $this->assertSame(['xyzzy plugh thing'], $titles, 'id cũ bị loại hết thì dùng tìm từ khóa, không trả trang trống');
    }

    public function test_long_queries_are_capped_before_embedding(): void
    {
        config(['ai.limits.max_question_chars' => 20]);
        $before = $this->embedder->calls;

        $this->search(str_repeat('chụp ', 200))->assertOk();

        $this->assertSame($before + 1, $this->embedder->calls);
    }

    public function test_stale_index_cannot_expose_unpublished_products(): void
    {
        DB::table('products')->where('id', $this->camera->id)->update(['status' => ProductStatus::UNPUBLISHED->value]); // bỏ qua observer: chỉ mục còn sót

        $this->assertNotContains($this->camera->id, $this->ids($this->search('chụp đêm ảnh zoom')->assertOk()));
    }

    public function test_customer_sort_overrides_relevance_order(): void
    {
        config(['ai.rag.min_score' => 0.0]); // cả hai sản phẩm đều phải vào kết quả, không phụ thuộc điểm số ngẫu nhiên
        $ids = $this->ids($this->search('chụp đêm ảnh zoom pin', ['sort' => 'price_asc'])->assertOk());

        $this->assertSame([$this->battery->id, $this->camera->id], $ids, 'giá tăng dần: pin 3tr trước camera 9tr');
    }

    public function test_search_does_not_call_the_llm(): void
    {
        $this->search('chụp đêm ảnh zoom')->assertOk();

        $this->assertCount(0, $this->llm->requests);
    }
}
