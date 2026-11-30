<?php

namespace App\Http\Requests;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StatusTransitionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('transition', $this->route('shipment'));
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(array_column(ShipmentStatus::cases(), 'value'))],
            'description' => ['nullable', 'string', 'max:255'],
            'location_id' => ['nullable', 'exists:locations,id'],
        ];
    }
}