<?php

namespace App\Console\Commands;

use App\Services\Ai\Eval\EvalSet;
use App\Services\Ai\Eval\RetrievalEvaluator;
use App\Services\Ai\Exceptions\AiException;
use App\Services\Ai\KnowledgeRegistry;
use Illuminate\Console\Command;
use InvalidArgumentException;
use Symfony\Component\Console\Formatter\OutputFormatter;

class AiEvalCommand extends Command
{
    protected $signature = 'ai:eval {collection}
        {--file= : File JSON bộ câu hỏi (mặc định resources/ai/eval/<collection>.json)}
        {--k= : Số kết quả đầu được xét (mặc định ai.rag.top_k)}
        {--min-score= : Ngưỡng điểm tối thiểu (mặc định ai.rag.min_score)}
        {--min-hit-rate=0.8 : Dưới tỉ lệ này lệnh trả mã lỗi, dùng làm cổng chặn trước khi bật tính năng}
        {--json : In kết quả dạng JSON}';

    protected $description = 'Chấm chất lượng tìm kiếm: câu hỏi mẫu có ra đúng đáp án trong top-k không';

    public function handle(RetrievalEvaluator $evaluator, KnowledgeRegistry $registry): int
    {
        $collection = $this->argument('collection');
        if (! in_array($collection, $registry->collections(), true)) {
            $this->error("Không có collection '$collection'. Hiện có: ".implode(', ', $registry->collections()));

            return self::FAILURE;
        }

        $threshold = $this->option('min-hit-rate');
        if (! is_numeric($threshold) || $threshold < 0 || $threshold > 1) {
            $this->error('--min-hit-rate phải là số từ 0 đến 1.');

            return self::FAILURE;
        }
        $threshold = (float) $threshold;

        foreach (['k' => 1, 'min-score' => null] as $name => $min) {
            $v = $this->option($name);
            if ($v !== null && (! is_numeric($v) || ($min !== null && $v < $min))) {
                $this->error("--$name phải là số".($min !== null ? ' nguyên dương' : '').'.');

                return self::FAILURE;
            }
        }

        $path = $this->option('file') ?: resource_path("ai/eval/$collection.json");

        try {
            $cases = EvalSet::fromFile($path);
            $report = $evaluator->run(
                $collection,
                $cases,
                $this->option('k') !== null ? max(1, (int) $this->option('k')) : null,
                $this->option('min-score') !== null ? (float) $this->option('min-score') : null,
            );
        } catch (InvalidArgumentException|AiException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $ok = $report->hitRate() >= $threshold;

        if ($this->option('json')) {
            $this->line(json_encode([
                'collection' => $collection, 'k' => $report->k, 'total' => $report->total(), 'passed' => $report->passed(),
                'hit_rate' => round($report->hitRate(), 4), 'mrr' => round($report->mrr(), 4), 'ok' => $ok,
                'failures' => array_map(fn ($r) => ['question' => $r['case']->question, 'hits' => $r['hits']], $report->failures()),
            ], JSON_UNESCAPED_UNICODE));

            return $ok ? self::SUCCESS : self::FAILURE;
        }

        foreach ($report->results as $r) {
            $this->line(sprintf(
                '  %s %s %s',
                $r['passed'] ? '<info>OK  </info>' : '<error>FAIL</error>',
                $r['rank'] ? "(hạng {$r['rank']})" : ($r['case']->isNegative() ? '(ngoài phạm vi)' : '(không thấy)'),
                OutputFormatter::escape($r['case']->label ?: $r['case']->question),
            ));
            if (! $r['passed']) {
                $this->line('       trả về: '.($r['hits'] === [] ? '(không có kết quả vượt ngưỡng)' : '#'.implode(', #', $r['hits'])));
            }
        }

        $this->newLine();
        $this->line(sprintf('Đạt %d/%d (%.0f%%) · MRR %.2f · top-%d · ngưỡng đạt %.0f%%', $report->passed(), $report->total(), $report->hitRate() * 100, $report->mrr(), $report->k, $threshold * 100));
        $ok ? $this->info('ĐẠT') : $this->error('KHÔNG ĐẠT: chưa nên bật tính năng này cho khách.');

        return $ok ? self::SUCCESS : self::FAILURE;
    }
}
