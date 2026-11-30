@extends('layouts.app')

@section('title', 'Edit carrier')
@section('subtitle', $carrier->name)

@section('content')
    <div class="mb-6">
        <a href="{{ route('carriers.index') }}" class="text-xs font-semibold text-slate-500 hover:text-brand-700">&larr; Back to carriers</a>
        <h1 class="mt-2 text-lg font-semibold text-slate-900">Edit {{ $carrier->name }}</h1>
    </div>

    <form method="POST" action="{{ route('carriers.update', $carrier) }}" class="max-w-xl rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        @csrf
        @method('PUT')
        <div class="space-y-4">
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Name</label>
                <input name="name" value="{{ old('name', $carrier->name) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none @error('name') border-red-400 @enderror">
                @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Code</label>
                <input name="code" value="{{ old('code', $carrier->code) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm uppercase focus:border-brand-500 focus:outline-none @error('code') border-red-400 @enderror">
                @error('code') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Contact email</label>
                <input type="email" name="contact_email" value="{{ old('contact_email', $carrier->contact_email) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none @error('contact_email') border-red-400 @enderror">
                @error('contact_email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Tracking URL</label>
                <input type="url" name="tracking_url" value="{{ old('tracking_url', $carrier->tracking_url) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none @error('tracking_url') border-red-400 @enderror">
                @error('tracking_url') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $carrier->is_active)) class="h-4 w-4 rounded border-slate-300 text-brand-600">
                Active
            </label>
        </div>
        <div class="mt-5 flex gap-2">
            <button type="submit" class="rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800">Save changes</button>
            <a href="{{ route('carriers.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Cancel</a>
        </div>
    </form>
@endsection