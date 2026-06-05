<?php

namespace App\Models;

use Database\Factories\DeviceCatalogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeviceCatalog extends Model
{
    /** @use HasFactory<DeviceCatalogFactory> */
    use HasFactory;

    protected $fillable = [
        'brand',
        'model',
        'category',
        'base_price',
    ];

    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
        ];
    }

    public function tradeIns(): HasMany
    {
        return $this->hasMany(TradeIn::class);
    }
}
