<?php

use App\Models\ClassifyJob;
use App\Models\Example;
use App\Services\FewShotClassifier;
use App\Services\Llm\FakeLlmClient;
use App\Services\Llm\LlmClient;
use Database\Seeders\ExampleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(ExampleSeeder::class);
});

it('renders the seeded examples for a guest', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->has('examples', 9)
            ->where('examples.0.label', 'billing'));
});

it('binds the offline fake when no Gemini key is configured', function () {
    config(['services.gemini.key' => null]);

    expect(app(LlmClient::class))->toBeInstanceOf(FakeLlmClient::class);
});

it('predicts shipping for a shipping-like ticket using TF-IDF', function () {
    $result = app(FewShotClassifier::class)->classify('My parcel is still in transit and has not been delivered.');

    expect($result['predicted'])->toBe('shipping')
        ->and($result['method'])->toBe('tfidf')
        ->and($result['nearest_example']->label)->toBe('shipping')
        ->and($result['score'])->toBeGreaterThan(FewShotClassifier::LLM_THRESHOLD)
        ->and($result['llm_attempted'])->toBeFalse();
});

it('uses the fake LLM only when similarity is below the threshold', function () {
    $fake = new FakeLlmClient('product');
    $this->app->instance(LlmClient::class, $fake);

    $result = app(FewShotClassifier::class)->classify('I need help changing a preference in my account profile.');

    expect($result['score'])->toBeLessThan(FewShotClassifier::LLM_THRESHOLD)
        ->and($result['llm_attempted'])->toBeTrue()
        ->and($result['predicted'])->toBe('product')
        ->and($result['method'])->toBe('llm')
        ->and($fake->requestCount())->toBe(1);
});

it('falls back to the nearest example when the LLM fails', function () {
    $client = Mockery::mock(LlmClient::class);
    $client->shouldReceive('classify')->once()->andThrow(new RuntimeException('Provider timeout'));
    $this->app->instance(LlmClient::class, $client);

    $result = app(FewShotClassifier::class)->classify('I need help changing a preference in my account profile.');

    expect($result['method'])->toBe('tfidf')
        ->and($result['predicted'])->toBe($result['nearest_example']->label)
        ->and($result['fallback_reason'])->not->toBeNull();
});

it('lets a guest classify a ticket and stores the result', function () {
    $this->postJson(route('classify'), [
        'text' => 'My order is late and the tracking page has not updated.',
    ])
        ->assertOk()
        ->assertJsonPath('predicted', 'shipping')
        ->assertJsonPath('method', 'tfidf')
        ->assertJsonPath('nearest_example.label', 'shipping');

    expect(ClassifyJob::query()->count())->toBe(1)
        ->and(ClassifyJob::query()->firstOrFail()->nearestExample)->toBeInstanceOf(Example::class);
});

it('validates ticket length for guests', function () {
    $this->postJson(route('classify'), ['text' => 'short'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('text');
});
