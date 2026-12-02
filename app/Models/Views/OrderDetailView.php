<?php

namespace App\Models\Views;

use Illuminate\Database\Eloquent\Model;

class OrderDetailView extends Model
{
    protected $table = 'vw_order_details';

    public $timestamps = false;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'total_amount' => 'float',
            'total_items' => 'integer',
            'total_packages_kg' => 'integer',
            'paid_at' => 'datetime',
            'shipped_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }
}
