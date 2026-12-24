<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected $table = 'stock_movements';

    use HasFactory;

    protected $guarded = [];

    public const REF_TYPE_LABELS = [
        'SHOP_OPENING' => 'Opening Stock',
        'SHOP_STOCK_IN' => 'Direct Stock In',
        'SHOP_STOCK_ADJUSTMENT' => 'Stock Adjustment',
        'WASTE' => 'Waste / Damage',
        'SHOP_WASTE' => 'Waste / Damage',
        'ADJUSTMENT' => 'Stock Adjustment',
        'SHOP_TRANSFER_OUT' => 'Transfer Out',
        'SHOP_TRANSFER_IN' => 'Transfer In',
        'SHOP_PURCHASE_ROLLBACK' => 'Purchase Rollback',
        'SALE_DIRECT' => 'Sale Deduction',
        'SALE_RECIPE' => 'Recipe Consumption',
        'SALE_RETURN' => 'Sale Return Restore',
        'SALE_CANCEL' => 'Sale Cancel Restore',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function refTypeLabel(): string
    {
        $refType = strtoupper(trim((string) $this->ref_type));

        if ($refType === '') {
            return 'Stock Movement';
        }

        return self::REF_TYPE_LABELS[$refType] ?? $this->ref_type;
    }

    public function movementTypeLabel(): string
    {
        return match ($this->type) {
            'in' => 'Stock In',
            'out' => 'Stock Out',
            'adjustment' => 'Adjustment',
            'assembly_in' => 'Assembly In',
            'assembly_out' => 'Assembly Out',
            default => ucfirst((string) $this->type),
        };
    }
}
