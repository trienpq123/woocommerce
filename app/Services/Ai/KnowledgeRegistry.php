<?php

namespace App\Services\Ai;

use App\Contracts\Ai\KnowledgeSource;
use App\Services\Ai\Exceptions\AiException;

class KnowledgeRegistry
{
    /** @return list<string> */
    public function collections(): array
    {
        return array_keys(config('ai.knowledge', []));
    }

    public function get(string $collection): KnowledgeSource
    {
        $class = config("ai.knowledge.$collection")
            ?? throw new AiException("Chưa khai báo nguồn tri thức '$collection' trong config/ai.php.");

        return app($class);
    }
}
