<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EasterEgg;
use App\Services\EasterEggEvaluator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class EasterEggController extends Controller
{
    public function index(): JsonResponse
    {
        $eggs = Cache::rememberForever(
            EasterEgg::EGGS_CACHE_KEY,
            fn (): array => EasterEgg::query()
                ->where('active', true)
                ->orderBy('id')
                ->get(['name', 'reveal', 'teaser'])
                ->map(fn (EasterEgg $egg): array => [
                    'name' => $egg->name,
                    'reveal' => $egg->reveal,
                    'teaser' => $egg->teaser,
                ])
                ->all(),
        );

        return response()->json(['data' => $eggs]);
    }

    public function check(Request $request, EasterEggEvaluator $evaluator): JsonResponse
    {
        $validated = $request->validate([
            'visited' => ['required', 'array'],
            'visited.*' => ['string', 'max:100'],
        ]);

        $activeEggs = EasterEgg::query()->where('active', true)->get();
        $unlocked = $evaluator->unlockedNames($activeEggs, $validated['visited']);

        return response()->json(['unlocked' => $unlocked]);
    }
}
