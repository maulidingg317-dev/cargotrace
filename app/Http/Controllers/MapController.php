<?php

namespace App\Http\Controllers;

use App\Services\ShipmentMapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MapController extends Controller
{
    public function __construct(private readonly ShipmentMapService $mapService)
    {
    }

    public function index(Request $request): View
    {
        return view('map.index', [
            'snapshot' => $this->mapService->snapshot($request->user()),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        return response()->json($this->mapService->snapshot($request->user()));
    }
}
