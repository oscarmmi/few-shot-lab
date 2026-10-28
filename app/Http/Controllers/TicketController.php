<?php

namespace App\Http\Controllers;

use App\Models\ClassifyJob;
use App\Models\Example;
use App\Services\FewShotClassifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class TicketController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Welcome', [
            'examples' => Example::query()->orderBy('id')->get(['id', 'label', 'text']),
        ]);
    }

    public function classify(Request $request, FewShotClassifier $classifier): JsonResponse
    {
        $validated = $request->validate([
            'text' => ['required', 'string', 'min:8', 'max:2000'],
        ]);

        if (Example::query()->doesntExist()) {
            return response()->json([
                'message' => 'The example set is empty. Run php artisan db:seed to load the demo examples.',
            ], 422);
        }

        try {
            $result = $classifier->classify($validated['text']);
            $nearestExample = $result['nearest_example'];
            $job = ClassifyJob::query()->create([
                'text' => $validated['text'],
                'predicted' => $result['predicted'],
                'method' => $result['method'],
                'score' => $result['score'],
                'nearest_example_id' => $nearestExample->id,
            ]);

            return response()->json([
                'id' => $job->id,
                'predicted' => $result['predicted'],
                'method' => $result['method'],
                'score' => $result['score'],
                'threshold' => FewShotClassifier::LLM_THRESHOLD,
                'llm_attempted' => $result['llm_attempted'],
                'fallback_reason' => $result['fallback_reason'],
                'nearest_example' => [
                    'label' => $nearestExample->label,
                    'text' => $nearestExample->text,
                ],
            ]);
        } catch (Throwable $exception) {
            Log::error('Ticket classification failed.', ['exception' => $exception::class]);

            return response()->json([
                'message' => 'Classification is temporarily unavailable. Please try again.',
            ], 503);
        }
    }
}
