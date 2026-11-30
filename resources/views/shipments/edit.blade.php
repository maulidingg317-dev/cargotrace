@extends('layouts.app')

@section('title', 'Edit shipment')
@section('subtitle', $shipment->shipment_number)

@section('content')
    <div class="mb-6">
        <a href="{{ route('shipments.show', $shipment) }}" class="text-xs font-semibold text-slate-500 hover:text-brand-700">&larr; Back to shipment</a>
        <h1 class="mt-2 text-lg font-semibold text-slate-900">Edit {{ $shipment->shipment_number }}</h1>
        <p class="text-sm text-slate-500">Status and delay fields are controlled by the workflow, not this form.</p>
    </div>

    <form method="POST" action="{{ route('shipments.update', $shipment) }}">
        @csrf
        @method('PUT')
        @include('shipments._form')
    </form>
@endsection