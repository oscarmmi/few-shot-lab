<?php

namespace App\Services\Llm;

class FakeLlmClient implements LlmClient
{
    private int $requestCount = 0;

    public function __construct(private readonly ?string $response = null) {}

    public function classify(string $ticket): ?string
    {
        $this->requestCount++;

        return $this->response;
    }

    public function requestCount(): int
    {
        return $this->requestCount;
    }
}
