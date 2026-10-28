<?php

namespace App\Services\Llm;

use Illuminate\Support\Facades\Http;

class GeminiLlmClient implements LlmClient
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $model,
    ) {}

    public function classify(string $ticket): ?string
    {
        $response = Http::acceptJson()
            ->timeout(12)
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$this->model}:generateContent?key={$this->apiKey}", [
                'contents' => [[
                    'parts' => [[
                        'text' => "Classify this fictional customer support ticket as exactly one label: billing, shipping, or product. Reply with only the label.\n\nTicket: {$ticket}",
                    ]],
                ]],
                'generationConfig' => [
                    'temperature' => 0,
                    'maxOutputTokens' => 12,
                ],
            ]);

        if (! $response->successful()) {
            return null;
        }

        $label = strtolower(trim((string) $response->json('candidates.0.content.parts.0.text')));

        return in_array($label, ['billing', 'shipping', 'product'], true) ? $label : null;
    }
}
