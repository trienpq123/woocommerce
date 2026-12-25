<?php

namespace App\Services\Ai\Llm;

use App\Contracts\Ai\LlmClient;
use App\Services\Ai\Data\LlmRequest;
use App\Services\Ai\Data\LlmResponse;

/** Dùng cho dev và test: không gọi mạng, ghi lại mọi request để kiểm tra. */
class FakeLlmClient implements LlmClient
{
    /** @var list<LlmRequest> */
    public array $requests = [];

    private ?string $fixed = null;

    public function __construct(private string $reply = '[fake] ') {}

    /** Ép câu trả lời cố định (không kèm nội dung prompt), để test cách xử lý đầu ra của LLM. */
    public function respondWith(string $text): static
    {
        $this->fixed = $text;

        return $this;
    }

    public function driver(): string
    {
        return 'fake';
    }

    public function complete(LlmRequest $request): LlmResponse
    {
        $this->requests[] = $request;
        $last = $request->messages[array_key_last($request->messages)]['content'] ?? '';

        return new LlmResponse($this->fixed ?? $this->reply.mb_substr($last, 0, 200), 'fake', 10, 5);
    }
}
