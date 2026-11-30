<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CarrierRequest;
use App\Http\Resources\CarrierResource;
use App\Models\Carrier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class CarrierController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Carrier::class);

        $carriers = Carrier::query()
            ->when($request->input('q'), fn ($q, $term) => $q->where(function ($inner) use ($term) {
                $inner->where('name', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%");
            }))
            ->orderBy('name')
            ->paginate(max(1, min((int) $request->integer('per_page', 15), 100)));

        return CarrierResource::collection($carriers);
    }

    public function store(CarrierRequest $request): JsonResponse
    {
        $carrier = Carrier::create($request->validated());

        return (new CarrierResource($carrier))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }
}