<?php

namespace App\Http\Controllers;

use App\Services\GeocodingService;
use App\Services\WeatherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IntegrationController extends Controller
{
    public function weather(Request $request, WeatherService $weatherService): JsonResponse
    {
        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        return response()->json(
            $weatherService->current((float) $data['latitude'], (float) $data['longitude'])
        );
    }

    public function geocode(Request $request, GeocodingService $geocodingService): JsonResponse
    {
        $data = $request->validate([
            'q' => ['required', 'string', 'max:200'],
        ]);

        return response()->json($geocodingService->search($data['q']));
    }
}