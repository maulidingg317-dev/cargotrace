@extends('layouts.app')

@section('title', 'Locations')
@section('subtitle', 'Ports, warehouses and cities used as origin/destination')

@section('content')
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h1 class="text-lg font-semibold text-slate-900">Locations</h1>
                    <p class="text-sm text-slate-500">{{ $locations->total() }} location(s)</p>
                </div>
                <form method="GET" class="flex gap-2">
                    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search name, code, city"
                           class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                    <button class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Search</button>
                </form>
            </div>

            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="data-table w-full text-left text-sm">
                        <thead class="bg-slate-50/80">
                            <tr>
                                <th class="px-5 py-3">Location</th>
                                <th class="px-3 py-3">City / Country</th>
                                <th class="px-3 py-3">Coordinates</th>
                                <th class="px-3 py-3">Type</th>
                                <th class="px-5 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($locations as $location)
                                <tr class="hover:bg-slate-50/60">
                                    <td class="px-5 py-3.5">
                                        <p class="font-semibold text-slate-800">{{ $location->name }}</p>
                                        <p class="font-mono text-[11px] text-slate-500">{{ $location->code }}</p>
                                    </td>
                                    <td class="px-3 py-3.5 text-xs text-slate-600">{{ $location->city }}, {{ $location->country }}</td>
                                    <td class="px-3 py-3.5 font-mono text-[11px] text-slate-500">
                                        {{ number_format((float) $location->latitude, 4) }}, {{ number_format((float) $location->longitude, 4) }}
                                    </td>
                                    <td class="px-3 py-3.5 text-xs capitalize text-slate-600">{{ $location->type }}</td>
                                    <td class="px-5 py-3.5 text-right">
                                        <a href="{{ route('locations.edit', $location) }}" class="text-xs font-semibold text-slate-600 hover:text-brand-700">Edit</a>
                                        <span class="mx-1 text-slate-300">|</span>
                                        <form method="POST" action="{{ route('locations.destroy', $location) }}" class="inline" data-confirm="Delete location {{ $location->name }}?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-semibold text-red-600 hover:text-red-700">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500">No locations found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-100 px-5 py-3">{{ $locations->links() }}</div>
            </div>
        </div>

        <div>
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-slate-800">Add location</h2>

                <div id="geocode-widget" data-url="{{ route('integrations.geocode') }}" class="mt-4 rounded-lg border border-dashed border-brand-300 bg-brand-50/60 p-3">
                    <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-brand-800">Find coordinates (OpenStreetMap)</label>
                    <div class="flex gap-2">
                        <input data-geocode-query placeholder="e.g. Port of Melbourne" class="w-full rounded-lg border border-brand-200 bg-white px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                        <button type="button" data-geocode-button class="rounded-lg bg-brand-700 px-3 py-2 text-xs font-semibold text-white hover:bg-brand-800">Locate</button>
                    </div>
                    <p data-geocode-status class="mt-1.5 text-[11px] text-brand-800">Search is powered by Nominatim; results fill latitude and longitude.</p>
                </div>

                <form method="POST" action="{{ route('locations.store') }}" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Name</label>
                        <input name="name" value="{{ old('name') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none @error('name') border-red-400 @enderror">
                        @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Code</label>
                            <input name="code" value="{{ old('code') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm uppercase focus:border-brand-500 focus:outline-none @error('code') border-red-400 @enderror" placeholder="AUMEL">
                            @error('code') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Type</label>
                            <select name="type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                                @foreach(['port', 'airport', 'warehouse', 'city'] as $type)
                                    <option value="{{ $type }}" @selected(old('type') === $type)>{{ ucfirst($type) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">City</label>
                            <input name="city" value="{{ old('city') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none @error('city') border-red-400 @enderror">
                            @error('city') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Country</label>
                            <input name="country" value="{{ old('country') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none @error('country') border-red-400 @enderror">
                            @error('country') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Latitude</label>
                            <input name="latitude" type="number" step="0.000001" value="{{ old('latitude') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none @error('latitude') border-red-400 @enderror">
                            @error('latitude') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-600">Longitude</label>
                            <input name="longitude" type="number" step="0.000001" value="{{ old('longitude') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none @error('longitude') border-red-400 @enderror">
                            @error('longitude') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <button type="submit" class="w-full rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800">Create location</button>
                </form>
            </div>
        </div>
    </div>
@endsection