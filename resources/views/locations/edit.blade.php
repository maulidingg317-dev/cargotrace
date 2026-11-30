@extends('layouts.app')

@section('title', 'Edit location')
@section('subtitle', $location->name)

@section('content')
    <div class="mb-6">
        <a href="{{ route('locations.index') }}" class="text-xs font-semibold text-slate-500 hover:text-brand-700">&larr; Back to locations</a>
        <h1 class="mt-2 text-lg font-semibold text-slate-900">Edit {{ $location->name }}</h1>
    </div>

    <div class="max-w-xl space-y-4">
        <div id="geocode-widget" data-url="{{ route('integrations.geocode') }}" class="rounded-xl border border-dashed border-brand-300 bg-brand-50/60 p-4">
            <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-brand-800">Find coordinates (OpenStreetMap Nominatim)</label>
            <div class="flex gap-2">
                <input data-geocode-query value="{{ $location->name }}" class="w-full rounded-lg border border-brand-200 bg-white px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                <button type="button" data-geocode-button class="rounded-lg bg-brand-700 px-3 py-2 text-xs font-semibold text-white hover:bg-brand-800">Locate</button>
            </div>
            <p data-geocode-status class="mt-1.5 text-[11px] text-brand-800">Coordinates will be filled automatically when a match is found.</p>
        </div>

        <form method="POST" action="{{ route('locations.update', $location) }}" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            @csrf
            @method('PUT')
            <div class="space-y-4">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Name</label>
                    <input name="name" value="{{ old('name', $location->name) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none @error('name') border-red-400 @enderror">
                    @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Code</label>
                        <input name="code" value="{{ old('code', $location->code) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm uppercase focus:border-brand-500 focus:outline-none @error('code') border-red-400 @enderror">
                        @error('code') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Type</label>
                        <select name="type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                            @foreach(['port', 'airport', 'warehouse', 'city'] as $type)
                                <option value="{{ $type }}" @selected(old('type', $location->type) === $type)>{{ ucfirst($type) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">City</label>
                        <input name="city" value="{{ old('city', $location->city) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none @error('city') border-red-400 @enderror">
                        @error('city') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Country</label>
                        <input name="country" value="{{ old('country', $location->country) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none @error('country') border-red-400 @enderror">
                        @error('country') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Latitude</label>
                        <input name="latitude" type="number" step="0.000001" value="{{ old('latitude', $location->latitude) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none @error('latitude') border-red-400 @enderror">
                        @error('latitude') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Longitude</label>
                        <input name="longitude" type="number" step="0.000001" value="{{ old('longitude', $location->longitude) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none @error('longitude') border-red-400 @enderror">
                        @error('longitude') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
            <div class="mt-5 flex gap-2">
                <button type="submit" class="rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800">Save changes</button>
                <a href="{{ route('locations.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Cancel</a>
            </div>
        </form>
    </div>
@endsection