@extends('layouts.app')

@section('title', 'Audit logs')
@section('subtitle', 'Actor, action, time and related entity')

@section('content')
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-lg font-semibold text-slate-900">Audit logs</h1>
            <p class="text-sm text-slate-500">{{ $logs->total() }} recorded action(s)</p>
        </div>
        <form method="GET" class="flex flex-wrap gap-2">
            <input type="search" name="action" value="{{ $filters['action'] ?? '' }}" placeholder="Action (e.g. shipment)"
                   class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
            <select name="entity_type" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                <option value="">All entities</option>
                @foreach($entityTypes as $type)
                    <option value="{{ $type }}" @selected(($filters['entity_type'] ?? '') === $type)>{{ $type }}</option>
                @endforeach
            </select>
            <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Filter</button>
        </form>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="data-table w-full text-left text-sm">
                <thead class="bg-slate-50/80">
                    <tr>
                        <th class="px-5 py-3">When</th>
                        <th class="px-3 py-3">Actor</th>
                        <th class="px-3 py-3">Action</th>
                        <th class="px-3 py-3">Entity</th>
                        <th class="px-5 py-3">Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3 text-xs text-slate-600">{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                            <td class="px-3 py-3 text-xs text-slate-600">{{ $log->user?->name ?? 'system' }}</td>
                            <td class="px-3 py-3">
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 font-mono text-[10px] text-slate-600">{{ $log->action }}</span>
                            </td>
                            <td class="px-3 py-3 text-xs text-slate-600">{{ $log->entity_type }} @if($log->entity_id)<span class="text-slate-400">#{{ $log->entity_id }}</span>@endif</td>
                            <td class="px-5 py-3">
                                @if($log->meta)
                                    <details>
                                        <summary class="cursor-pointer text-[11px] font-medium text-brand-700">View JSON</summary>
                                        <pre class="json-box mt-1 rounded-lg bg-slate-950 p-2 text-slate-200">{{ json_encode($log->meta, JSON_PRETTY_PRINT) }}</pre>
                                    </details>
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500">No audit entries found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-3">{{ $logs->links() }}</div>
    </div>
@endsection