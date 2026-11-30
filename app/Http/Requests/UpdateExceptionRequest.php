<?php

namespace App\Http\Requests;

use App\Enums\ExceptionSeverity;
use App\Enums\ExceptionStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateExceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('exception'));
    }

    public function rules(): array
    {
        return [
            'status' => ['sometimes', 'required', Rule::in(array_column(ExceptionStatus::cases(), 'value'))],
            'severity' => ['sometimes', 'required', Rule::in(array_column(ExceptionSeverity::cases(), 'value'))],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }
}