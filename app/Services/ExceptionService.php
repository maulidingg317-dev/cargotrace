<?php

namespace App\Services;

use App\Enums\ExceptionStatus;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExceptionService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly NotificationService $notificationService,
    ) {
    }

    public function open(Shipment $shipment, array $data, User $actor): ShipmentException
    {
        $detectedAt = isset($data['detected_at']) ? Carbon::parse($data['detected_at']) : now();

        return DB::transaction(function () use ($shipment, $data, $actor, $detectedAt) {
            $exception = $shipment->exceptions()->create([
                'type' => $data['type'],
                'severity' => $data['severity'],
                'status' => ExceptionStatus::OPEN,
                'description' => $data['description'] ?? null,
                'detected_at' => $detectedAt,
                'created_by' => $actor->id,
            ]);

            $latestLocationId = $shipment->latestTrackingEvent?->location_id;

            $shipment->trackingEvents()->create([
                'status' => $shipment->current_status,
                'description' => 'Exception: '.$exception->type->label().' ('.$exception->severity->value.').',
                'location_id' => $latestLocationId,
                'occurred_at' => $detectedAt,
                'is_exception' => true,
                'created_by' => $actor->id,
            ]);

            $this->auditService->log($actor, 'exception.opened', $exception, null, [
                'shipment_number' => $shipment->shipment_number,
                'type' => $exception->type->value,
                'severity' => $exception->severity->value,
            ]);
            $this->notificationService->exceptionOpened($exception);

            return $exception->refresh();
        });
    }

    public function update(ShipmentException $exception, array $data, User $actor): ShipmentException
    {
        if ($exception->status === ExceptionStatus::RESOLVED) {
            throw ValidationException::withMessages([
                'status' => 'Resolved exceptions are immutable.',
            ]);
        }

        $target = isset($data['status']) ? ExceptionStatus::from($data['status']) : $exception->status;
        $isTransition = $target !== $exception->status;

        if ($isTransition) {
            $allowed = config('cargotrace.exception_transitions', []);
            $allowedTargets = $allowed[$exception->status->value] ?? [];
            if (! in_array($target->value, $allowedTargets, true)) {
                throw ValidationException::withMessages([
                    'status' => "Invalid exception transition from {$exception->status->value} to {$target->value}.",
                ]);
            }
        }

        return DB::transaction(function () use ($exception, $data, $actor, $target, $isTransition) {
            $from = $exception->status;

            $exception->fill([
                'severity' => $data['severity'] ?? $exception->severity,
                'description' => $data['description'] ?? $exception->description,
                'status' => $target,
            ]);

            if ($isTransition && $target === ExceptionStatus::RESOLVED) {
                $exception->resolved_at = now();
                $exception->resolved_by = $actor->id;
            }

            $exception->save();

            $this->auditService->log($actor, 'exception.updated', $exception, null, [
                'from' => $from->value,
                'to' => $exception->status->value,
            ]);
            $this->notificationService->exceptionUpdated($exception, $from);

            return $exception->refresh();
        });
    }
}