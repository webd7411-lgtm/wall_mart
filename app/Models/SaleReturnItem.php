<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SaleReturnItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'sale_return_id',
        'product_id',
        'variant_id',
        'deal_id',
        'deal_items',
        'is_manual',
        'product_name',
        'vendor_id',
        'purchase_price',
        'color',
        'warehouse_id',
        'qty',
        'boxes',
        'loose_pieces',
        'price',
        'item_discount',
        'unit',
        'line_total',
    ];

    protected $casts = [
        'deal_items' => 'array',
        'qty' => 'decimal:2',
        'boxes' => 'decimal:2',
        'price' => 'decimal:2',
        'item_discount' => 'decimal:2',
        'line_total' => 'decimal:2',
    ];

    // Relationships
    public function saleReturn()
    {
        return $this->belongsTo(SaleReturn::class);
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
            if (!empty($item->sale_return_id)) {
                \Illuminate\Support\Facades\DB::table('sale_returns')
                    ->where('id', $item->sale_return_id)
                    ->update(['is_synced' => 0]);
            }
        };

        static::saved($markParentDirty);
        static::deleted($markParentDirty);
    }
}
