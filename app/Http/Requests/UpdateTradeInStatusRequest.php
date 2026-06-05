<?php

namespace App\Http\Requests;

use App\Models\TradeIn;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTradeInStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(array_keys(TradeIn::TRANSITIONS))],
        ];
    }
}
