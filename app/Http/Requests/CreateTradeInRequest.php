<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateTradeInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'device_catalog_id' => ['required', 'integer', 'exists:device_catalogs,id'],
            'condition_self_reported' => ['required', Rule::in(['excellent', 'good', 'fair', 'poor'])],
        ];
    }
}
