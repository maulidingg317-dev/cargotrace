@extends('layouts.app')

@section('title', 'Dashboard')
@section('subtitle', 'Operational metrics computed from live database records')

@section('content')
    @php
        $totals = $summary['totals'];
        $kpi = $summary['kpi'];
        $statusLabels = [
            'CREATED' => 'Created', 'BOOKED' => 'Booked', 'PICKED_UP' => 'Picked up',
            'IN_TRANSIT' => 'In transit', 'DELIVERED' => 'Delivered',
        ];
        $statusColors = ['#94a3b8', '#0ea5e9', '#6366f1', '#f59e0b', '#10b981'];
    @endphp

    <div class="mb-6 flex flex-col gap-4 rounded-2xl bg-gradient-to-r from-slate-900 via-slate-900 to-brand-900 p-5 text-white sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-brand-300">Group {{ $group }} · {{ $routeLabel }}</p>
            <h1 class="mt-1 text-xl font-semibold">Welcome back, {{ auth()->user()->name }}</h1>
            <p class="mt-1 text-sm text-slate-300">
                {{ auth()->user()->isCustomer() ? 'Track your shipments and latest updates.' : 'Monitor operations, delays and exceptions across the network.' }}
            </p>
        </div>
        @if(auth()->user()->isStaff())
            <a href="{{ route('shipments.create') }}"
               class="inline-flex items-center gap-2 rounded-lg bg-white/10 px-4 py-2 text-sm font-semibold text-white ring-1 ring-white/20 transition hover:bg-white/20">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                New shipment
            </a>
        @endif
    </div>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-6">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Total shipments</p>
            <p class="mt-2 text-2xl font-semibold text-slate-900">{{ $totals['total'] }}</p>
            <p class="mt-1 text-[11px] text-slate-400">All visible records</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-[11px] font-medium uppercase tracking-wide text-slate-500">In transit</p>
            <p class="mt-2 text-2xl font-semibold text-amber-600">{{ $totals['in_transit'] }}</p>
            <p class="mt-1 text-[11px] text-slate-400">Currently moving</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Delivered</p>
            <p class="mt-2 text-2xl font-semibold text-emerald-600">{{ $totals['delivered'] }}</p>
            <p class="mt-1 text-[11px] text-slate-400">On-time: {{ $totals['on_time_rate'] !== null ? $totals['on_time_rate'].'%' : '—' }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Delayed</p>
            <p class="mt-2 text-2xl font-semibold text-red-600">{{ $totals['delayed_active'] }}</p>
            <p class="mt-1 text-[11px] text-slate-400">{{ $totals['delayed'] }} including delivered</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Open exceptions</p>
            <p class="mt-2 text-2xl font-semibold text-orange-600">{{ $totals['open_exceptions'] }}</p>
            <p class="mt-1 text-[11px] text-slate-400">{{ $totals['high_severity_open_exceptions'] }} high severity</p>
        </div>
        <div class="rounded-xl border border-brand-200 bg-brand-50 p-4 shadow-sm">
            <p class="text-[11px] font-medium uppercase tracking-wide text-brand-800">Group KPI</p>
            <p class="mt-2 text-2xl font-semibold text-brand-900">
                {{ $kpi['value'] !== null ? $kpi['value'].' h' : '—' }}
            </p>
            <p class="mt-1 text-[11px] text-brand-700">Avg. exception resolution ({{ $kpi['sample_size'] }} resolved)</p>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-slate-800">Shipments by status</h2>
            <div class="mt-4 h-56">
                <canvas id="statusChart"></canvas>
            </div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2">
            <h2 class="text-sm font-semibold text-slate-800">Shipments by carrier</h2>
            <div class="mt-4 h-56">
                <canvas id="carrierChart"></canvas>
            </div>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-slate-800">Delay severity</h2>
            @if(empty($summary['by_severity']))
                <p class="mt-4 text-sm text-slate-500">No delayed shipments recorded.</p>
            @else
                <ul class="mt-4 space-y-3">
                    @foreach(['HIGH' => 'High', 'MEDIUM' => 'Medium', 'LOW' => 'Low'] as $key => $label)
                        @php($count = $summary['by_severity'][$key] ?? 0)
                        @php($percent = $totals['delayed'] > 0 ? round($count / $totals['delayed'] * 100) : 0)
                        <li>
                            <div class="flex items-center justify-between text-xs text-slate-600">
                                <span class="font-medium">{{ $label }}</span>
                                <span>{{ $count }}</span>
                            </div>
                            <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full {{ $key === 'HIGH' ? 'bg-red-500' : ($key === 'MEDIUM' ? 'bg-orange-400' : 'bg-yellow-400') }}" style="width: {{ $percent }}%"></div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif

            <h3 class="mt-6 text-sm font-semibold text-slate-800">Exception types</h3>
            @if(empty($summary['by_exception_type']))
                <p class="mt-2 text-sm text-slate-500">No exceptions recorded.</p>
            @else
                <dl class="mt-3 space-y-2 text-xs text-slate-600">
                    @foreach($summary['by_exception_type'] as $type => $count)
                        <div class="flex items-center justify-between rounded-lg bg-slate-50 px-2.5 py-1.5">
                            <dt>{{ \App\Enums\ExceptionType::from($type)->label() }}</dt>
                            <dd class="font-semibold text-slate-800">{{ $count }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif
        </div>

        <div class="rounded-xl border border-slate-200 bg-white shadow-sm lg:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-800">Recent shipments</h2>
                <a href="{{ route('shipments.index') }}" class="text-xs font-semibold text-brand-700 hover:text-brand-800">View all</a>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table w-full text-left text-sm">
                    <thead class="bg-slate-50/70">
                        <tr>
                            <th class="px-5 py-2.5">Shipment</th>
                            <th class="px-3 py-2.5">Route</th>
                            <th class="px-3 py-2.5">Status</th>
                            <th class="px-5 py-2.5 text-right">Delay</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($summary['recent_shipments'] as $shipment)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-3">
                                    <a href="{{ route('shipments.show', $shipment) }}" class="font-semibold text-brand-700 hover:text-brand-800">{{ $shipment->shipment_number }}</a>
                                    <p class="text-[11px] text-slate-500">{{ $shipment->customer?->name }}</p>
                                </td>
                                <td class="px-3 py-3 text-xs text-slate-600">
                                    {{ $shipment->originLocation?->code }} → {{ $shipment->destinationLocation?->code }}
                                </td>
                                <td class="px-3 py-3">
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium ring-1 ring-inset {{ $shipment->current_status->badgeClasses() }}">
                                        {{ $shipment->current_status->label() }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right text-xs">
                                    @if($shipment->delay_severity)
                                        <span class="inline-flex rounded-full px-2 py-0.5 font-medium ring-1 ring-inset {{ $shipment->delay_severity->badgeClasses() }}">
                                            {{ $shipment->delay_severity->label() }} · {{ rtrim(rtrim(number_format((float) $shipment->delay_hours, 1), '0'), '.') }}h
                                        </span>
                                    @else
                                        <span class="text-slate-400">On time</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-8 text-center text-sm text-slate-500">No shipments yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mt-6 rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-800">Open exceptions</h2>
            <a href="{{ route('exceptions.index') }}" class="text-xs font-semibold text-brand-700 hover:text-brand-800">Manage</a>
        </div>
        <div class="overflow-x-auto">
            <table class="data-table w-full text-left text-sm">
                <thead class="bg-slate-50/70">
                    <tr>
                        <th class="px-5 py-2.5">Shipment</th>
                        <th class="px-3 py-2.5">Type</th>
                        <th class="px-3 py-2.5">Severity</th>
                        <th class="px-3 py-2.5">Status</th>
                        <th class="px-5 py-2.5">Detected</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($summary['recent_exceptions'] as $exception)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3">
                                <a href="{{ route('shipments.show', $exception->shipment) }}" class="font-semibold text-brand-700 hover:text-brand-800">
                                    {{ $exception->shipment->shipment_number }}
                                </a>
                                <p class="text-[11px] text-slate-500">{{ $exception->shipment->customer?->name }}</p>
                            </td>
                            <td class="px-3 py-3 text-xs text-slate-700">{{ $exception->type->label() }}</td>
                            <td class="px-3 py-3">
                                <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium ring-1 ring-inset {{ $exception->severity->badgeClasses() }}">{{ $exception->severity->label() }}</span>
                            </td>
                            <td class="px-3 py-3">
                                <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium ring-1 ring-inset {{ $exception->status->badgeClasses() }}">{{ $exception->status->label() }}</span>
                            </td>
                            <td class="px-5 py-3 text-xs text-slate-500">{{ $exception->detected_at?->format('d M Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-8 text-center text-sm text-slate-500">No open exceptions. Great job.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    (function () {
        const statusCounts = @json($summary['by_status']);
        const statusOrder = ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'];
        const statusLabels = @json($statusLabels);
        const statusColors = @json($statusColors);

        new Chart(document.getElementById('statusChart'), {
            type: 'doughnut',
            data: {
                labels: statusOrder.map((s) => statusLabels[s]),
                datasets: [{
                    data: statusOrder.map((s) => statusCounts[s] || 0),
                    backgroundColor: statusColors,
                    borderWidth: 2,
                    borderColor: '#fff',
                }],
            },
            options: {
                cutout: '62%',
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, boxHeight: 10, font: { size: 11 } } } },
            },
        });

        const carrierData = @json($summary['by_carrier']);
        new Chart(document.getElementById('carrierChart'), {
            type: 'bar',
            data: {
                labels: carrierData.map((c) => c.label),
                datasets: [{
                    label: 'Shipments',
                    data: carrierData.map((c) => c.total),
                    backgroundColor: '#0d9488',
                    borderRadius: 6,
                    maxBarThickness: 46,
                }],
            },
            options: {
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0, font: { size: 11 } }, grid: { color: '#f1f5f9' } },
                    x: { grid: { display: false }, ticks: { font: { size: 11 } } },
                },
            },
        });
    })();
</script>
@endpush