<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PayoutResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'trade_in_id' => $this->trade_in_id,
            'amount' => $this->amount,
            'method' => $this->method,
            'status' => $this->status,
            'processed_at' => $this->processed_at,
        ];
    }
}
