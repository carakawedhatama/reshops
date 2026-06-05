<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TradeInResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'customer_id' => $this->customer_id,
            'device' => DeviceCatalogResource::make($this->whenLoaded('device')),
            'condition_self_reported' => $this->condition_self_reported,
            'status' => $this->status,
            'offered_price' => $this->offered_price,
            'final_price' => $this->final_price,
            'payout' => PayoutResource::make($this->whenLoaded('payout')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
