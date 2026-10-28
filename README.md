# Few Shot Lab

Few Shot Lab is a small, interactive Harbor Desk support-ticket classifier. It demonstrates how a tiny labeled example set can route tickets with deterministic TF-IDF retrieval first, then optionally ask Gemini for a second opinion when the nearest-example similarity is low.

The demo uses nine fictional support messages across `billing`, `shipping`, and `product`. Paste a fictional ticket into the UI to see the predicted label, cosine similarity, and the closest labeled example that informed the decision.

## Architecture

```mermaid
flowchart LR
    Ticket[Support ticket] --> Vectorize[Tokenize and build TF-IDF vector]
    Examples[(9 labeled examples)] --> Vectorize
    Vectorize --> Nearest[Nearest example by cosine similarity]
    Nearest --> Threshold{Similarity below 0.24?}
    Threshold -- No --> TFIDF[Return nearest example label]
    Threshold -- Yes --> LLM{LLM client}
    LLM --> Gemini[Gemini · optional, 12s timeout]
    LLM --> Fake[Fake client · no API key]
    Gemini --> Valid{Valid label?}
    Fake --> Valid
    Valid -- Yes --> Prediction[Return LLM label]
    Valid -- No / error --> TFIDF
    TFIDF --> Save[(ClassifyJob)]
    Prediction --> Save
    Save --> UI[Vue result · label, score, nearest example]
```

### Classification design

`FewShotClassifier` tokenizes the ticket and each example, removes common stop words, applies log-scaled term frequency and smoothed inverse document frequency, then ranks examples by cosine similarity. The closest example's label is the deterministic baseline. The optional `LlmClient` is consulted only when similarity is below `0.24`; Gemini must return exactly one supported label. Invalid responses, timeouts, and provider errors fall back to the nearest example. The HTTP request timeout is 12 seconds.

`App\Services\Llm\LlmClient` keeps provider details behind an interface. `GeminiLlmClient` is selected only when `GEMINI_API_KEY` is configured. Otherwise `FakeLlmClient` is bound and returns no answer, so the offline demo uses the TF-IDF result without external requests.

## Run locally (no API key required)

Requirements: PHP 8.3+, Composer, Node.js 22+, and pnpm/npm.

```bash
composer setup
```

The setup command installs PHP and JavaScript dependencies, creates the local environment, runs migrations and seeds the nine fictional examples, and builds the Vue assets. Start the app and Vite watcher with:

```bash
composer dev
```

Open the Laravel URL shown in the terminal. No account or demo credentials are needed. To refresh the examples at any time:

```bash
php artisan db:seed
```

To enable Gemini, set `GEMINI_API_KEY` in `.env` and optionally choose a model with `GEMINI_MODEL` (defaults to `gemini-2.0-flash`). Without the key, the fake client keeps the app fully usable and classification remains retrieval-only.

## Tests

Run the complete check suite with:

```bash
composer ci:check
```

Feature tests verify that a shipping-like ticket is classified by TF-IDF, the fake LLM is called only below the documented threshold, a provider failure falls back to the nearest example, and a guest can submit a ticket successfully. The tests use the fictional seed set and do not make network calls.

## Data and privacy

Seed examples are invented for this demo. Submitted messages are stored in `classify_jobs` so the prediction and nearest-example association can be inspected locally. Do not submit real customer tickets or sensitive information.

## Stack

Laravel 13 · PHP 8.3 · Vue 3 · Inertia · Tailwind CSS · Pest · SQLite (default local database)
