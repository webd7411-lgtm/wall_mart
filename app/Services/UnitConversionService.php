<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Unit;
use Illuminate\Support\Facades\Schema;

class UnitConversionService
{
    public function baseUnitLabel(Product $product): string
    {
        $label = trim((string) ($product->unit_label ?? ''));
        if ($label !== '') {
            return $label;
        }

        if ($product->relationLoaded('unit') ? $product->unit : $product->unit()->first()) {
            $u = $product->unit;
            $uLabel = trim((string) ($u->short_name ?? $u->name ?? ''));
            if ($uLabel !== '') {
                return $uLabel;
            }
        }

        return 'pcs';
    }

    /**
     * All selectable units for a product, where:
     * base_qty = entered_qty * factor
     *
     * @return array<int, array{label:string, factor:float, is_base:bool}>
     */
    public function availableUnits(Product $product): array
    {
        $units = [];
        $seen = [];

        $add = function (string $label, float $factor, bool $isBase = false) use (&$units, &$seen): void {
            $clean = trim($label);
            if ($clean === '' || $factor <= 0) {
                return;
            }
            $key = strtolower($clean);
            if (isset($seen[$key])) {
                return;
            }
            $seen[$key] = true;
            $units[] = [
                'label'   => $clean,
                'factor'  => (float) $factor,
                'is_base' => $isBase,
            ];
        };

        $baseLabel = $this->baseUnitLabel($product);
        $add($baseLabel, 1.0, true);

        if (! empty($product->sub_unit_label) && (float) ($product->sub_unit_conversion ?? 0) > 0) {
            $add((string) $product->sub_unit_label, (float) $product->sub_unit_conversion, false);
        }

        $norm = strtolower($baseLabel);
        if (in_array($norm, ['kg', 'kgs', 'kilogram', 'kilograms'], true)) {
            $add('gm', 0.001, false);
        } elseif (in_array($norm, ['g', 'gm', 'gms', 'gram', 'grams'], true)) {
            $add('kg', 1000.0, false);
        } elseif (in_array($norm, ['l', 'ltr', 'ltrs', 'liter', 'liters', 'litre', 'litres'], true)) {
            $add('ml', 0.001, false);
        } elseif (in_array($norm, ['ml', 'milliliter', 'milliliters', 'millilitre', 'millilitres'], true)) {
            $add('L', 1000.0, false);
        } elseif (in_array($norm, ['pc', 'pcs', 'piece', 'pieces'], true)) {
            $add('dozen', 12.0, false);
        } elseif (in_array($norm, ['dz', 'dozen'], true)) {
            $add('pcs', round(1 / 12, 6), false);
        }

        if (Schema::hasTable('units') && Schema::hasColumn('units', 'base_unit_id')) {
            $baseUnitId = $product->unit_id;
            if (! $baseUnitId) {
                $matched = Unit::whereRaw('LOWER(TRIM(COALESCE(short_name, ""))) = ?', [$norm])
                    ->orWhereRaw('LOWER(TRIM(name)) = ?', [$norm])
                    ->first();
                $baseUnitId = $matched?->id;
            }

            if ($baseUnitId) {
                $children = Unit::where('base_unit_id', $baseUnitId)
                    ->where('conversion_factor', '>', 0)
                    ->get();

                foreach ($children as $child) {
                    $childLabel = trim((string) ($child->short_name ?: $child->name));
                    $add($childLabel, (float) $child->conversion_factor, false);
                }
            }
        }

        return $units;
    }

    /**
     * Only the units configured while creating/editing the product:
     * its base stock unit and (if enabled) its secondary/bulk unit.
     *
     * @return array<int, array{label:string, factor:float, is_base:bool}>
     */
    public function configuredUnits(Product $product): array
    {
        $units = [];
        $seen = [];

        $add = function (string $label, float $factor, bool $isBase = false) use (&$units, &$seen): void {
            $clean = trim($label);
            if ($clean === '' || $factor <= 0) {
                return;
            }
            $key = strtolower($clean);
            if (isset($seen[$key])) {
                return;
            }
            $seen[$key] = true;
            $units[] = [
                'label'   => $clean,
                'factor'  => (float) $factor,
                'is_base' => $isBase,
            ];
        };

        $add($this->baseUnitLabel($product), 1.0, true);

        $subLabel = trim((string) ($product->sub_unit_label ?? ''));
        $subConversion = (float) ($product->sub_unit_conversion ?? 0);
        if ($subLabel !== '' && $subConversion > 0) {
            $add($subLabel, $subConversion, false);
        }

        return $units;
    }

    public function factorFor(Product $product, ?string $selectedUnit): float
    {
        $clean = trim((string) $selectedUnit);
        if ($clean === '') {
            return 1.0;
        }

        $target = strtolower($clean);
        foreach ($this->availableUnits($product) as $u) {
            if (strtolower($u['label']) === $target) {
                return (float) $u['factor'];
            }
        }

        return 1.0;
    }

    public function toBaseQuantity(Product $product, float $qty, ?string $selectedUnit): float
    {
        $base = $qty * $this->factorFor($product, $selectedUnit);
        $rounded = round($base, 3);
        if ($base > 0 && $rounded <= 0) {
            return round($base, 4);
        }

        return $rounded;
    }

    public function conversionNote(Product $product, float $inputQty, ?string $selectedUnit, float $baseQty): string
    {
        $clean = trim((string) $selectedUnit);
        $baseLabel = $this->baseUnitLabel($product);
        if ($clean === '' || strtolower($clean) === strtolower($baseLabel)) {
            return '';
        }

        $inFmt = rtrim(rtrim(number_format($inputQty, 3, '.', ''), '0'), '.');
        $baseFmt = rtrim(rtrim(number_format($baseQty, 3, '.', ''), '0'), '.');

        return "[{$inFmt} {$clean} = {$baseFmt} {$baseLabel}]";
    }

    public function unitsJsonForProduct(Product $product): string
    {
        return (string) json_encode($this->availableUnits($product));
    }
}
