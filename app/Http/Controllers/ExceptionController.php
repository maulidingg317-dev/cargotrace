<?php

namespace App\Http\Controllers;

use App\Enums\ExceptionSeverity;
use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Http\Requests\StoreExceptionRequest;
use App\Http\Requests\UpdateExceptionRequest;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExceptionController extends Controller
{
    public function __construct(private readonly ExceptionService $exceptionService)
    {
    }

    public function index(Request $request): View
    {
        $query = ShipmentException::query()
            ->with(['shipment.customer', 'shipment.carrier', 'shipment.originLocation', 'shipment.destinationLocation'])
            ->when($request->user()->isCustomer(), function ($q) use ($request) {
                $q->whereHas('shipment', fn ($s) => $s->where('customer_id', $request->user()->id));
            })
            ->when($request->input('status'), fn ($q, $status) => $q->where('status', $status))
            ->when($request->input('severity'), fn ($q, $severity) => $q->where('severity', $severity))
            ->when($request->input('type'), fn ($q, $type) => $q->where('type', $type))
            ->orderByDesc('detected_at');

        return view('exceptions.index', [
            'exceptions' => $query->paginate(15)->withQueryString(),
            'statuses' => ExceptionStatus::cases(),
            'severities' => ExceptionSeverity::cases(),
            'types' => ExceptionType::cases(),
        ]);
    }

    public function store(StoreExceptionRequest $request, Shipment $shipment): RedirectResponse
    {
        $this->exceptionService->open($shipment, $request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', 'Exception recorded.');
    }

    public function update(UpdateExceptionRequest $request, ShipmentException $exception): RedirectResponse
    {
        $this->exceptionService->update($exception, $request->validated(), $request->user());

        return redirect()
            ->back()
            ->with('success', 'Exception updated.');
    }
}