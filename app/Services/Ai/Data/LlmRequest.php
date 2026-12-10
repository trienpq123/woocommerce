<?php

namespace App\Services\Ai\Data;

final readonly class LlmRequest
{
    /**
     * @param  string  $feature  tên tính năng, dùng cho nhật ký chi phí (vd. "rag.products")
     * @param  list<array{role:string,content:string}>  $messages
     */
    public function __construct(
        public string $feature,
        public array $messages,
        public ?string $system = null,
        public ?int $maxTokens = null,
        public float $temperature = 0.2,
        public ?string $model = null,
    ) {}

    public function withMessages(array $messages): self
    {
        return new self($this->feature, $messages, $this->system, $this->maxTokens, $this->temperature, $this->model);
    }

    public function withSystem(?string $system): self
    {
        return new self($this->feature, $this->messages, $system, $this->maxTokens, $this->temperature, $this->model);
    }
}
