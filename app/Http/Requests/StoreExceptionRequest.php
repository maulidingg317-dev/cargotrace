<?php

namespace App\Http\Requests;

use App\Enums\ExceptionSeverity;
use App\Enums\ExceptionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageExceptions', $this->route('shipment'));
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(array_column(ExceptionType::cases(), 'value'))],
            'severity' => ['required', Rule::in(array_column(ExceptionSeverity::cases(), 'value'))],
            'description' => ['nullable', 'string', 'max:2000'],
            'detected_at' => ['nullable', 'date', 'before_or_equal:now'],
        ];
    }
}