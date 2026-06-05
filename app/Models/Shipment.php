<?php

namespace App\Models;

use Database\Factories\ShipmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Shipment extends Model
{
    /** @use HasFactory<ShipmentFactory> */
    use HasFactory;

    protected $fillable = [
        'trade_in_id',
        'tracking_number',
        'carrier',
        'status',
    ];

    public function tradeIn(): BelongsTo
    {
        return $this->belongsTo(TradeIn::class);
    }
}
