<?php

namespace App\Http\Requests;

use App\Models\Carrier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CarrierRequest extends FormRequest
{
    public function authorize(): bool
    {
        $carrier = $this->route('carrier');

        return $carrier
            ? $this->user()->can('update', $carrier)
            : $this->user()->can('create', Carrier::class);
    }

    public function rules(): array
    {
        $carrier = $this->route('carrier');
        $required = $carrier ? 'sometimes' : 'required';

        return [
            'name' => [$required, 'string', 'max:120'],
            'code' => [
                $required,
                'string',
                'max:20',
                Rule::unique('carriers', 'code')->ignore($carrier?->id),
            ],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'tracking_url' => ['nullable', 'url', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}