<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductDeal extends Model
{
    protected $guarded = [];

    protected $casts = [
        'deal_price' => 'float',
        'is_active' => 'boolean',
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function items()
    {
        return $this->hasMany(ProductDealItem::class, 'product_deal_id');
    }

    public function originalTotal(): float
    {
        return (float) $this->items->sum(function ($item) {
            $product = $item->product;
            if (! $product) {
                return 0;
            }
            $variant = $item->variant;
            $price = ($variant && (float) $variant->sale_price > 0)
                ? (float) $variant->sale_price
                : (float) ($product->sale_price_per_piece > 0 ? $product->sale_price_per_piece : $product->sale_price_per_box);
            return $price * (float) $item->quantity;
        });
    }
}
