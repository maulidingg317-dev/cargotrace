<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateExceptionRequest;
use App\Http\Resources\ExceptionResource;
use App\Models\ShipmentException;
use App\Services\ExceptionService;

class ExceptionController extends Controller
{
    public function update(
        UpdateExceptionRequest $request,
        ShipmentException $exception,
        ExceptionService $exceptionService
    ): ExceptionResource {
        $exceptionService->update($exception, $request->validated(), $request->user());
        $exception->load(['createdBy', 'resolvedBy']);

        return new ExceptionResource($exception);
    }
}