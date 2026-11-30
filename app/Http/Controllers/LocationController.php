<?php

namespace App\Http\Controllers;

use App\Http\Requests\LocationRequest;
use App\Models\Location;
use App\Services\AuditService;
use App\Services\GeocodingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Location::class);

        $locations = Location::query()
            ->search($request->input('q'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('locations.index', ['locations' => $locations, 'filters' => $request->only('q')]);
    }

    public function store(LocationRequest $request): RedirectResponse
    {
        $location = Location::create($request->validated());
        $this->auditService->log($request->user(), 'location.created', $location, null, ['code' => $location->code]);

        return redirect()->route('locations.index')->with('success', "Location {$location->name} created.");
    }

    public function edit(Location $location): View
    {
        $this->authorize('update', $location);

        return view('locations.edit', ['location' => $location]);
    }

    public function update(LocationRequest $request, Location $location): RedirectResponse
    {
        $location->update($request->validated());
        $this->auditService->log($request->user(), 'location.updated', $location, null, ['code' => $location->code]);

        return redirect()->route('locations.index')->with('success', "Location {$location->name} updated.");
    }

    public function destroy(Location $location): RedirectResponse
    {
        $this->authorize('delete', $location);

        if ($location->originShipments()->exists() || $location->destinationShipments()->exists()) {
            return redirect()->route('locations.index')
                ->with('error', 'This location is referenced by shipments and cannot be deleted.');
        }

        $location->delete();
        $this->auditService->log(request()->user(), 'location.deleted', $location, null, ['code' => $location->code]);

        return redirect()->route('locations.index')->with('success', 'Location deleted.');
    }

    public function geocode(Request $request, GeocodingService $geocodingService): JsonResponse
    {
        $this->authorize('create', Location::class);

        $data = $request->validate(['q' => ['required', 'string', 'max:200']]);

        return response()->json($geocodingService->search($data['q']));
    }
}