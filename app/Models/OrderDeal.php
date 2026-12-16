<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderDeal extends Model
{
    protected $guarded = [];

    protected $casts = [
        'discount_value' => 'float',
        'min_order_amount' => 'float',
        'is_active' => 'boolean',
    ];
}
