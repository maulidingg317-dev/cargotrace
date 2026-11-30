<?php

namespace App\Services;

use App\Enums\ExceptionStatus;
use App\Enums\ShipmentStatus;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;

class NotificationService
{
    public function notify(User $user, string $type, string $title, string $message, ?Shipment $shipment = null): Notification
    {
        return Notification::create([
            'user_id' => $user->id,
            'shipment_id' => $shipment?->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
        ]);
    }

    public function notifyStaff(string $type, string $title, string $message, ?Shipment $shipment = null): void
    {
        User::whereIn('role', ['admin', 'operator'])
            ->get()
            ->each(fn (User $user) => $this->notify($user, $type, $title, $message, $shipment));
    }

    public function shipmentCreated(Shipment $shipment): void
    {
        $this->notify(
            $shipment->customer,
            'shipment_created',
            'Shipment created',
            "Shipment {$shipment->shipment_number} has been created and is awaiting booking.",
            $shipment
        );
    }

    public function shipmentStatusChanged(Shipment $shipment, ShipmentStatus $from): void
    {
        $this->notify(
            $shipment->customer,
            'shipment_status',
            'Shipment status updated',
            "Shipment {$shipment->shipment_number} moved from {$from->label()} to {$shipment->current_status->label()}.",
            $shipment
        );
    }

    public function delayAlert(Shipment $shipment): void
    {
        $severity = $shipment->delay_severity?->value ?? 'UNKNOWN';
        $hours = number_format((float) $shipment->delay_hours, 1);

        $this->notifyStaff(
            'delay_alert',
            'Delay alert',
            "Shipment {$shipment->shipment_number} is delayed by {$hours}h (severity {$severity}).",
            $shipment
        );
    }

    public function exceptionOpened(ShipmentException $exception): void
    {
        $shipment = $exception->shipment;
        $message = "{$exception->type->label()} ({$exception->severity->value}) reported on shipment {$shipment->shipment_number}.";

        $this->notify($shipment->customer, 'exception_opened', 'Exception reported', $message, $shipment);
        $this->notifyStaff('exception_opened', 'New exception', $message, $shipment);
    }

    public function exceptionUpdated(ShipmentException $exception, ExceptionStatus $from): void
    {
        if ($exception->status === $from) {
            return;
        }

        $shipment = $exception->shipment;
        $message = "{$exception->type->label()} on shipment {$shipment->shipment_number} is now {$exception->status->label()}.";

        $this->notify($shipment->customer, 'exception_updated', 'Exception updated', $message, $shipment);
    }
}