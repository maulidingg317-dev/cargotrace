<?php

namespace App\Http\Requests;

use App\Models\Location;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $location = $this->route('location');

        return $location
            ? $this->user()->can('update', $location)
            : $this->user()->can('create', Location::class);
    }

    public function rules(): array
    {
        $location = $this->route('location');
        $required = $location ? 'sometimes' : 'required';

        return [
            'name' => [$required, 'string', 'max:120'],
            'code' => [
                $required,
                'string',
                'max:10',
                Rule::unique('locations', 'code')->ignore($location?->id),
            ],
            'city' => [$required, 'string', 'max:100'],
            'country' => [$required, 'string', 'max:100'],
            'type' => ['nullable', Rule::in(['port', 'airport', 'warehouse', 'city'])],
            'latitude' => [$required, 'numeric', 'between:-90,90'],
            'longitude' => [$required, 'numeric', 'between:-180,180'],
        ];
    }
}