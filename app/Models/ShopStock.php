<?php

namespace App\Models;

use App\Traits\BelongsToBranch;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShopStock extends Model
{
    use HasFactory, BelongsToBranch;

    protected $fillable = [
        'branch_id',
        'product_id',
        'variant_id',
        'quantity',
        'expiry_date',
    ];

    protected $casts = [
        'branch_id' => 'integer',
        'product_id' => 'integer',
        'variant_id' => 'integer',
        'quantity' => 'float',
        'expiry_date' => 'date',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    protected static function booted()
    {
        static::saved(function ($shopStock) {
            try {
                $product = \App\Models\Product::withoutBranch()->find($shopStock->product_id);
                if (! $product || is_null($product->alert_quantity)) {
                    return;
                }

                $threshold = (float) $product->alert_quantity;
                $newQty = (float) $shopStock->quantity;
                $previous = $shopStock->getOriginal('quantity');

                // Notify only when stock crosses below the alert level (no spam on every save).
                if ($newQty >= $threshold) {
                    return;
                }
                if ($previous === null || (float) $previous < $threshold) {
                    return;
                }

                \App\Models\SystemNotification::createStockAlertNotification($product, $newQty);
            } catch (\Throwable $e) {
                // Never block stock save due to notification failure.
            }
        });
    }
}
