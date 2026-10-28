<?php

namespace App\Services\Llm;

interface LlmClient
{
    /** Return one of the supported labels, or null when no reliable answer is available. */
    public function classify(string $ticket): ?string;
}
