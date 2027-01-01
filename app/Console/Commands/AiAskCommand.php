<?php

namespace App\Console\Commands;

use App\Services\Ai\Exceptions\AiException;
use App\Services\Ai\KnowledgeRegistry;
use App\Services\Ai\RagAnswerer;
use App\Services\Ai\Retriever;
use Illuminate\Console\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;

class AiAskCommand extends Command
{
    protected $signature = 'ai:ask {collection} {question} {--no-llm : Chỉ tìm tài liệu, không gọi LLM}';

    protected $description = 'Thử hỏi đáp RAG từ dòng lệnh và xem nguồn được dùng (để khám phá và gỡ lỗi)';

    public function handle(Retriever $retriever, RagAnswerer $rag): int
    {
        $collection = $this->argument('collection');
        $question = $this->argument('question');

        if (! in_array($collection, app(KnowledgeRegistry::class)->collections(), true)) {
            $this->error("Không có collection '$collection'. Hiện có: ".implode(', ', app(KnowledgeRegistry::class)->collections()));

            return self::FAILURE;
        }

        try {
            if ($this->option('no-llm')) {
                $hits = $retriever->retrieve($collection, $question);
                $answer = null;
            } else {
                $answer = $rag->answer($collection, $question, ['internal' => true]);
                $hits = $answer->sources;
                $this->line(OutputFormatter::escape($answer->text));
                $this->newLine();
            }
        } catch (AiException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->comment($hits === [] ? 'Không có tài liệu liên quan.' : 'Nguồn:');
        foreach ($hits as $hit) {
            $this->line(sprintf('  [%.3f] #%s %s', $hit->score, $hit->sourceId, $hit->metadata['title'] ?? mb_substr($hit->content, 0, 60)));
        }

        return self::SUCCESS;
    }
}
