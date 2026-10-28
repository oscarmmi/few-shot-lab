<?php

namespace App\Services;

use App\Models\Example;
use App\Services\Llm\LlmClient;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

class FewShotClassifier
{
    /** Below this cosine-similarity score, ask the optional LLM for a second opinion. */
    public const LLM_THRESHOLD = 0.24;

    /**
     * @return array{
     *     predicted: string,
     *     method: 'tfidf'|'llm',
     *     score: float,
     *     nearest_example: Example,
     *     llm_attempted: bool,
     *     fallback_reason: string|null
     * }
     */
    public function classify(string $ticket): array
    {
        /** @var Collection<int, Example> $examples */
        $examples = Example::query()->orderBy('id')->get();
        $nearest = $this->nearest($ticket, $examples);

        if ($nearest === null) {
            throw new \RuntimeException('No labeled examples are available. Seed the example set first.');
        }

        [$example, $score] = $nearest;
        $predicted = $example->label;
        $method = 'tfidf';
        $llmAttempted = $score < self::LLM_THRESHOLD;
        $fallbackReason = null;

        if ($llmAttempted) {
            try {
                $llmLabel = app(LlmClient::class)->classify($ticket);

                if (in_array($llmLabel, ['billing', 'shipping', 'product'], true)) {
                    $predicted = $llmLabel;
                    $method = 'llm';
                } else {
                    $fallbackReason = 'The LLM returned no usable label; the nearest example was used.';
                }
            } catch (Throwable $exception) {
                Log::warning('Optional ticket classification failed; using the nearest example.', [
                    'exception' => $exception::class,
                ]);
                $fallbackReason = 'The LLM was unavailable; the nearest example was used.';
            }
        }

        return [
            'predicted' => $predicted,
            'method' => $method,
            'score' => round($score, 4),
            'nearest_example' => $example,
            'llm_attempted' => $llmAttempted,
            'fallback_reason' => $fallbackReason,
        ];
    }

    /**
     * Score all labeled examples using cosine similarity over TF-IDF vectors.
     * IDF is computed from the example set and query/example term frequencies use log scaling.
     *
     * @param  Collection<int, Example>  $examples
     * @return array{Example, float}|null
     */
    private function nearest(string $ticket, Collection $examples): ?array
    {
        if ($examples->isEmpty()) {
            return null;
        }

        $documents = $examples->map(fn (Example $example): array => $this->termFrequencies($example->text));
        $documentFrequency = [];

        foreach ($documents as $terms) {
            foreach (array_keys($terms) as $term) {
                $documentFrequency[$term] = ($documentFrequency[$term] ?? 0) + 1;
            }
        }

        $queryTerms = $this->termFrequencies($ticket);
        $documentCount = $examples->count();
        $queryVector = $this->weightedVector($queryTerms, $documentFrequency, $documentCount);
        $queryNorm = $this->norm($queryVector);
        $bestExample = null;
        $bestScore = -1.0;

        foreach ($examples->values() as $index => $example) {
            $documentVector = $this->weightedVector($documents[$index], $documentFrequency, $documentCount);
            $documentNorm = $this->norm($documentVector);
            $dotProduct = 0.0;

            foreach ($queryVector as $term => $weight) {
                $dotProduct += $weight * ($documentVector[$term] ?? 0.0);
            }

            $score = $queryNorm > 0 && $documentNorm > 0
                ? $dotProduct / ($queryNorm * $documentNorm)
                : 0.0;

            if ($score > $bestScore) {
                $bestExample = $example;
                $bestScore = $score;
            }
        }

        return $bestExample instanceof Example ? [$bestExample, $bestScore] : null;
    }

    /** @return array<string, int> */
    private function termFrequencies(string $text): array
    {
        preg_match_all('/[\p{L}\p{N}]+/u', mb_strtolower($text), $matches);
        $stopWords = ['a', 'an', 'and', 'are', 'as', 'at', 'be', 'can', 'for', 'from', 'has', 'have', 'how', 'i', 'in', 'is', 'it', 'my', 'of', 'on', 'or', 'the', 'to', 'was', 'what', 'when', 'where', 'with', 'you'];
        $frequencies = [];

        foreach ($matches[0] as $term) {
            if (mb_strlen($term) < 2 || in_array($term, $stopWords, true)) {
                continue;
            }

            $frequencies[$term] = ($frequencies[$term] ?? 0) + 1;
        }

        return $frequencies;
    }

    /** @param array<string, int> $frequencies
     * @param  array<string, int>  $documentFrequency
     * @return array<string, float>
     */
    private function weightedVector(array $frequencies, array $documentFrequency, int $documentCount): array
    {
        $vector = [];

        foreach ($frequencies as $term => $frequency) {
            $inverseDocumentFrequency = log(($documentCount + 1) / (($documentFrequency[$term] ?? 0) + 1)) + 1;
            $vector[$term] = (1 + log($frequency)) * $inverseDocumentFrequency;
        }

        return $vector;
    }

    /** @param array<string, float> $vector */
    private function norm(array $vector): float
    {
        return sqrt(array_sum(array_map(fn (float $weight): float => $weight ** 2, $vector)));
    }
}
