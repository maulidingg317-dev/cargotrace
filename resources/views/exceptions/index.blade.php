@extends('layouts.app')

@section('title', 'Exceptions')
@section('subtitle', 'Group KPI: average exception resolution time')

@section('content')
    @php
        $resolved = $exceptions->getCollection()->filter(fn ($e) => $e->resolved_at !== null);
        $avgHours = $resolved->isEmpty() ? null : round($resolved->avg(fn ($e) => $e->resolutionHours() ?? 0), 2);
    @endphp

    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-lg font-semibold text-slate-900">Exceptions</h1>
            <p class="text-sm text-slate-500">{{ $exceptions->total() }} record(s) · tracked from detection to resolution</p>
        </div>
        <div class="rounded-xl border border-brand-200 bg-brand-50 px-4 py-2.5 text-sm">
            <span class="text-[11px] font-semibold uppercase tracking-wide text-brand-700">KPI · resolution time</span>
            <span class="ml-2 font-semibold text-brand-900">{{ $avgHours !== null ? $avgHours.' h' : '—' }}</span>
            <span class="ml-1 text-[11px] text-brand-700">(current page, {{ $resolved->count() }} resolved)</span>
        </div>
    </div>

    <form method="GET" action="{{ route('exceptions.index') }}" class="mb-5 grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-4">
        <div>
            <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Status</label>
            <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                <option value="">All</option>
                @foreach($statuses as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Severity</label>
            <select name="severity" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                <option value="">All</option>
                @foreach($severities as $severity)
                    <option value="{{ $severity->value }}" @selected(request('severity') === $severity->value)>{{ $severity->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Type</label>
            <select name="type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                <option value="">All</option>
                @foreach($types as $type)
                    <option value="{{ $type->value }}" @selected(request('type') === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-end gap-2">
            <a href="{{ route('exceptions.index') }}" class="rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Reset</a>
            <button type="submit" class="flex-1 rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Filter</button>
        </div>
    </form>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="data-table w-full text-left text-sm">
                <thead class="bg-slate-50/80">
                    <tr>
                        <th class="px-5 py-3">Shipment</th>
                        <th class="px-3 py-3">Type</th>
                        <th class="px-3 py-3">Severity</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-3 py-3">Detected</th>
                        <th class="px-3 py-3">Resolution</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($exceptions as $exception)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('shipments.show', $exception->shipment) }}" class="font-semibold text-brand-700 hover:text-brand-800">
                                    {{ $exception->shipment->shipment_number }}
                                </a>
                                <p class="text-[11px] text-slate-500">{{ $exception->shipment->customer?->name }}</p>
                                <p class="text-[11px] text-slate-400">{{ $exception->shipment->originLocation?->code }} → {{ $exception->shipment->destinationLocation?->code }}</p>
                            </td>
                            <td class="px-3 py-3.5 text-xs text-slate-700">
                                {{ $exception->type->label() }}
                                @if($exception->description)
                                    <p class="mt-0.5 max-w-xs truncate text-[11px] text-slate-400" title="{{ $exception->description }}">{{ $exception->description }}</p>
                                @endif
                            </td>
                            <td class="px-3 py-3.5">
                                <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium ring-1 ring-inset {{ $exception->severity->badgeClasses() }}">{{ $exception->severity->label() }}</span>
                            </td>
                            <td class="px-3 py-3.5">
                                <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium ring-1 ring-inset {{ $exception->status->badgeClasses() }}">{{ $exception->status->label() }}</span>
                            </td>
                            <td class="px-3 py-3.5 text-xs text-slate-600">{{ $exception->detected_at?->format('d M Y H:i') }}</td>
                            <td class="px-3 py-3.5 text-xs text-slate-600">
                                @if($exception->resolved_at)
                                    {{ $exception->resolved_at->format('d M Y H:i') }}
                                    <p class="text-[11px] font-semibold text-slate-700">{{ $exception->resolutionHours() }}h total</p>
                                @else
                                    <span class="text-amber-600">Open · {{ round($exception->detected_at->diffInMinutes(now()) / 60, 1) }}h elapsed</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <a href="{{ route('shipments.show', $exception->shipment) }}" class="text-xs font-semibold text-slate-600 hover:text-brand-700">Open shipment</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-12 text-center text-sm text-slate-500">No exceptions match the current filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-3">{{ $exceptions->links() }}</div>
    </div>
@endsection