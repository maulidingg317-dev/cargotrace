<?php

namespace App\Http\Controllers;

use App\Http\Requests\CarrierRequest;
use App\Models\Carrier;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CarrierController extends Controller
{
    public function __construct(private readonly AuditService $auditService)
    {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Carrier::class);

        $carriers = Carrier::query()
            ->when($request->input('q'), fn ($q, $term) => $q->where(function ($inner) use ($term) {
                $inner->where('name', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%");
            }))
            ->withCount('shipments')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('carriers.index', ['carriers' => $carriers, 'filters' => $request->only('q')]);
    }

    public function store(CarrierRequest $request): RedirectResponse
    {
        $carrier = Carrier::create($request->validated());
        $this->auditService->log($request->user(), 'carrier.created', $carrier, null, ['name' => $carrier->name]);

        return redirect()->route('carriers.index')->with('success', "Carrier {$carrier->name} created.");
    }

    public function edit(Carrier $carrier): View
    {
        $this->authorize('update', $carrier);

        return view('carriers.edit', ['carrier' => $carrier]);
    }

    public function update(CarrierRequest $request, Carrier $carrier): RedirectResponse
    {
        $carrier->update($request->validated());
        $this->auditService->log($request->user(), 'carrier.updated', $carrier, null, ['name' => $carrier->name]);

        return redirect()->route('carriers.index')->with('success', "Carrier {$carrier->name} updated.");
    }

    public function destroy(Carrier $carrier): RedirectResponse
    {
        $this->authorize('delete', $carrier);

        if ($carrier->shipments()->exists()) {
            return redirect()->route('carriers.index')
                ->with('error', 'This carrier is referenced by shipments and cannot be deleted.');
        }

        $carrier->delete();
        $this->auditService->log(request()->user(), 'carrier.deleted', $carrier, null, ['name' => $carrier->name]);

        return redirect()->route('carriers.index')->with('success', 'Carrier deleted.');
    }
}