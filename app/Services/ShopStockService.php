<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ShopStock;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ShopStockService
{
    public const LOCATION_TYPE = 'shop';

    /**
     * If a product has active variants, never allow NULL (base) stock — auto-resolve to the first active variant.
     */
    private function resolveVariantId(int $productId, ?int $variantId): ?int
    {
        if ($variantId) {
            return $variantId;
        }

        $firstVariantId = DB::table('product_variants')
            ->where('product_id', $productId)
            ->where('is_active', true)
            ->orderByRaw('sort_order IS NULL ASC')
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->value('id');

        return $firstVariantId ? (int) $firstVariantId : null;
    }

    /**
     * Current shop stock for a product (and optional variant) at a branch/shop.
     */
    public function getStock(int $branchId, int $productId, ?int $variantId = null): float
    {
        $variantId = $this->resolveVariantId($productId, $variantId);

        $query = ShopStock::withoutBranch()
            ->where('branch_id', $branchId)
            ->where('product_id', $productId);

        if ($variantId) {
            $query->where('variant_id', $variantId);
        } else {
            $query->whereNull('variant_id');
        }

        $stock = $query->first();

        return (float) ($stock->quantity ?? 0);
    }

    /**
     * Add stock to a shop without requiring a purchase.
     */
    public function addStock(
        int $branchId,
        int $productId,
        float $quantity,
        string $refType = 'SHOP_STOCK_IN',
        ?int $refId = null,
        ?string $note = null,
        ?int $supplierId = null,
        ?string $billNo = null,
        ?string $expiryDate = null,
        ?int $variantId = null
    ): ShopStock {
        return $this->applyDelta(
            $branchId,
            $productId,
            abs($quantity),
            'in',
            $refType,
            $refId,
            $note,
            true,
            $supplierId,
            $billNo,
            $expiryDate,
            $variantId
        );
    }

    /**
     * Deduct stock from a shop (sale or recipe consumption).
     * By default negative stock is allowed for restaurant billing continuity.
     */
    public function deductStock(
        int $branchId,
        int $productId,
        float $quantity,
        string $refType = 'SHOP_STOCK_OUT',
        ?int $refId = null,
        ?string $note = null,
        bool $allowNegative = true,
        ?int $supplierId = null,
        ?string $billNo = null,
        ?string $expiryDate = null,
        ?int $variantId = null
    ): ShopStock {
        return $this->applyDelta(
            $branchId,
            $productId,
            abs($quantity),
            'out',
            $refType,
            $refId,
            $note,
            $allowNegative,
            $supplierId,
            $billNo,
            $expiryDate,
            $variantId
        );
    }

    /**
     * Record wasted/damaged stock (always exits shop stock).
     */
    public function recordWaste(
        int $branchId,
        int $productId,
        float $quantity,
        ?string $note = null,
        ?int $variantId = null
    ): ShopStock {
        return $this->deductStock(
            $branchId,
            $productId,
            $quantity,
            'WASTE',
            null,
            $note,
            true,
            null,
            null,
            null,
            $variantId
        );
    }

    /**
     * Set shop stock to an exact quantity (stock adjustment).
     */
    public function setStock(
        int $branchId,
        int $productId,
        float $quantity,
        string $refType = 'SHOP_STOCK_ADJUSTMENT',
        ?int $refId = null,
        ?string $note = null,
        ?int $variantId = null
    ): ShopStock {
        if ($quantity < 0) {
            throw new InvalidArgumentException('Shop stock quantity cannot be negative.');
        }

        return DB::transaction(function () use ($branchId, $productId, $quantity, $refType, $refId, $note, $variantId) {
            $this->assertProductBelongsToBranch($branchId, $productId);
            $variantId = $this->resolveVariantId($productId, $variantId);

            $stock = $this->lockOrCreateStock($branchId, $productId, $variantId);
            $oldStock = (float) $stock->quantity;
            $delta = round($quantity - $oldStock, 3);

            if (abs($delta) < 0.0001) {
                return $stock;
            }

            $stock->quantity = round($quantity, 3);
            $stock->save();

            $this->logMovement(
                $branchId,
                $productId,
                'adjustment',
                $delta,
                $refType,
                $refId,
                $note,
                null,
                null,
                null,
                $variantId
            );

            return $stock->refresh();
        });
    }

    /**
     * Convenience alias for stock adjustment entry.
     */
    public function adjustStock(int $branchId, int $productId, float $newQuantity, ?string $note = null, ?int $variantId = null): ShopStock
    {
        return $this->setStock(
            $branchId,
            $productId,
            $newQuantity,
            'ADJUSTMENT',
            null,
            $note,
            $variantId
        );
    }

    private function applyDelta(
        int $branchId,
        int $productId,
        float $quantity,
        string $movementType,
        string $refType,
        ?int $refId,
        ?string $note,
        bool $allowNegative,
        ?int $supplierId = null,
        ?string $billNo = null,
        ?string $expiryDate = null,
        ?int $variantId = null
    ): ShopStock {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Shop stock quantity must be greater than zero.');
        }

        $quantity = round($quantity, 3);

        return DB::transaction(function () use ($branchId, $productId, $quantity, $movementType, $refType, $refId, $note, $allowNegative, $supplierId, $billNo, $expiryDate, $variantId) {
            $this->assertProductBelongsToBranch($branchId, $productId);
            $variantId = $this->resolveVariantId($productId, $variantId);

            $stock = $this->lockOrCreateStock($branchId, $productId, $variantId);
            $current = (float) $stock->quantity;
            $delta = $movementType === 'in' ? $quantity : -$quantity;
            $newStock = round($current + $delta, 3);

            if (!$allowNegative && $newStock < 0) {
                $product = Product::withoutBranch()->find($productId);
                $name = $product ? $product->item_name : 'Product #' . $productId;
                throw new InvalidArgumentException(
                    "Insufficient shop stock for {$name}. Available: {$current}, Required: {$quantity}."
                );
            }

            $stock->quantity = $newStock;
            if ($movementType === 'in' && $expiryDate) {
                // Keep the nearest expiry date on the stock row while any stock is present.
                // When stock is exhausted (<= 0) the next batch becomes the current batch.
                // Per-batch expiry history is stored in stock_movements.expiry_date.
                $existingExpiry = $stock->expiry_date ? $stock->expiry_date->format('Y-m-d') : null;
                if ($current <= 0.0001 || empty($existingExpiry) || $expiryDate < $existingExpiry) {
                    $stock->expiry_date = $expiryDate;
                }
            }
            $stock->save();

            $this->logMovement(
                $branchId,
                $productId,
                $movementType,
                $delta,
                $refType,
                $refId,
                $note,
                $supplierId,
                $billNo,
                $expiryDate,
                $variantId
            );

            return $stock->refresh();
        });
    }

    private function lockOrCreateStock(int $branchId, int $productId, ?int $variantId = null): ShopStock
    {
        $query = ShopStock::withoutBranch()
            ->where('branch_id', $branchId)
            ->where('product_id', $productId);

        if ($variantId) {
            $query->where('variant_id', $variantId);
        } else {
            $query->whereNull('variant_id');
        }

        $stock = $query->lockForUpdate()->first();

        if ($stock) {
            return $stock;
        }

        return ShopStock::withoutBranch()->create([
            'branch_id' => $branchId,
            'product_id' => $productId,
            'variant_id' => $variantId ?: null,
            'quantity' => 0,
        ]);
    }

    private function assertProductBelongsToBranch(int $branchId, int $productId): void
    {
        $product = Product::withoutBranch()->findOrFail($productId);

        if (!is_null($product->branch_id) && (int) $product->branch_id !== $branchId) {
            throw new InvalidArgumentException(
                "Product #{$productId} does not belong to branch/shop #{$branchId}."
            );
        }
    }

    private function logMovement(
        int $branchId,
        int $productId,
        string $type,
        float $qty,
        string $refType,
        ?int $refId,
        ?string $note,
        ?int $supplierId = null,
        ?string $billNo = null,
        ?string $expiryDate = null,
        ?int $variantId = null
    ): void {
        $data = [
            'product_id' => $productId,
            'variant_id' => $variantId ?: null,
            'branch_id' => $branchId,
            'location_type' => self::LOCATION_TYPE,
            'type' => $type,
            'qty' => $qty,
            'ref_type' => $refType,
            'ref_id' => $refId,
            'note' => $note,
        ];

        // Only write optional fields that exist (keeps compatibility with older schema).
        if ($supplierId !== null) {
            $data['supplier_id'] = $supplierId;
        }
        if ($billNo !== null && $billNo !== '') {
            $data['bill_no'] = $billNo;
        }
        if ($expiryDate !== null && $expiryDate !== '') {
            $data['expiry_date'] = $expiryDate;
        }

        StockMovement::create($data);
    }
}
