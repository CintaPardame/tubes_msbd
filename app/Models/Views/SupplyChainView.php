<?php

namespace App\Models\Views;

use Illuminate\Database\Eloquent\Model;

class SupplyChainView extends Model
{
    protected $table = 'vw_supply_chain_overview';

    public $timestamps = false;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'weight_kg' => 'float',
            'purchase_cost_per_kg' => 'float',
            'total_purchase_cost' => 'float',
            'roasting_batches_count' => 'integer',
            'roasted_packages_total' => 'integer',
            'approved_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }
}
