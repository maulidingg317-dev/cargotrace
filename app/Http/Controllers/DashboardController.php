<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboardService)
    {
    }

    public function index(Request $request): View
    {
        $summary = $this->dashboardService->summary($request->user());

        return view('dashboard', [
            'summary' => $summary,
            'group' => config('cargotrace.group'),
            'routeLabel' => config('cargotrace.route_label'),
        ]);
    }
}