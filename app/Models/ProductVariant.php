<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductVariant extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'name',
        'sale_price',
        'purchase_price',
        'multiplier',
        'sku',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'product_id' => 'integer',
        'sale_price' => 'float',
        'purchase_price' => 'float',
        'multiplier' => 'float',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function shopStocks()
    {
        return $this->hasMany(ShopStock::class, 'variant_id');
    }

    /**
     * Encode a product + optional variant into a single dropdown option value.
     * Single product => "12", Variant => "12:5".
     */
    public static function encodeSelection(int $productId, ?int $variantId = null): string
    {
        return $variantId ? "{$productId}:{$variantId}" : (string) $productId;
    }

    /**
     * Parse a dropdown selection string ("12" or "12:5") into product_id and variant_id.
     *
     * @return array{product_id: int, variant_id: int|null}
     */
    public static function parseSelection(mixed $value): array
    {
        $raw = trim((string) $value);
        if ($raw === '') {
            return ['product_id' => 0, 'variant_id' => null];
        }

        if (str_contains($raw, ':')) {
            [$p, $v] = array_pad(explode(':', $raw, 2), 2, null);
            $productId = (int) $p;
            $variantId = ($v !== null && $v !== '' && (int) $v > 0) ? (int) $v : null;

            return ['product_id' => $productId, 'variant_id' => $variantId];
        }

        return ['product_id' => (int) $raw, 'variant_id' => null];
    }
}
