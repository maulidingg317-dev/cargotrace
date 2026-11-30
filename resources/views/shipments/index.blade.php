@extends('layouts.app')

@section('title', 'Shipments')
@section('subtitle', 'Search, filter and follow every shipment')

@section('content')
    @php
        $sortLink = function (string $field, string $label) {
            $current = request('sort', 'created_at');
            $direction = request('direction', 'desc');
            $next = ($current === $field && $direction === 'asc') ? 'desc' : 'asc';
            $params = array_merge(request()->query(), ['sort' => $field, 'direction' => $next]);
            $indicator = $current === $field ? ($direction === 'asc' ? '↑' : '↓') : '';
            $url = url()->current().'?'.http_build_query($params);
            return '<a href="'.e($url).'" class="transition hover:text-slate-900">'.$label.' '.$indicator.'</a>';
        };
    @endphp

    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-lg font-semibold text-slate-900">Shipments</h1>
            <p class="text-sm text-slate-500">{{ $shipments->total() }} record(s) · server-side filtering and pagination</p>
        </div>
        @if(auth()->user()->isStaff())
            <a href="{{ route('shipments.create') }}"
               class="inline-flex items-center gap-2 rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-800">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                New shipment
            </a>
        @endif
    </div>

    <form method="GET" action="{{ route('shipments.index') }}" class="mb-5 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="grid gap-3 md:grid-cols-4">
            <div class="md:col-span-2">
                <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Search</label>
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Shipment number, customer or notes"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-100">
            </div>
            <div>
                <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Status</label>
                <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-100">
                    <option value="">All statuses</option>
                    @foreach($statuses as $status)
                        <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Carrier</label>
                <select name="carrier_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-100">
                    <option value="">All carriers</option>
                    @foreach($carriers as $carrier)
                        <option value="{{ $carrier->id }}" @selected((string) ($filters['carrier_id'] ?? '') === (string) $carrier->id)>{{ $carrier->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Origin</label>
                <select name="origin_location_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-100">
                    <option value="">Any origin</option>
                    @foreach($locations as $location)
                        <option value="{{ $location->id }}" @selected((string) ($filters['origin_location_id'] ?? '') === (string) $location->id)>{{ $location->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Destination</label>
                <select name="destination_location_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-100">
                    <option value="">Any destination</option>
                    @foreach($locations as $location)
                        <option value="{{ $location->id }}" @selected((string) ($filters['destination_location_id'] ?? '') === (string) $location->id)>{{ $location->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Departure from</label>
                <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-100">
            </div>
            <div>
                <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Departure to</label>
                <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-100">
            </div>
        </div>
        <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="delayed" value="1" @checked(!empty($filters['delayed'])) class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                Only delayed shipments
            </label>
            <div class="flex gap-2">
                <a href="{{ route('shipments.index') }}" class="rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Reset</a>
                <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Apply filters</button>
            </div>
        </div>
    </form>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="data-table w-full text-left text-sm">
                <thead class="bg-slate-50/80">
                    <tr>
                        <th class="px-5 py-3">{!! $sortLink('shipment_number', 'Shipment') !!}</th>
                        <th class="px-3 py-3">Route</th>
                        <th class="px-3 py-3">Carrier</th>
                        <th class="px-3 py-3">{!! $sortLink('current_status', 'Status') !!}</th>
                        <th class="px-3 py-3">{!! $sortLink('expected_arrival', 'Expected arrival') !!}</th>
                        <th class="px-3 py-3">{!! $sortLink('delay_hours', 'Delay') !!}</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($shipments as $shipment)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('shipments.show', $shipment) }}" class="font-semibold text-brand-700 hover:text-brand-800">{{ $shipment->shipment_number }}</a>
                                <p class="text-[11px] text-slate-500">{{ $shipment->customer?->name }} · {{ $shipment->cargo_type }}</p>
                            </td>
                            <td class="px-3 py-3.5 text-xs text-slate-600">
                                {{ $shipment->originLocation?->code }} → {{ $shipment->destinationLocation?->code }}
                                <p class="text-[11px] text-slate-400">{{ $shipment->originLocation?->city }} → {{ $shipment->destinationLocation?->city }}</p>
                            </td>
                            <td class="px-3 py-3.5 text-xs text-slate-600">{{ $shipment->carrier?->name }}</td>
                            <td class="px-3 py-3.5">
                                <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium ring-1 ring-inset {{ $shipment->current_status->badgeClasses() }}">
                                    {{ $shipment->current_status->label() }}
                                </span>
                            </td>
                            <td class="px-3 py-3.5 text-xs text-slate-600">
                                {{ $shipment->expected_arrival?->format('d M Y H:i') }}
                                <p class="text-[11px] text-slate-400">ETA: {{ $shipment->estimated_arrival?->format('d M Y H:i') ?? '—' }}</p>
                            </td>
                            <td class="px-3 py-3.5 text-xs">
                                @if($shipment->delay_severity)
                                    <span class="inline-flex rounded-full px-2 py-0.5 font-medium ring-1 ring-inset {{ $shipment->delay_severity->badgeClasses() }}">
                                        {{ $shipment->delay_severity->label() }} · {{ rtrim(rtrim(number_format((float) $shipment->delay_hours, 1), '0'), '.') }}h
                                    </span>
                                @else
                                    <span class="text-slate-400">On time</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <a href="{{ route('shipments.show', $shipment) }}" class="text-xs font-semibold text-slate-600 hover:text-brand-700">View</a>
                                @if(auth()->user()->isStaff())
                                    <span class="mx-1 text-slate-300">|</span>
                                    <a href="{{ route('shipments.edit', $shipment) }}" class="text-xs font-semibold text-slate-600 hover:text-brand-700">Edit</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-sm text-slate-500">
                                No shipments match the current filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-3">
            {{ $shipments->links() }}
        </div>
    </div>
@endsection