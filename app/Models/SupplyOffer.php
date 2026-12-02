<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplyOffer extends Model
{
    protected $fillable = [
        'user_id',
        'origin_id',
        'supply_id',
        'variety',
        'process_method',
        'harvest_date',
        'quantity_kg',
        'offered_price_per_kg',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'harvest_date' => 'date',
            'quantity_kg' => 'decimal:2',
            'offered_price_per_kg' => 'decimal:2',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function origin()
    {
        return $this->belongsTo(Origin::class);
    }

    public function supply()
    {
        return $this->belongsTo(Supply::class);
    }
}
