<?php

namespace App\Services;

use App\Helpers\BranchHelper;
use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductRecipe;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Models\SaleReturnItem;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RestaurantStockService
{
    public const REF_DIRECT = 'SALE_DIRECT';
    public const REF_RECIPE = 'SALE_RECIPE';
    public const REF_RETURN = 'SALE_RETURN';
    public const REF_RETURN_ROLLBACK = 'SALE_RETURN_ROLLBACK';
    public const REF_CANCEL = 'SALE_CANCEL';

    public function __construct(private ShopStockService $shopStock)
    {
    }

    /**
     * Whether a sale belongs to a restaurant branch and should use shop_stocks.
     */
    public function isRestaurantSale(?Sale $sale): bool
    {
        return (bool) $sale;
    }

    /**
     * Deduct shop stock when a restaurant sale is posted/completed.
     * Direct menu items deduct their own stock; recipe items deduct raw materials.
     */
    public function deductForSale(Sale $sale): void
    {
        if (! $this->isRestaurantSale($sale) || ! $sale->id) {
            return;
        }

        $branchId = $this->branchIdForSale($sale);

        DB::transaction(function () use ($sale, $branchId) {
            // Idempotency: never deduct an already-active sale twice.
            if ($this->hasSaleDeduction($branchId, (int) $sale->id)) {
                return;
            }

            $sale->loadMissing('items');
            $saleLabel = $sale->invoice_no ?: ('Sale #' . $sale->id);

            foreach ($sale->items as $item) {
                foreach ($this->stockComponentsForItem($item) as $component) {
                    $qty = (float) $component['qty'];
                    if ($qty <= 0 || $component['product_id'] <= 0) {
                        continue;
                    }

                    $product = Product::withoutBranch()->find($component['product_id']);
                    if (! $product) {
                        continue;
                    }

                    $itemName = Str::limit((string) ($component['name'] ?: ($item->product_name ?: $product->item_name)), 70, '');

                    $variantId = isset($component['variant_id']) && $component['variant_id'] ? (int) $component['variant_id'] : null;
                    $recipeQty = (float) ($component['recipe_qty'] ?? $qty);

                    // Always deduct the menu item's own shop stock (per variant when applicable)
                    $this->shopStock->deductStock(
                        $branchId,
                        (int) $product->id,
                        $qty,
                        self::REF_DIRECT,
                        (int) $sale->id,
                        Str::limit(
                            'Sale Deduction: ' . $itemName . ' x' . $this->formatQty($qty) . ' - ' . $saleLabel,
                            250,
                            ''
                        ),
                        true,
                        null,
                        null,
                        null,
                        $variantId
                    );

                    // Apply linked recipe / packaging raw materials (filtered by order type & variant)
                    $this->applyRecipeDelta(
                        $branchId,
                        $product,
                        $qty,
                        $recipeQty,
                        $variantId,
                        $sale->order_type ?? null,
                        false,
                        self::REF_RECIPE,
                        (int) $sale->id,
                        'Recipe Consumption: ' . $itemName . ' x' . $this->formatQty($qty) . ' - ' . $saleLabel
                    );
                }
            }
        });
    }

    /**
     * Restore shop stock when a posted restaurant sale is cancelled/voided.
     */
    public function restoreForCancel(Sale $sale): void
    {
        if (! $this->isRestaurantSale($sale) || ! $sale->id) {
            return;
        }

        $branchId = $this->branchIdForSale($sale);

        DB::transaction(function () use ($sale, $branchId) {
            // Nothing was deducted (e.g. cancelled running order) or already restored.
            if (! $this->hasSaleDeduction($branchId, (int) $sale->id)) {
                return;
            }

            $this->restoreSaleItems($sale, $branchId, self::REF_CANCEL, 'Sale Cancel Restore');
        });
    }

    /**
     * Reverse a posted restaurant sale before it is edited/re-posted.
     * Restores the outstanding consumed quantities as SALE_CANCEL movements.
     * Movement rows are never deleted, so the stock ledger stays complete.
     * hasSaleDeduction() then sees the later cancel movement and the updated
     * sale is deducted fresh.
     */
    public function rollbackForSaleEdit(Sale $sale): void
    {
        if (! $this->isRestaurantSale($sale) || ! $sale->id) {
            return;
        }

        $branchId = $this->branchIdForSale($sale);

        DB::transaction(function () use ($sale, $branchId) {
            if ($this->hasSaleDeduction($branchId, (int) $sale->id)) {
                $this->restoreSaleItems($sale, $branchId, self::REF_CANCEL, 'Sale Edit Rollback');
            }
        });
    }

    /**
     * Restore shop stock for a restaurant sale return.
     */
    public function restoreForReturn(SaleReturn $return): void
    {
        if (! $return->id || ! $return->sale_id) {
            return;
        }

        $sale = Sale::withoutBranch()->find($return->sale_id);
        if (! $sale || ! $this->isRestaurantSale($sale)) {
            return;
        }

        $branchId = $this->branchIdForSale($sale);

        DB::transaction(function () use ($return, $sale, $branchId) {
            if (! $this->hasSaleDeduction($branchId, (int) $sale->id)) {
                return;
            }

            if ($this->hasActiveReturnMovement($branchId, (int) $return->id)) {
                return;
            }

            $return->loadMissing('items');
            $returnLabel = $return->return_invoice ?: ('Return #' . $return->id);

            foreach ($return->items as $item) {
                foreach ($this->stockComponentsForReturnItem($item) as $component) {
                    $productId = (int) $component['product_id'];
                    $qty = (float) $component['qty'];
                    if ($productId <= 0 || $qty <= 0) {
                        continue;
                    }

                    $product = Product::withoutBranch()->find($productId);
                    if (! $product) {
                        continue;
                    }

                    $itemName = Str::limit((string) (($component['name'] ?? '') ?: $product->item_name), 70, '');
                    $note = 'Sale Return Restore: ' . $itemName . ' x' . $this->formatQty($qty) . ' - ' . $returnLabel;

                    $variantId = isset($component['variant_id']) && $component['variant_id'] ? (int) $component['variant_id'] : null;
                    $recipeQty = (float) ($component['recipe_qty'] ?? $qty);

                    // Restore the menu item's own shop stock (per variant when applicable)
                    $this->shopStock->addStock(
                        $branchId,
                        (int) $product->id,
                        $qty,
                        self::REF_RETURN,
                        (int) $return->id,
                        Str::limit($note, 250, ''),
                        null,
                        null,
                        null,
                        $variantId
                    );

                    // Restore linked recipe / packaging raw materials (filtered by original order type & variant)
                    $this->applyRecipeDelta(
                        $branchId,
                        $product,
                        $qty,
                        $recipeQty,
                        $variantId,
                        $sale->order_type ?? null,
                        true,
                        self::REF_RETURN,
                        (int) $return->id,
                        $note
                    );
                }
            }
        });
    }

    /**
     * Reverse a restaurant sale return's stock restore before the return is edited,
     * cancelled/rejected or reposted. Idempotent: only the currently active restore
     * (newer than the last rollback movement) is reversed.
     */
    public function rollbackForReturn(SaleReturn $return): void
    {
        if (! $return->id || ! $return->sale_id) {
            return;
        }

        $sale = Sale::withoutBranch()->find($return->sale_id);
        if (! $sale || ! $this->isRestaurantSale($sale)) {
            return;
        }

        $branchId = $this->branchIdForSale($sale);

        DB::transaction(function () use ($return, $branchId) {
            if (! $this->hasSaleDeduction($branchId, (int) $return->sale_id)) {
                return;
            }

            if (! $this->hasActiveReturnMovement($branchId, (int) $return->id)) {
                return;
            }

            $return->loadMissing('items');
            $returnLabel = $return->return_invoice ?: ('Return #' . $return->id);

            foreach ($return->items as $item) {
                foreach ($this->stockComponentsForReturnItem($item) as $component) {
                    $productId = (int) $component['product_id'];
                    $qty = (float) $component['qty'];
                    if ($productId <= 0 || $qty <= 0) {
                        continue;
                    }

                    $product = Product::withoutBranch()->find($productId);
                    if (! $product) {
                        continue;
                    }

                    $itemName = Str::limit((string) (($component['name'] ?? '') ?: $product->item_name), 70, '');
                    $note = 'Sale Return Rollback: ' . $itemName . ' x' . $this->formatQty($qty) . ' - ' . $returnLabel;

                    $variantId = isset($component['variant_id']) && $component['variant_id'] ? (int) $component['variant_id'] : null;
                    $recipeQty = (float) ($component['recipe_qty'] ?? $qty);

                    $this->shopStock->deductStock(
                        $branchId,
                        (int) $product->id,
                        $qty,
                        self::REF_RETURN_ROLLBACK,
                        (int) $return->id,
                        Str::limit($note, 250, ''),
                        true,
                        null,
                        null,
                        null,
                        $variantId
                    );

                    $this->applyRecipeDelta(
                        $branchId,
                        $product,
                        $qty,
                        $recipeQty,
                        $variantId,
                        $sale->order_type ?? null,
                        false,
                        self::REF_RETURN_ROLLBACK,
                        (int) $return->id,
                        $note
                    );
                }
            }
        });
    }

    /**
     * Products and quantities that must leave stock for a sale item.
     * Deal lines expand to their bundle products; normal items use their own product.
     */
    private function stockComponentsForItem(SaleItem $item): array
    {
        $dealItems = $item->deal_items;
        if (is_string($dealItems)) {
            $dealItems = json_decode($dealItems, true);
        }

        if (is_array($dealItems) && count($dealItems) > 0) {
            $components = [];
            foreach ($dealItems as $row) {
                $dQty = (float) ($row['qty'] ?? 0);
                $components[] = [
                    'product_id' => (int) ($row['product_id'] ?? 0),
                    'variant_id' => ! empty($row['variant_id']) ? (int) $row['variant_id'] : null,
                    'qty' => $dQty,
                    'recipe_qty' => $dQty,
                    'name' => (string) ($row['name'] ?? ''),
                ];
            }

            return $components;
        }

        if ($item->is_manual || ! $item->product_id) {
            return [];
        }

        $variantId = $item->variant_id ? (int) $item->variant_id : null;
        if (! $variantId && ! empty($item->color)) {
            $rawColor = $item->color;
            $decoded = json_decode($rawColor, true);
            if (! is_array($decoded)) {
                $b64 = base64_decode($rawColor, true);
                if ($b64 !== false) {
                    $decoded = json_decode($b64, true);
                }
            }
            if (is_array($decoded) && ! empty($decoded['variant_id'])) {
                $variantId = (int) $decoded['variant_id'];
            }
        }

        $totalPieces = (float) $item->total_pieces;
        $rawQty = round($totalPieces > 0 ? $totalPieces : (float) $item->qty, 3);
        $multiplier = $this->variantMultiplier($item->color ?? null);
        // When a separate variant_id exists, deduct raw unit count from that variant's own stock;
        // apply multiplier to recipe raw material consumption.
        $directQty = $variantId ? $rawQty : round($rawQty * $multiplier, 3);
        $recipeQty = round($rawQty * $multiplier, 3);

        return [[
            'product_id' => (int) $item->product_id,
            'variant_id' => $variantId,
            'qty' => $directQty,
            'recipe_qty' => $recipeQty,
            'name' => (string) ($item->product_name ?? ''),
        ]];
    }

    /**
     * Products and quantities to restore for a sale return item.
     * Deal returns expand to the deal's bundle products.
     */
    private function stockComponentsForReturnItem(SaleReturnItem $item): array
    {
        $dealItems = $item->deal_items;
        if (is_string($dealItems)) {
            $dealItems = json_decode($dealItems, true);
        }

        if (is_array($dealItems) && count($dealItems) > 0) {
            $components = [];
            foreach ($dealItems as $row) {
                $dQty = (float) ($row['qty'] ?? 0);
                $components[] = [
                    'product_id' => (int) ($row['product_id'] ?? 0),
                    'variant_id' => ! empty($row['variant_id']) ? (int) $row['variant_id'] : null,
                    'qty' => $dQty,
                    'recipe_qty' => $dQty,
                    'name' => (string) ($row['name'] ?? ''),
                ];
            }

            return $components;
        }

        if ($item->is_manual || ! $item->product_id) {
            return [];
        }

        $variantId = ! empty($item->variant_id) ? (int) $item->variant_id : null;
        if (! $variantId && ! empty($item->color)) {
            $rawColor = $item->color;
            $decoded = json_decode($rawColor, true);
            if (! is_array($decoded)) {
                $b64 = base64_decode($rawColor, true);
                if ($b64 !== false) {
                    $decoded = json_decode($b64, true);
                }
            }
            if (is_array($decoded) && ! empty($decoded['variant_id'])) {
                $variantId = (int) $decoded['variant_id'];
            }
        }

        $rawQty = round((float) $item->qty, 3);
        $multiplier = $this->variantMultiplier($item->color ?? null);
        $directQty = $variantId ? $rawQty : round($rawQty * $multiplier, 3);
        $recipeQty = round($rawQty * $multiplier, 3);

        return [[
            'product_id' => (int) $item->product_id,
            'variant_id' => $variantId,
            'qty' => $directQty,
            'recipe_qty' => $recipeQty,
            'name' => (string) ($item->product_name ?? ''),
        ]];
    }

    public function saleItemQuantity(SaleItem $item): float
    {
        $totalPieces = (float) $item->total_pieces;
        $baseQty = $totalPieces > 0 ? $totalPieces : (float) $item->qty;
        $multiplier = $this->variantMultiplier($item->color ?? null);

        return round($baseQty * $multiplier, 3);
    }

    private function variantMultiplier(?string $rawColor): float
    {
        if (empty($rawColor)) {
            return 1.0;
        }

        $decoded = base64_decode($rawColor, true);
        $vData = $decoded !== false ? json_decode($decoded, true) : json_decode($rawColor, true);
        if (! is_array($vData)) {
            $vData = json_decode($rawColor, true);
        }

        if (is_array($vData) && isset($vData['multiplier']) && (float) $vData['multiplier'] > 0) {
            return (float) $vData['multiplier'];
        }

        return 1.0;
    }

    /**
     * Restore all outstanding sale items (quantity already returned is excluded).
     */
    private function restoreSaleItems(Sale $sale, int $branchId, string $refType, string $notePrefix): void
    {
        $sale->loadMissing('items');
        $saleLabel = $sale->invoice_no ?: ('Sale #' . $sale->id);
        $returnedByProduct = $this->returnedQtyByProduct((int) $sale->id);

        foreach ($sale->items as $item) {
            foreach ($this->stockComponentsForItem($item) as $component) {
                $productId = (int) $component['product_id'];
                $variantId = isset($component['variant_id']) && $component['variant_id'] ? (int) $component['variant_id'] : null;
                $qty = (float) $component['qty'];
                if ($productId <= 0 || $qty <= 0) {
                    continue;
                }

                $retKey = $productId . ':' . ($variantId ?? '');
                $alreadyReturned = min($qty, $returnedByProduct[$retKey] ?? ($returnedByProduct[$productId . ':'] ?? 0.0));
                if ($alreadyReturned > 0) {
                    if (isset($returnedByProduct[$retKey])) {
                        $returnedByProduct[$retKey] = max(0.0, $returnedByProduct[$retKey] - $alreadyReturned);
                    } elseif (isset($returnedByProduct[$productId . ':'])) {
                        $returnedByProduct[$productId . ':'] = max(0.0, $returnedByProduct[$productId . ':'] - $alreadyReturned);
                    }
                }

                $qtyToRestore = round($qty - $alreadyReturned, 3);
                if ($qtyToRestore <= 0) {
                    continue;
                }

                $product = Product::withoutBranch()->find($productId);
                if (! $product) {
                    continue;
                }

                $itemName = Str::limit((string) ($component['name'] ?: ($item->product_name ?: $product->item_name)), 70, '');
                $note = $notePrefix . ': ' . $itemName . ' x' . $this->formatQty($qtyToRestore) . ' - ' . $saleLabel;

                // Restore the menu item's own shop stock (per variant when applicable)
                $this->shopStock->addStock(
                    $branchId,
                    (int) $product->id,
                    $qtyToRestore,
                    $refType,
                    (int) $sale->id,
                    Str::limit($note, 250, ''),
                    null,
                    null,
                    null,
                    $variantId
                );

                // Restore linked recipe / packaging raw materials (filtered by original order type & variant)
                $ratio = $qty > 0 ? ($qtyToRestore / $qty) : 1.0;
                $recipeRestoreQty = round(((float) ($component['recipe_qty'] ?? $qty)) * $ratio, 3);
                $this->applyRecipeDelta(
                    $branchId,
                    $product,
                    $qtyToRestore,
                    $recipeRestoreQty,
                    $variantId,
                    $sale->order_type ?? null,
                    true,
                    $refType,
                    (int) $sale->id,
                    $note
                );
            }
        }
    }

    /**
     * Sum of already returned quantities per (product_id, variant_id) for a sale.
     * Includes only valid (not rejected/cancelled) returns and expands deal bundles.
     */
    private function returnedQtyByProduct(int $saleId): array
    {
        $rows = DB::table('sale_return_items as sri')
            ->join('sale_returns as sr', 'sr.id', '=', 'sri.sale_return_id')
            ->where('sr.sale_id', $saleId)
            ->whereRaw("LOWER(COALESCE(sr.status, 'posted')) NOT IN ('rejected', 'cancelled')")
            ->where(function ($q) {
                $q->where('sri.is_manual', 0)->orWhereNull('sri.is_manual');
            })
            ->select('sri.product_id', 'sri.variant_id', 'sri.color', 'sri.qty', 'sri.deal_items', 'sri.deal_id')
            ->get();

        $map = [];
        $add = function (int $productId, ?int $variantId, float $qty) use (&$map): void {
            if ($productId <= 0 || $qty <= 0) {
                return;
            }
            $key = $productId . ':' . ($variantId ?: '');
            $map[$key] = ($map[$key] ?? 0.0) + $qty;
        };

        foreach ($rows as $r) {
            $dealItems = $r->deal_items;
            if (is_string($dealItems)) {
                $dealItems = json_decode($dealItems, true);
            }
            if (is_array($dealItems) && count($dealItems) > 0) {
                foreach ($dealItems as $component) {
                    $add(
                        (int) ($component['product_id'] ?? 0),
                        ! empty($component['variant_id']) ? (int) $component['variant_id'] : null,
                        (float) ($component['qty'] ?? 0)
                    );
                }
                continue;
            }

            $variantId = ! empty($r->variant_id)
                ? (int) $r->variant_id
                : \App\Support\SaleReturnIdentity::variantIdFromColor($r->color ?? null);
            $add((int) ($r->product_id ?? 0), $variantId, (float) $r->qty);
        }

        return $map;
    }

    private function applyRecipeDelta(
        int $branchId,
        Product $menuProduct,
        float $directQty,
        float $multipliedQty,
        ?int $variantId,
        ?string $orderType,
        bool $restore,
        string $refType,
        int $refId,
        string $note
    ): void {
        $recipe = ProductRecipe::withoutBranch()
            ->where('branch_id', $branchId)
            ->where('product_id', $menuProduct->id)
            ->where('is_active', 1)
            ->with('items')
            ->first();

        if (! $recipe || $recipe->items->isEmpty()) {
            return;
        }

        foreach ($recipe->items as $recipeItem) {
            if (! $recipeItem->matchesOrderType($orderType)) {
                continue;
            }
            if (! $recipeItem->matchesVariant($variantId)) {
                continue;
            }

            // Variant-specific rows (e.g. Large Box for Large Pizza) use exact unit count without multiplier.
            // Shared rows (variant_id = NULL, e.g. Cheese/Dough) use the variant's recipe multiplier.
            $effectiveSoldQty = $recipeItem->variant_id ? $directQty : $multipliedQty;
            $rawQty = round((float) $recipeItem->quantity * $effectiveSoldQty, 3);
            if ($rawQty <= 0) {
                continue;
            }

            $rawMaterial = Product::withoutBranch()->find($recipeItem->raw_material_id);
            if (! $rawMaterial) {
                continue;
            }

            $movementNote = Str::limit($note . ' [' . $rawMaterial->item_name . ']', 250, '');

            if ($restore) {
                $this->shopStock->addStock(
                    $branchId,
                    (int) $rawMaterial->id,
                    $rawQty,
                    $refType,
                    $refId,
                    $movementNote
                );
            } else {
                $this->shopStock->deductStock(
                    $branchId,
                    (int) $rawMaterial->id,
                    $rawQty,
                    $refType,
                    $refId,
                    $movementNote
                );
            }
        }
    }

    private function isRecipeProduct(Product $product): bool
    {
        return ($product->product_type ?? Product::TYPE_MENU_DIRECT) === Product::TYPE_MENU_RECIPE;
    }

    private function branchIdForSale(Sale $sale): int
    {
        return (int) ($sale->branch_id ?: BranchHelper::getActiveBranchId());
    }

    /**
     * A sale has an active (not cancelled) deduction when its latest
     * direct/recipe deduction movement is newer than its latest cancel restore.
     */
    private function hasSaleDeduction(int $branchId, int $saleId): bool
    {
        $lastDeductionId = StockMovement::query()
            ->where('branch_id', $branchId)
            ->where('location_type', ShopStockService::LOCATION_TYPE)
            ->where('ref_id', $saleId)
            ->whereIn('ref_type', [self::REF_DIRECT, self::REF_RECIPE])
            ->max('id');

        if (! $lastDeductionId) {
            return false;
        }

        $lastCancelId = StockMovement::query()
            ->where('branch_id', $branchId)
            ->where('location_type', ShopStockService::LOCATION_TYPE)
            ->where('ref_id', $saleId)
            ->where('ref_type', self::REF_CANCEL)
            ->max('id');

        return ! $lastCancelId || (int) $lastDeductionId > (int) $lastCancelId;
    }

    private function hasMovement(int $branchId, string $refType, int $refId): bool
    {
        return StockMovement::query()
            ->where('branch_id', $branchId)
            ->where('location_type', ShopStockService::LOCATION_TYPE)
            ->where('ref_type', $refType)
            ->where('ref_id', $refId)
            ->exists();
    }

    /**
     * Return restore is active when its latest SALE_RETURN movement is newer
     * than the latest SALE_RETURN_ROLLBACK movement for the same return.
     */
    private function hasActiveReturnMovement(int $branchId, int $returnId): bool
    {
        $lastRestoreId = StockMovement::query()
            ->where('branch_id', $branchId)
            ->where('location_type', ShopStockService::LOCATION_TYPE)
            ->where('ref_type', self::REF_RETURN)
            ->where('ref_id', $returnId)
            ->max('id');

        if (! $lastRestoreId) {
            return false;
        }

        $lastRollbackId = StockMovement::query()
            ->where('branch_id', $branchId)
            ->where('location_type', ShopStockService::LOCATION_TYPE)
            ->where('ref_type', self::REF_RETURN_ROLLBACK)
            ->where('ref_id', $returnId)
            ->max('id');

        return ! $lastRollbackId || (int) $lastRestoreId > (int) $lastRollbackId;
    }

    private function formatQty(float $qty): string
    {
        return rtrim(rtrim(number_format($qty, 3, '.', ''), '0'), '.') ?: '0';
    }
}

