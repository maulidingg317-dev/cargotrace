<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function summary(User $user): array
    {
        $shipments = Shipment::query();
        if ($user->isCustomer()) {
            $shipments->where('customer_id', $user->id);
        }

        $statusCounts = (clone $shipments)
            ->select('current_status', DB::raw('count(*) as total'))
            ->groupBy('current_status')
            ->pluck('total', 'current_status');

        $total = (int) $statusCounts->sum();
        $delivered = (int) ($statusCounts['DELIVERED'] ?? 0);
        $inTransit = (int) ($statusCounts['IN_TRANSIT'] ?? 0);

        $delayed = (clone $shipments)->whereNotNull('delay_severity')->count();
        $delayedActive = (clone $shipments)
            ->whereNotNull('delay_severity')
            ->where('current_status', '!=', 'DELIVERED')
            ->count();

        $onTimeDelivered = (clone $shipments)
            ->where('current_status', 'DELIVERED')
            ->whereNull('delay_severity')
            ->count();
        $onTimeRate = $delivered > 0 ? round($onTimeDelivered / $delivered * 100, 1) : null;

        $exceptions = ShipmentException::query()
            ->when($user->isCustomer(), function ($query) use ($user) {
                $query->whereHas('shipment', fn ($q) => $q->where('customer_id', $user->id));
            });

        $openExceptions = (clone $exceptions)->whereIn('status', ['OPEN', 'INVESTIGATING'])->count();
        $highSeverityOpen = (clone $exceptions)
            ->whereIn('status', ['OPEN', 'INVESTIGATING'])
            ->where('severity', 'HIGH')
            ->count();

        $resolved = (clone $exceptions)->whereNotNull('resolved_at')->get();
        $avgResolutionHours = $resolved->isEmpty()
            ? null
            : round($resolved->avg(fn (ShipmentException $e) => $e->resolutionHours() ?? 0), 2);

        $byCarrier = (clone $shipments)
            ->join('carriers', 'carriers.id', '=', 'shipments.carrier_id')
            ->select('carriers.name', DB::raw('count(*) as total'))
            ->groupBy('carriers.name')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => ['label' => $row->name, 'total' => (int) $row->total])
            ->all();

        $bySeverity = (clone $shipments)
            ->whereNotNull('delay_severity')
            ->select('delay_severity', DB::raw('count(*) as total'))
            ->groupBy('delay_severity')
            ->pluck('total', 'delay_severity')
            ->map(fn ($total) => (int) $total)
            ->all();

        $byExceptionType = (clone $exceptions)
            ->select('type', DB::raw('count(*) as total'))
            ->groupBy('type')
            ->pluck('total', 'type')
            ->map(fn ($total) => (int) $total)
            ->all();

        $recentShipments = (clone $shipments)
            ->with(['customer', 'carrier', 'originLocation', 'destinationLocation'])
            ->latest()
            ->limit(6)
            ->get();

        $recentExceptions = (clone $exceptions)
            ->with(['shipment.customer', 'shipment.carrier'])
            ->whereIn('status', ['OPEN', 'INVESTIGATING'])
            ->orderByDesc('detected_at')
            ->limit(6)
            ->get();

        return [
            'kpi' => [
                'key' => config('cargotrace.kpi'),
                'label' => 'Average exception resolution time',
                'value' => $avgResolutionHours,
                'unit' => 'hours',
                'sample_size' => $resolved->count(),
            ],
            'totals' => [
                'total' => $total,
                'in_transit' => $inTransit,
                'delivered' => $delivered,
                'delayed' => $delayed,
                'delayed_active' => $delayedActive,
                'open_exceptions' => $openExceptions,
                'high_severity_open_exceptions' => $highSeverityOpen,
                'on_time_rate' => $onTimeRate,
            ],
            'by_status' => $statusCounts->map(fn ($total) => (int) $total)->all(),
            'by_carrier' => $byCarrier,
            'by_severity' => $bySeverity,
            'by_exception_type' => $byExceptionType,
            'recent_shipments' => $recentShipments,
            'recent_exceptions' => $recentExceptions,
        ];
    }
}