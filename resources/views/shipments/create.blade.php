@extends('layouts.app')

@section('title', 'New shipment')
@section('subtitle', 'Register a shipment and assign carrier, route and schedule')

@section('content')
    <div class="mb-6">
        <a href="{{ route('shipments.index') }}" class="text-xs font-semibold text-slate-500 hover:text-brand-700">&larr; Back to shipments</a>
        <h1 class="mt-2 text-lg font-semibold text-slate-900">Create shipment</h1>
        <p class="text-sm text-slate-500">The shipment number is generated automatically and the initial status is CREATED.</p>
    </div>

    <form method="POST" action="{{ route('shipments.store') }}">
        @csrf
        @include('shipments._form')
    </form>
@endsection