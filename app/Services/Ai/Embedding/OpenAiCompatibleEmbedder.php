<?php

namespace App\Services\Ai\Embedding;

use App\Contracts\Ai\Embedder;
use App\Services\Ai\Exceptions\AiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/** Dùng được với OpenAI và mọi dịch vụ có endpoint POST /embeddings cùng định dạng. */
class OpenAiCompatibleEmbedder implements Embedder
{
    /** @param array{base_url:string,api_key:?string,model:string,dimensions:int} $config */
    public function __construct(private array $config, private int $timeout, private int $batchSize) {}

    public function model(): string
    {
        return $this->config['model'];
    }

    public function embed(array $texts): array
    {
        if (blank($this->config['api_key'])) {
            throw new AiException('Thiếu AI_EMBEDDING_API_KEY.');
        }

        $vectors = [];
        foreach (array_chunk(array_values($texts), max(1, $this->batchSize)) as $batch) {
            try {
                $response = Http::timeout($this->timeout)
                    ->withToken($this->config['api_key'])
                    ->acceptJson()
                    ->post(rtrim($this->config['base_url'], '/').'/embeddings', [
                        'model' => $this->config['model'],
                        'input' => $batch,
                    ]);
            } catch (ConnectionException $e) {
                throw new AiException('Không kết nối được dịch vụ embedding.', 0, $e);
            }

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
}
