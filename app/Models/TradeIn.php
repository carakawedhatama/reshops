<?php

namespace App\Models;

use App\Events\TradeInStatusChanged;
use App\Exceptions\InvalidTradeInTransitionException;
use Database\Factories\TradeInFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TradeIn extends Model
{
    /** @use HasFactory<TradeInFactory> */
    use HasFactory;

    public const TRANSITIONS = [
        'quote_pending' => ['quoted'],
        'quoted' => ['accepted', 'expired'],
        'accepted' => ['shipped'],
        'shipped' => ['received'],
        'received' => ['inspecting'],
        'inspecting' => ['graded', 'rejected'],
        'graded' => ['payout_pending', 'disputed'],
        'payout_pending' => ['paid'],
        'paid' => ['completed'],
        'disputed' => ['graded', 'rejected'],
        'completed' => [],
        'rejected' => [],
        'expired' => [],
    ];

    protected $fillable = [
        'customer_id',
        'device_catalog_id',
        'condition_self_reported',
        'status',
        'offered_price',
        'final_price',
        'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'offered_price' => 'decimal:2',
            'final_price' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(DeviceCatalog::class, 'device_catalog_id');
    }

    public function payout(): HasOne
    {
        return $this->hasOne(Payout::class);
    }

    public function shipment(): HasOne
    {
        return $this->hasOne(Shipment::class);
    }

    public function canTransitionTo(string $status): bool
    {
        return in_array($status, self::TRANSITIONS[$this->status] ?? [], true);
    }

    public function transitionTo(string $status): self
    {
        if (! $this->canTransitionTo($status)) {
            throw new InvalidTradeInTransitionException($this->status, $status);
        }

        $from = $this->status;
        $this->status = $status;
        $this->save();

        TradeInStatusChanged::dispatch($this, $from, $status);

        return $this;
    }
}
