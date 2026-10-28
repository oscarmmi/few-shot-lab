Build Few Shot Lab in THIS folder: C:\xampp\htdocs\few-shot-lab

A recruiter-ready demo that classifies a Harbor Desk ticket using a small labeled example set (few-shot) before an optional LLM call.

Laravel 13 + Vue 3 starter kit is already here if present. Reuse it. Do not create a second app inside NewPortfolio.

## Must satisfy

- Models: `Example` (label, text), `ClassifyJob` (text, predicted, method tfidf|llm).
- Deterministic TF-IDF nearest-example classifier first. Optional LLM only if the top score is below a documented threshold. Timeout 12s. Never 500.
- `App\Services\Llm\LlmClient` with `FakeLlmClient` in tests and when no `GEMINI_API_KEY`. Optional Gemini when key is set.
- Seed 9 examples (3 billing, 3 shipping, 3 product). UI: paste ticket, show predicted label + nearest example.
- Pest: a shipping-like ticket predicts shipping via TF-IDF; FakeLlm bound; guest POST 200.
- README mermaid: Ticket → nearest example → optional LLM if low score. How to run without API key.

## GitHub

- git config user.name "Oscar Munoz" / user.email "oscarxxi@gmail.com"
- Commit: feat: add few shot lab
- Public https://github.com/oscarmmi/few-shot-lab
- gh repo edit --description "Classify Harbor Desk tickets from a few labeled examples with TF-IDF and an optional LLM (Laravel + Vue)." --add-topic laravel --add-topic vue --add-topic ai --add-topic php --add-topic nlp
- Stop. Print the URL.

No Impeccable. No Redis. No real tickets.
