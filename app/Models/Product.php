<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes, \App\Traits\BelongsToBranch;

    protected $guarded = [];

    public const TYPE_RAW_MATERIAL = 'raw_material';
    public const TYPE_MENU_DIRECT = 'menu_direct';
    public const TYPE_MENU_RECIPE = 'menu_recipe';

    public static function typeLabels(): array
    {
        return [
            self::TYPE_RAW_MATERIAL => 'Raw Material',
            self::TYPE_MENU_DIRECT => 'Menu Item - Direct Stock',
            self::TYPE_MENU_RECIPE => 'Menu Item - Recipe Based',
        ];
    }

    public function typeLabel(): string
    {
        return self::typeLabels()[$this->product_type ?? self::TYPE_MENU_DIRECT]
            ?? 'Menu Item - Direct Stock';
    }

    public function isRawMaterial(): bool
    {
        return ($this->product_type ?? self::TYPE_MENU_DIRECT) === self::TYPE_RAW_MATERIAL;
    }

    public function scopeMenuItems($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('product_type')
                ->orWhere('product_type', '!=', self::TYPE_RAW_MATERIAL);
        });
    }

    // protected $fillable = [
    //     'creater_id', 'category_id', 'sub_category_id', 'item_code', 'item_name', 'size',
    //     'opening_carton_quantity', 'carton_quantity', 'loose_pieces', 'pcs_in_carton',
    //     'wholesale_price', 'retail_price', 'initial_stock', 'alert_quantity'
    // ];
    // app/Models/Product.php
    public function warehouses()
    {
        return $this->belongsToMany(Warehouse::class, 'warehouse_stocks', 'product_id', 'warehouse_id')
            ->withPivot('quantity', 'price', 'remarks');
    }

    // app/Models/Product.php

    public function activeDiscount()
    {
        return $this->hasOne(ProductDiscount::class, 'product_id')
            ->where('status', 1); // only active discount
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function department()
    {
        return $this->belongsTo(ProductDepartment::class, 'department_id');
    }

    public function recipe()
    {
        return $this->hasOne(ProductRecipe::class, 'product_id');
    }

    public function category_relation()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function subcategory()
    {
        return $this->belongsTo(Subcategory::class, 'sub_category_id');
    }

    public function sub_category_relation()
    {
        return $this->belongsTo(Subcategory::class, 'sub_category_id');
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function stock()
    {
        return $this->hasOne(Stock::class);
    }

    public function warehouseStocks()
    {
        return $this->hasMany(\App\Models\WarehouseStock::class);
    }

    public function shopStocks()
    {
        return $this->hasMany(\App\Models\ShopStock::class);
    }

    public function variants()
    {
        return $this->hasMany(\App\Models\ProductVariant::class, 'product_id')
            ->orderByRaw('sort_order IS NULL ASC')
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc');
    }

    public function activeVariants()
    {
        return $this->hasMany(\App\Models\ProductVariant::class, 'product_id')
            ->where('is_active', true)
            ->orderByRaw('sort_order IS NULL ASC')
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc');
    }

    public function movements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function scopeWithAvailable($q)
    {
        return $q->withSum('movements as available_qty', 'qty'); // sum of ledger
    }

    public function webImages()
    {
        return $this->hasMany(ProductWebImage::class)->orderBy('sort_order', 'asc');
    }

    protected static function booted()
    {
        static::saved(function ($product) {
            if (! is_null($product->alert_quantity)) {
                try {
                    $currentStock = (float) \App\Models\ShopStock::withoutBranch()
                        ->where('product_id', $product->id)
                        ->sum('quantity');

                    if ($currentStock < (float) $product->alert_quantity) {
                        \App\Models\SystemNotification::createStockAlertNotification($product, $currentStock);
                    }
                } catch (\Throwable $e) {
                    // Never block product save due to alert notification errors.
                }
            }
        });
    }
}
