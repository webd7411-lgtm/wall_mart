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
     * Current shop stock for a product at a branch/shop.
     */
    public function getStock(int $branchId, int $productId): float
    {
        $stock = ShopStock::withoutBranch()
            ->where('branch_id', $branchId)
            ->where('product_id', $productId)
            ->first();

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
        ?string $expiryDate = null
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
            $expiryDate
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
        ?string $expiryDate = null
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
            $expiryDate
        );
    }

    /**
     * Record wasted/damaged stock (always exits shop stock).
     */
    public function recordWaste(
        int $branchId,
        int $productId,
        float $quantity,
        ?string $note = null
    ): ShopStock {
        return $this->deductStock(
            $branchId,
            $productId,
            $quantity,
            'WASTE',
            null,
            $note,
            true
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
        ?string $note = null
    ): ShopStock {
        if ($quantity < 0) {
            throw new InvalidArgumentException('Shop stock quantity cannot be negative.');
        }

        return DB::transaction(function () use ($branchId, $productId, $quantity, $refType, $refId, $note) {
            $this->assertProductBelongsToBranch($branchId, $productId);

            $stock = $this->lockOrCreateStock($branchId, $productId);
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
                $note
            );

            return $stock->refresh();
        });
    }

    /**
     * Convenience alias for stock adjustment entry.
     */
    public function adjustStock(int $branchId, int $productId, float $newQuantity, ?string $note = null): ShopStock
    {
        return $this->setStock(
            $branchId,
            $productId,
            $newQuantity,
            'ADJUSTMENT',
            null,
            $note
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
        ?string $expiryDate = null
    ): ShopStock {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Shop stock quantity must be greater than zero.');
        }

        $quantity = round($quantity, 3);

        return DB::transaction(function () use ($branchId, $productId, $quantity, $movementType, $refType, $refId, $note, $allowNegative, $supplierId, $billNo, $expiryDate) {
            $this->assertProductBelongsToBranch($branchId, $productId);

            $stock = $this->lockOrCreateStock($branchId, $productId);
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
                $stock->expiry_date = $expiryDate;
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
                $expiryDate
            );

            return $stock->refresh();
        });
    }

    private function lockOrCreateStock(int $branchId, int $productId): ShopStock
    {
        $stock = ShopStock::withoutBranch()
            ->where('branch_id', $branchId)
            ->where('product_id', $productId)
            ->lockForUpdate()
            ->first();

        if ($stock) {
            return $stock;
        }

        return ShopStock::withoutBranch()->create([
            'branch_id' => $branchId,
            'product_id' => $productId,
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
        ?string $expiryDate = null
    ): void {
        $data = [
            'product_id' => $productId,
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
