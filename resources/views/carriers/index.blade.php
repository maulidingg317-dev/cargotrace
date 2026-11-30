@extends('layouts.app')

@section('title', 'Carriers')
@section('subtitle', 'Manage logistics partners')

@section('content')
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h1 class="text-lg font-semibold text-slate-900">Carriers</h1>
                    <p class="text-sm text-slate-500">{{ $carriers->total() }} carrier(s)</p>
                </div>
                <form method="GET" class="flex gap-2">
                    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search carriers"
                           class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                    <button class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Search</button>
                </form>
            </div>

            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="data-table w-full text-left text-sm">
                        <thead class="bg-slate-50/80">
                            <tr>
                                <th class="px-5 py-3">Carrier</th>
                                <th class="px-3 py-3">Code</th>
                                <th class="px-3 py-3">Contact</th>
                                <th class="px-3 py-3">Shipments</th>
                                <th class="px-3 py-3">Status</th>
                                <th class="px-5 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($carriers as $carrier)
                                <tr class="hover:bg-slate-50/60">
                                    <td class="px-5 py-3.5">
                                        <p class="font-semibold text-slate-800">{{ $carrier->name }}</p>
                                        @if($carrier->tracking_url)
                                            <a href="{{ $carrier->tracking_url }}" target="_blank" rel="noopener" class="text-[11px] text-brand-700 hover:underline">Tracking portal</a>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3.5 font-mono text-xs text-slate-600">{{ $carrier->code }}</td>
                                    <td class="px-3 py-3.5 text-xs text-slate-600">{{ $carrier->contact_email ?? '—' }}</td>
                                    <td class="px-3 py-3.5 text-xs text-slate-600">{{ $carrier->shipments_count }}</td>
                                    <td class="px-3 py-3.5">
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium ring-1 ring-inset {{ $carrier->is_active ? 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' : 'bg-slate-100 text-slate-500 ring-slate-500/20' }}">
                                            {{ $carrier->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-right">
                                        <a href="{{ route('carriers.edit', $carrier) }}" class="text-xs font-semibold text-slate-600 hover:text-brand-700">Edit</a>
                                        <span class="mx-1 text-slate-300">|</span>
                                        <form method="POST" action="{{ route('carriers.destroy', $carrier) }}" class="inline" data-confirm="Delete carrier {{ $carrier->name }}?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-semibold text-red-600 hover:text-red-700">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">No carriers found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-100 px-5 py-3">{{ $carriers->links() }}</div>
            </div>
        </div>

        <div>
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-slate-800">Add carrier</h2>
                <form method="POST" action="{{ route('carriers.store') }}" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Name</label>
                        <input name="name" value="{{ old('name') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none @error('name') border-red-400 @enderror">
                        @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Code</label>
                        <input name="code" value="{{ old('code') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm uppercase focus:border-brand-500 focus:outline-none @error('code') border-red-400 @enderror" placeholder="e.g. OCNL">
                        @error('code') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Contact email</label>
                        <input type="email" name="contact_email" value="{{ old('contact_email') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none @error('contact_email') border-red-400 @enderror">
                        @error('contact_email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Tracking URL</label>
                        <input type="url" name="tracking_url" value="{{ old('tracking_url') }}" placeholder="https://…" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none @error('tracking_url') border-red-400 @enderror">
                        @error('tracking_url') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="is_active" value="1" checked class="h-4 w-4 rounded border-slate-300 text-brand-600">
                        Active
                    </label>
                    <button type="submit" class="w-full rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800">Create carrier</button>
                </form>
            </div>
        </div>
    </div>
@endsection