<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductDealItem extends Model
{
    protected $guarded = [];

    protected $casts = [
        'quantity' => 'float',
    ];

    public function deal()
    {
        return $this->belongsTo(ProductDeal::class, 'product_deal_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
