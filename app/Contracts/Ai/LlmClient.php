<?php

namespace App\Contracts\Ai;

use App\Services\Ai\Data\LlmRequest;
use App\Services\Ai\Data\LlmResponse;

/** Một nhà cung cấp mô hình ngôn ngữ. Tính năng không gọi trực tiếp: đi qua AiGateway. */
interface LlmClient
{
    public function driver(): string;

    public function complete(LlmRequest $request): LlmResponse;
}
