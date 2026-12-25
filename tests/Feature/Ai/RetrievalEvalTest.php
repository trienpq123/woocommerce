<?php

namespace Tests\Feature\Ai;

use App\Models\Product;
use App\Services\Ai\Data\SearchHit;
use App\Services\Ai\Eval\EvalCase;
use App\Services\Ai\Eval\EvalSet;
use App\Services\Ai\Eval\RetrievalEvaluator;
use App\Services\Ai\Indexer;
use InvalidArgumentException;

class RetrievalEvalTest extends AiTestCase
{
    private Product $camera;

    private Product $battery;

    protected function setUp(): void
    {
        parent::setUp();

        $this->camera = Product::factory()->create(['title' => 'Alpha Camera', 'slug' => 'alpha-camera', 'description' => 'chụp đêm ảnh đẹp zoom', 'status' => 'published', 'price' => 1000000]);
        $this->battery = Product::factory()->create(['title' => 'Beta Battery', 'slug' => 'beta-battery', 'description' => 'pin trâu sạc nhanh', 'status' => 'published', 'price' => 1000000]);
        config(['ai.rag.min_score' => 0.3]);
        app(Indexer::class)->indexCollection('products');
    }

    private function hit(string $id, array $meta = []): SearchHit
    {
        return new SearchHit($id, 0, 'x', $meta, 0.9);
    }

    public function test_case_matches_by_source_id_or_metadata_with_and_or_semantics(): void
    {
        $case = new EvalCase('q', [['slug' => 'a', 'category_id' => 3], ['sourceId' => '9']]);

        $this->assertTrue($case->matches($this->hit('1', ['slug' => 'a', 'category_id' => 3])), 'đủ mọi khóa trong một bộ');
        $this->assertFalse($case->matches($this->hit('1', ['slug' => 'a', 'category_id' => 4])), 'thiếu một khóa thì không khớp');
        $this->assertTrue($case->matches($this->hit('9')), 'khớp một trong các bộ là đủ');
        $this->assertFalse($case->matches($this->hit('1', ['slug' => 'b'])));
        $this->assertFalse((new EvalCase('q', [['missing' => 'x']]))->matches($this->hit('1')), 'khóa không có trong metadata không được coi là khớp');
        $this->assertFalse((new EvalCase('q', [['missing' => '']]))->matches($this->hit('1')), 'thiếu khóa không khớp với chuỗi rỗng');
    }

    public function test_eval_set_rejects_malformed_input_with_case_number(): void
    {
        foreach ([
            'not json' => 'phải là JSON',
            '{"cases": []}' => 'ít nhất một câu',
            '{"cases": [{"question": "ok", "expect": []}, {"expect": []}]}' => 'Câu #2',
            '{"cases": [{"question": "ok", "expect": "x"}]}' => 'Câu #1',
            '{"cases": [{"question": "ok", "expect": [{}]}]}' => 'khác rỗng',
            '{"cases": [{"question": "ok", "expect": [{"a": [1]}]}]}' => 'chuỗi hoặc số',
            '{"cases": [{"question": "ok"}]}' => "thiếu 'expect'",
            '{"cases": [{"question": "ok", "expect": [["a"]]}]}' => 'khác rỗng',
            '{"cases": [{"question": "ok", "expect": [{"a": true}]}]}' => 'chuỗi hoặc số',
            '{"cases": [{"question": "ok", "expect": [], "label": {"x": 1}}]}' => "'label'",
        ] as $json => $message) {
            try {
                EvalSet::fromJson($json);
                $this->fail("Phải từ chối: $json");
            } catch (InvalidArgumentException $e) {
                $this->assertStringContainsString($message, $e->getMessage());
            }
        }
    }

    public function test_report_computes_hit_rate_mrr_and_handles_out_of_scope_cases(): void
    {
        $report = app(RetrievalEvaluator::class)->run('products', [
            new EvalCase('chụp đêm ảnh zoom', [['slug' => 'alpha-camera']]),
            new EvalCase('pin trâu sạc nhanh', [['sourceId' => (string) $this->battery->id]]),
            new EvalCase('chụp đêm ảnh zoom', [['slug' => 'khong-ton-tai']]),   // sai đáp án: phải bị tính trượt
            new EvalCase('zzz qqq xxx', []),                                       // ngoài phạm vi, đúng vì không có kết quả
            new EvalCase('chụp đêm ảnh zoom', []),                                 // ngoài phạm vi nhưng lại có kết quả: trượt
        ], 5);

        $this->assertSame(5, $report->total());
        $this->assertSame(3, $report->passed());
        $this->assertEqualsWithDelta(0.6, $report->hitRate(), 0.0001);
        $this->assertEqualsWithDelta(2 / 3, $report->mrr(), 0.0001, 'chỉ tính câu thường: 1 + 1 + 0 chia 3');
        $this->assertCount(2, $report->failures());
    }

    public function test_rank_reflects_position_and_k_limits_the_window(): void
    {
        $case = new EvalCase('chụp đêm ảnh zoom pin', [['slug' => 'beta-battery']]);

        $wide = app(RetrievalEvaluator::class)->run('products', [$case], 5, 0.0);
        $this->assertSame(2, $wide->results[0]['rank'], 'camera khớp nhiều từ hơn nên đứng đầu, pin đứng thứ hai');

        $cut = app(RetrievalEvaluator::class)->run('products', [$case], 1, 0.0);
        $this->assertFalse($cut->results[0]['passed'], 'k=1 thì đáp án hạng 2 không được tính');

        $narrow = app(RetrievalEvaluator::class)->run('products', [new EvalCase('chụp đêm ảnh zoom', [['slug' => 'beta-battery']])], 1);
        $this->assertFalse($narrow->results[0]['passed'], 'đáp án ngoài top-1 thì trượt');
    }

    public function test_command_passes_and_fails_by_threshold(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'eval');
        file_put_contents($file, json_encode(['cases' => [
            ['question' => 'chụp đêm ảnh zoom', 'expect' => [['slug' => 'alpha-camera']]],
            ['question' => 'chụp đêm ảnh zoom', 'expect' => [['slug' => 'khong-ton-tai']]],
        ]]));

        try {
            $this->artisan('ai:eval', ['collection' => 'products', '--file' => $file, '--min-hit-rate' => 0.5])
                ->expectsOutputToContain('1/2')->expectsOutputToContain('ĐẠT')->assertExitCode(0);

            $this->artisan('ai:eval', ['collection' => 'products', '--file' => $file, '--min-hit-rate' => 0.9])
                ->expectsOutputToContain('KHÔNG ĐẠT')->assertExitCode(1);
        } finally {
            unlink($file);
        }
    }

    public function test_command_reports_bad_input_and_respects_kill_switch(): void
    {
        $this->artisan('ai:eval', ['collection' => 'nope'])->assertExitCode(1);
        $this->artisan('ai:eval', ['collection' => 'products', '--file' => '/khong/co/file.json'])->assertExitCode(1);
        $this->artisan('ai:eval', ['collection' => 'products', '--min-hit-rate' => 2])->assertExitCode(1);
        $this->artisan('ai:eval', ['collection' => 'products', '--min-hit-rate' => 'oops'])->assertExitCode(1);
        $this->artisan('ai:eval', ['collection' => 'products', '--k' => 'abc'])->assertExitCode(1);
        $this->artisan('ai:eval', ['collection' => 'products', '--min-score' => 'x'])->assertExitCode(1);

        $file = tempnam(sys_get_temp_dir(), 'eval');
        file_put_contents($file, json_encode(['cases' => [['question' => 'chụp đêm', 'expect' => []]]]));
        config(['ai.enabled' => false]);

        try {
            $this->artisan('ai:eval', ['collection' => 'products', '--file' => $file])->assertExitCode(1);
        } finally {
            unlink($file);
        }
    }
}
