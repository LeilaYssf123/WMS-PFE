<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AiForecast;
use App\Services\ForecastService;
use Illuminate\Http\JsonResponse;

class AiForecastController extends Controller
{
    public function generate(ForecastService $forecastService): JsonResponse
    {
        $forecastService->generateForecasts();

        return response()->json([
            'message' => 'AI forecasts generated successfully'
        ]);
    }

    public function index(): JsonResponse
    {
        return response()->json(
            AiForecast::with('article')->latest()->get()
        );
    }
}