<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RecipeItem extends Model
{
    use HasFactory;

    public const ORDER_TYPE_ALL = 'all';
    public const ORDER_TYPE_DELIVERY_TAKEAWAY = 'delivery_takeaway';
    public const ORDER_TYPE_DELIVERY = 'delivery';
    public const ORDER_TYPE_TAKEAWAY = 'takeaway';
    public const ORDER_TYPE_DINE_IN = 'dine_in';

    public static function orderTypeLabels(): array
    {
        return [
            self::ORDER_TYPE_ALL               => 'All Orders',
            self::ORDER_TYPE_DELIVERY_TAKEAWAY => 'Delivery & Takeaway',
            self::ORDER_TYPE_DELIVERY          => 'Delivery Only',
            self::ORDER_TYPE_TAKEAWAY          => 'Takeaway Only',
            self::ORDER_TYPE_DINE_IN           => 'Dine-In Only',
        ];
    }

    protected $fillable = [
        'product_recipe_id',
        'raw_material_id',
        'variant_id',
        'order_types',
        'quantity',
        'input_quantity',
        'unit_label',
    ];

    protected $casts = [
        'product_recipe_id' => 'integer',
        'raw_material_id'   => 'integer',
        'variant_id'        => 'integer',
        'quantity'          => 'float',
        'input_quantity'    => 'float',
    ];

    public function recipe()
    {
        return $this->belongsTo(ProductRecipe::class, 'product_recipe_id');
    }

    public function rawMaterial()
    {
        return $this->belongsTo(Product::class, 'raw_material_id');
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function orderTypeLabel(): string
    {
        $key = $this->order_types ?: self::ORDER_TYPE_ALL;
        return self::orderTypeLabels()[$key] ?? 'All Orders';
    }

    public function matchesOrderType(?string $saleOrderType): bool
    {
        $rule = strtolower(trim((string) ($this->order_types ?? '')));
        if ($rule === '' || $rule === self::ORDER_TYPE_ALL) {
            return true;
        }

        $type = strtolower(trim((string) ($saleOrderType ?: 'takeaway')));

        return match ($rule) {
            self::ORDER_TYPE_DELIVERY_TAKEAWAY => in_array($type, ['delivery', 'takeaway'], true),
            self::ORDER_TYPE_DELIVERY          => $type === 'delivery',
            self::ORDER_TYPE_TAKEAWAY          => $type === 'takeaway',
            self::ORDER_TYPE_DINE_IN           => $type === 'dine_in',
            default                            => true,
        };
    }

    public function matchesVariant(?int $saleVariantId): bool
    {
        if (! $this->variant_id) {
            return true;
        }

        return $saleVariantId !== null && (int) $this->variant_id === (int) $saleVariantId;
    }
}
