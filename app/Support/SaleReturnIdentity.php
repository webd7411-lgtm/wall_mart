<?php

namespace App\Support;

/**
 * Shared sale/return line identity helpers used by returns, POS exchange and stock restore.
 * Keys: DEAL_<deal_id>, MANUAL_<lowercase name>, <product_id>_<raw color>.
 */
class SaleReturnIdentity
{
    public static function saleItemKey($item): string
    {
        $dealId = (int) ($item->deal_id ?? 0);
        $dealItems = $item->deal_items ?? null;
        if (is_string($dealItems)) {
            $decoded = json_decode($dealItems, true);
            $dealItems = is_array($decoded) ? $decoded : [];
        }
        $isEmptyProduct = empty($item->product_id);

        if ($dealId > 0 || (! empty($dealItems) && is_array($dealItems) && $isEmptyProduct)) {
            return 'DEAL_' . $dealId;
        }

        if (! empty($item->is_manual)) {
            return 'MANUAL_' . strtolower(trim((string) ($item->product_name ?? '')));
        }

        return ((int) $item->product_id) . '_' . (string) ($item->color ?? '');
    }

    public static function returnItemKey($item): string
    {
        $dealId = (int) ($item->deal_id ?? 0);
        $dealItems = $item->deal_items ?? null;
        if (is_string($dealItems)) {
            $decoded = json_decode($dealItems, true);
            $dealItems = is_array($decoded) ? $decoded : [];
        }
        if ($dealId > 0 || (! empty($dealItems) && is_array($dealItems) && empty($item->product_id))) {
            return 'DEAL_' . $dealId;
        }

        if (! empty($item->is_manual)) {
            return 'MANUAL_' . strtolower(trim((string) ($item->product_name ?? '')));
        }

        return ((int) $item->product_id) . '_' . (string) ($item->color ?? '');
    }

    public static function requestKey(int $dealId, bool $isManual, ?string $manualName, $productId, ?string $color): string
    {
        if ($dealId > 0) {
            return 'DEAL_' . $dealId;
        }
        if ($isManual) {
            return 'MANUAL_' . strtolower(trim((string) $manualName));
        }

        return ((int) $productId) . '_' . (string) ($color ?? '');
    }

    public static function decodeVariant(?string $rawColor): array
    {
        if (empty($rawColor)) {
            return [];
        }
        $decoded = base64_decode($rawColor, true);
        if ($decoded !== false) {
            $json = json_decode($decoded, true);
            if (is_array($json)) {
                return $json;
            }
        }
        $json = json_decode($rawColor, true);
        return is_array($json) ? $json : [];
    }

    public static function variantIdFromColor(?string $rawColor): ?int
    {
        $variant = self::decodeVariant($rawColor);
        return ! empty($variant['variant_id']) ? (int) $variant['variant_id'] : null;
    }

    public static function convFactorFromColor(?string $rawColor): float
    {
        $variant = self::decodeVariant($rawColor);
        $factor = (float) ($variant['conv_factor'] ?? 0);
        return $factor > 0 ? $factor : 1.0;
    }
}
