<?php

namespace App\Models\Views;

use Illuminate\Database\Eloquent\Model;

class ProductCatalogView extends Model
{
    protected $table = 'vw_product_catalog';

    public $timestamps = false;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'base_price' => 'float',
            'min_price' => 'float',
            'effective_price' => 'float',
            'has_active_discount' => 'boolean',
            'discount_value' => 'float',
            'is_popular' => 'boolean',
            'stock' => 'integer',
            'weight_grams' => 'integer',
        ];
    }
}
