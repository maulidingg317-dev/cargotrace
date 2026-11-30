<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboardService)
    {
    }

    public function summary(Request $request): JsonResponse
    {
        $summary = $this->dashboardService->summary($request->user());

        return response()->json([
            'group' => config('cargotrace.group'),
            'route' => config('cargotrace.route_label'),
            'kpi' => $summary['kpi'],
            'totals' => $summary['totals'],
            'by_status' => $summary['by_status'],
            'by_carrier' => $summary['by_carrier'],
            'by_severity' => $summary['by_severity'],
            'by_exception_type' => $summary['by_exception_type'],
        ]);
    }
}