<?php

namespace App\Services\Ai\Embedding;

use App\Contracts\Ai\Embedder;
use App\Services\Ai\Exceptions\AiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

/** Dùng được với OpenAI và mọi dịch vụ có endpoint POST /embeddings cùng định dạng. */
class OpenAiCompatibleEmbedder implements Embedder
{
    /** @param array{base_url:string,api_key:?string,model:string,dimensions:int,send_dimensions?:bool,retry_delays?:list<int>} $config */
    public function __construct(private array $config, private int $timeout, private int $batchSize) {}

    /**
     * Tên định danh của chỉ mục. Khi số chiều do mình chọn (send_dimensions) thì nó thuộc về định danh:
     * đổi số chiều làm vector cũ vô dụng, nên Indexer phải thấy "đổi mô hình" và nhúng lại toàn bộ.
     */
    public function model(): string
    {
        return ! empty($this->config['send_dimensions']) ? $this->config['model'].'@'.(int) $this->config['dimensions'] : $this->config['model'];
    }

    public function embed(array $texts): array
    {
        if (blank($this->config['api_key'])) {
            throw new AiException('Thiếu khóa API cho dịch vụ embedding.');
        }

        $vectors = [];
        foreach (array_chunk(array_values($texts), max(1, $this->batchSize)) as $batch) {
            $response = $this->post($batch);

            if ($response->failed()) {
                throw new AiException('Dịch vụ embedding trả lỗi HTTP '.$response->status().'.');
            }

            $data = collect($response->json('data', []))->sortBy('index')->values();
            if ($data->count() !== count($batch)) {
                throw new AiException('Dịch vụ embedding trả về số vector không khớp.');
            }

            foreach ($data as $row) {
                $vector = array_map('floatval', $row['embedding']);
                $expected = (int) ($this->config['dimensions'] ?? 0);
                if ($expected > 0 && count($vector) !== $expected) {
                    throw new AiException('Vector có '.count($vector)." chiều, cấu hình AI_EMBEDDING_DIMENSIONS là $expected.");
                }
                $vectors[] = $vector;
            }
        }

        return $vectors;
    }

    /**
     * Gọi API; nếu bị giới hạn tốc độ (429) hoặc quá tải (503) thì chờ rồi thử lại theo `retry_delays` (giây).
     * Chỉ thử lại với lô nhiều văn bản (lập chỉ mục chạy nền). Một câu hỏi của khách (1 văn bản) KHÔNG chờ:
     * lỗi ngay để trang tìm kiếm/chatbot quay về chế độ không AI thay vì treo request.
     *
     * @param  list<string>  $batch
     */
    private function post(array $batch): Response
    {
        $delays = count($batch) > 1 ? array_values($this->config['retry_delays'] ?? []) : [];

        for ($attempt = 0; ; $attempt++) {
            try {
                $response = Http::timeout($this->timeout)
                    ->withToken($this->config['api_key'])
                    ->acceptJson()
                    ->post(rtrim($this->config['base_url'], '/').'/embeddings', array_filter([
                        'model' => $this->config['model'],
                        'input' => $batch,
                        // Chỉ gửi khi cấu hình bật: không phải dịch vụ tương thích nào cũng hiểu tham số này (Gemini thì có).
                        'dimensions' => ! empty($this->config['send_dimensions']) ? (int) $this->config['dimensions'] : null,
                    ], fn ($v) => $v !== null));
            } catch (ConnectionException $e) {
                throw new AiException('Không kết nối được dịch vụ embedding.', 0, $e);
            }

            if (! in_array($response->status(), [429, 503], true) || ! isset($delays[$attempt])) {
                return $response;
            }

            Sleep::for($delays[$attempt])->seconds();
        }
    }
}
