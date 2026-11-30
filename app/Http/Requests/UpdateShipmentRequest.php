<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('shipment'));
    }

    public function rules(): array
    {
        return [
            'carrier_id' => ['sometimes', 'required', 'exists:carriers,id'],
            'origin_location_id' => ['sometimes', 'required', 'exists:locations,id'],
            'destination_location_id' => ['sometimes', 'required', 'exists:locations,id', 'different:origin_location_id'],
            'cargo_type' => ['sometimes', 'required', 'string', 'max:50'],
            'weight_kg' => ['sometimes', 'required', 'numeric', 'min:0.01', 'max:99999999'],
            'volume_m3' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:999999'],
            'expected_departure' => ['sometimes', 'required', 'date'],
            'expected_arrival' => ['sometimes', 'required', 'date', 'after:expected_departure'],
            'estimated_arrival' => ['sometimes', 'nullable', 'date'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'items' => ['sometimes', 'nullable', 'array', 'max:50'],
            'items.*.description' => ['required_with:items', 'string', 'max:255'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'items.*.weight_kg' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}