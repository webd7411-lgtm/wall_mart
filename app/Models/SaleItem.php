<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaleItem extends Model
{
    protected $fillable = [
        'sale_id', 'warehouse_id', 'product_id', 'variant_id', 'deal_id', 'deal_items',
        'vendor_id', 'size_mode', 'product_name',
        'brand_id', 'category_id', 'sub_category_id', 'unit_id',
        'stock', 'price_level',
        'qty', 'price', 'purchase_price', 'total',
        'discount_percent', 'discount_amount',
        'color', 'total_pieces', 'loose_pieces',
        'price_per_piece', 'price_per_m2', 'retail_price',
        'item_notes', 'kot_printed_qty', 'is_manual'
    ];

    protected $casts = [
        'deal_items' => 'array',
    ];

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
    
    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    protected static function booted()
    {
        $markParentDirty = function ($item) {
            if (!empty($item->sale_id)) {
                \Illuminate\Support\Facades\DB::table('sales')
                    ->where('id', $item->sale_id)
                    ->update(['is_synced' => 0]);
            }
        };

        static::saved($markParentDirty);
        static::deleted($markParentDirty);
    }
}
