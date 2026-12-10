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

    public function __construct(private string $reply = '[fake] ') {}

    public function driver(): string
    {
        return 'fake';
    }

    public function complete(LlmRequest $request): LlmResponse
    {
        $this->requests[] = $request;
        $last = $request->messages[array_key_last($request->messages)]['content'] ?? '';

        return new LlmResponse($this->reply.mb_substr($last, 0, 200), 'fake', 10, 5);
    }
}
