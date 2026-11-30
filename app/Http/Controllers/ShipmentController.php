<?php

namespace App\Http\Controllers;

use App\Enums\ShipmentStatus;
use App\Http\Requests\StatusTransitionRequest;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\StoreTrackingEventRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShipmentController extends Controller
{
    public function __construct(private readonly ShipmentService $shipmentService)
    {
    }

    public function index(Request $request): View
    {
        $filters = $request->only([
            'q', 'status', 'carrier_id', 'origin_location_id',
            'destination_location_id', 'date_from', 'date_to', 'delayed',
        ]);

        $shipments = $this->shipmentService->listFor(
            $request->user(),
            $filters,
            $request->string('sort', 'created_at')->toString(),
            $request->string('direction', 'desc')->toString(),
            12
        );

        return view('shipments.index', [
            'shipments' => $shipments,
            'filters' => $filters,
            'statuses' => ShipmentStatus::cases(),
            'carriers' => Carrier::orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Shipment::class);

        return view('shipments.create', [
            'customers' => User::where('role', 'customer')->orderBy('name')->get(),
            'carriers' => Carrier::where('is_active', true)->orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
        ]);
    }

    public function store(StoreShipmentRequest $request): RedirectResponse
    {
        $shipment = $this->shipmentService->create($request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', "Shipment {$shipment->shipment_number} created.");
    }

    public function show(Shipment $shipment): View
    {
        $this->authorize('view', $shipment);

        $shipment->load([
            'customer',
            'carrier',
            'originLocation',
            'destinationLocation',
            'items',
            'trackingEvents.location',
            'trackingEvents.createdBy',
            'exceptions.createdBy',
            'exceptions.resolvedBy',
        ]);

        return view('shipments.show', [
            'shipment' => $shipment,
            'nextStatuses' => array_map(
                fn (string $status) => ShipmentStatus::from($status),
                $shipment->nextStatuses()
            ),
            'locations' => Location::orderBy('name')->get(),
        ]);
    }

    public function edit(Shipment $shipment): View
    {
        $this->authorize('update', $shipment);

        return view('shipments.edit', [
            'shipment' => $shipment->load('items'),
            'carriers' => Carrier::where('is_active', true)->orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
        ]);
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment): RedirectResponse
    {
        $this->shipmentService->update($shipment, $request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', 'Shipment updated.');
    }

    public function destroy(Shipment $shipment): RedirectResponse
    {
        $this->authorize('delete', $shipment);

        $this->shipmentService->delete($shipment, request()->user());

        return redirect()
            ->route('shipments.index')
            ->with('success', "Shipment {$shipment->shipment_number} deleted.");
    }

    public function transition(StatusTransitionRequest $request, Shipment $shipment): RedirectResponse
    {
        $validated = $request->validated();
        $target = ShipmentStatus::from($validated['status']);

        $this->shipmentService->transition($shipment, $target, $validated, $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', "Shipment status updated to {$target->label()}.");
    }

    public function addTracking(
        StoreTrackingEventRequest $request,
        Shipment $shipment,
        TrackingService $trackingService
    ): RedirectResponse {
        $trackingService->addEvent($shipment, $request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', 'Tracking event recorded.');
    }
}