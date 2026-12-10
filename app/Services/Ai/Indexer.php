<?php

namespace App\Services\Ai;

use App\Contracts\Ai\Embedder;
use App\Contracts\Ai\VectorStore;
use App\Services\Ai\Data\Document;
use App\Services\Ai\Exceptions\AiException;

/**
 * Đưa tài liệu từ KnowledgeSource vào kho vector. Idempotent: chạy lại chỉ nhúng
 * (embed) những tài liệu thay đổi, nên chạy thường xuyên cũng không tốn thêm tiền.
 */
class Indexer
{
    public function __construct(
        private KnowledgeRegistry $registry,
        private Embedder $embedder,
        private VectorStore $store,
        private PiiRedactor $redactor,
    ) {}

    /**
     * Lập chỉ mục cả collection. Nguồn phải trả các chunk của cùng một bản ghi liền nhau.
     *
     * @return array{indexed:int,skipped:int,deleted:int}
     */
    public function indexCollection(string $collection, bool $fresh = false): array
    {
        $source = $this->registry->get($collection);
        $existing = $this->store->hashes($collection);
        // fresh = nhúng lại tất cả nhưng KHÔNG xóa trước, nên tìm kiếm không bao giờ bị trống giữa chừng.
        $known = $fresh ? [] : $existing;
        $stats = ['indexed' => 0, 'skipped' => 0, 'deleted' => 0];
        $seen = [];
        $pending = [];
        $batchSize = max(1, (int) config('ai.embeddings.batch_size'));

        foreach ($this->groupBySource($source->documents()) as $sourceId => $docs) {
            $seen[$sourceId] = true;
            $hashes = array_map(fn (Document $d) => [$d, $this->hash($d)], $docs);

            if ($this->unchanged($sourceId, $hashes, $known)) {
                $stats['skipped'] += count($docs);

                continue;
            }

            $pending[$sourceId] = $hashes;
            if (array_sum(array_map('count', $pending)) >= $batchSize) {
                $stats['indexed'] += $this->flush($collection, $pending);
                $pending = [];
            }
        }
        $stats['indexed'] += $this->flush($collection, $pending);

        foreach (array_unique(array_map(fn ($k) => strstr($k, '#', true), array_keys($existing))) as $sid) {
            if (! isset($seen[$sid])) {
                $this->store->delete($collection, (string) $sid);
                $stats['deleted']++;
            }
        }

        return $stats;
    }

    /** Đồng bộ một bản ghi (gọi từ job khi dữ liệu nguồn đổi). Rỗng thì xóa khỏi chỉ mục. */
    public function indexSource(string $collection, string $sourceId): void
    {
        $docs = [...$this->registry->get($collection)->documentsFor($sourceId)];

        if ($docs === []) {
            $this->store->delete($collection, $sourceId);

            return;
        }

        $hashes = array_map(fn (Document $d) => [$d, $this->hash($d)], $docs);

        // Lưu sản phẩm mà nội dung không đổi thì không được tốn tiền nhúng lại.
        if ($this->unchanged($sourceId, $hashes, $this->store->hashes($collection, $sourceId))) {
            return;
        }

        $this->flush($collection, [$sourceId => $hashes]);
    }

    /** @param array<string,list<array{0:Document,1:string}>> $pending */
    private function flush(string $collection, array $pending): int
    {
        if ($pending === []) {
            return 0;
        }

        AiGateway::assertEnabled(); // nhúng cũng là gửi dữ liệu ra ngoài

        $items = array_merge(...array_values($pending));
        // Che PII trước khi gửi tới dịch vụ embedding (mô tả do admin nhập có thể chứa SĐT, email).
        $vectors = $this->embedder->embed(array_map(fn ($i) => $this->safeText($i[0]->content), $items));

        // Ghi đè từng chunk rồi mới xóa chunk thừa: không có thời điểm nào tài liệu biến mất khỏi tìm kiếm,
        // và nếu nhúng lỗi giữa chừng thì dữ liệu cũ còn nguyên.
        foreach ($items as $i => [$doc, $hash]) {
            $this->store->upsert($doc, $vectors[$i], $hash, $this->embedder->model());
        }
        foreach ($pending as $sourceId => $docs) {
            $this->store->prune($collection, (string) $sourceId, array_map(fn ($d) => $d[0]->chunk, $docs));
        }

        return count($items);
    }

    /** @param list<array{0:Document,1:string}> $hashes @param array<string,string> $existing */
    private function unchanged(string $sourceId, array $hashes, array $existing): bool
    {
        $current = [];
        foreach ($existing as $key => $hash) {
            if (str_starts_with($key, $sourceId.'#')) {
                $current[$key] = $hash;
            }
        }
        if (count($current) !== count($hashes)) {
            return false;
        }
        foreach ($hashes as [$doc, $hash]) {
            if (($current[$doc->key()] ?? null) !== $hash) {
                return false;
            }
        }

        return true;
    }

    /** Hash tính trên nội dung đã che PII (đúng thứ được nhúng) và gồm cả tên mô hình embedding. */
    private function hash(Document $doc): string
    {
        return sha1($this->embedder->model()."\n".$this->safeText($doc->content)."\n".json_encode($doc->metadata));
    }

    /** Che PII; nếu che thất bại (kết quả rỗng) thì dừng, không nhúng chuỗi rỗng rồi coi như đã xong. */
    private function safeText(string $content): string
    {
        $text = $this->redactor->redact($content);
        if ($text === '' && trim($content) !== '') {
            throw new AiException('Không che được PII cho một tài liệu; bỏ qua lập chỉ mục để tránh gửi dữ liệu chưa che.');
        }

        return $text;
    }

    /** @param iterable<Document> $documents @return \Generator<string,list<Document>> */
    private function groupBySource(iterable $documents): \Generator
    {
        $current = null;
        $buffer = [];

        foreach ($documents as $doc) {
            if ($current !== null && $doc->sourceId !== $current) {
                yield $current => $buffer;
                $buffer = [];
            }
            $current = $doc->sourceId;
            $buffer[] = $doc;
        }

        if ($buffer !== []) {
            yield $current => $buffer;
        }
    }
}
