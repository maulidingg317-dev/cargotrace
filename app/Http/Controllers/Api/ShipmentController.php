<?php

namespace App\Http\Controllers\Api;

use App\Enums\ShipmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StatusTransitionRequest;
use App\Http\Requests\StoreExceptionRequest;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\StoreTrackingEventRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Http\Resources\ExceptionResource;
use App\Http\Resources\ShipmentResource;
use App\Http\Resources\TrackingEventResource;
use App\Models\Shipment;
use App\Services\ExceptionService;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ShipmentController extends Controller
{
    public function __construct(private readonly ShipmentService $shipmentService)
    {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->only([
            'q', 'status', 'carrier_id', 'origin_location_id',
            'destination_location_id', 'date_from', 'date_to', 'delayed',
        ]);

        $perPage = max(1, min((int) $request->integer('per_page', 15), 100));

        $shipments = $this->shipmentService->listFor(
            $request->user(),
            $filters,
            $request->string('sort', 'created_at')->toString(),
            $request->string('direction', 'desc')->toString(),
            $perPage
        );

        return ShipmentResource::collection($shipments);
    }

    public function store(StoreShipmentRequest $request): JsonResponse
    {
        $shipment = $this->shipmentService->create($request->validated(), $request->user());
        $shipment->load(['customer', 'carrier', 'originLocation', 'destinationLocation', 'items']);

        return (new ShipmentResource($shipment))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Request $request, Shipment $shipment): ShipmentResource
    {
        $this->authorize('view', $shipment);

        $shipment->load([
            'customer', 'carrier', 'originLocation', 'destinationLocation', 'items',
            'trackingEvents.location', 'trackingEvents.createdBy', 'exceptions.createdBy', 'exceptions.resolvedBy',
        ]);

        return new ShipmentResource($shipment);
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment): ShipmentResource
    {
        $this->shipmentService->update($shipment, $request->validated(), $request->user());

        $shipment->load(['customer', 'carrier', 'originLocation', 'destinationLocation', 'items']);

        return new ShipmentResource($shipment);
    }

    public function destroy(Request $request, Shipment $shipment): Response
    {
        $this->authorize('delete', $shipment);

        $this->shipmentService->delete($shipment, $request->user());

        return response()->noContent();
    }

    public function tracking(Request $request, Shipment $shipment): AnonymousResourceCollection
    {
        $this->authorize('view', $shipment);

        return TrackingEventResource::collection(
            $shipment->trackingEvents()->with(['location', 'createdBy'])->get()
        );
    }

    public function storeTracking(
        StoreTrackingEventRequest $request,
        Shipment $shipment,
        TrackingService $trackingService
    ): JsonResponse {
        $event = $trackingService->addEvent($shipment, $request->validated(), $request->user());
        $event->load(['location', 'createdBy']);

        return (new TrackingEventResource($event))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function exceptions(Request $request, Shipment $shipment): AnonymousResourceCollection
    {
        $this->authorize('view', $shipment);

        return ExceptionResource::collection(
            $shipment->exceptions()->with(['createdBy', 'resolvedBy'])->get()
        );
    }

    public function storeException(
        StoreExceptionRequest $request,
        Shipment $shipment,
        ExceptionService $exceptionService
    ): JsonResponse {
        $exception = $exceptionService->open($shipment, $request->validated(), $request->user());
        $exception->load(['createdBy', 'resolvedBy']);

        return (new ExceptionResource($exception))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function transition(StatusTransitionRequest $request, Shipment $shipment): ShipmentResource
    {
        $validated = $request->validated();

        $this->shipmentService->transition(
            $shipment,
            ShipmentStatus::from($validated['status']),
            $validated,
            $request->user()
        );

        $shipment->load(['customer', 'carrier', 'originLocation', 'destinationLocation']);

        return new ShipmentResource($shipment);
    }
}