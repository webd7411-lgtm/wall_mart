<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductDepartment;
use App\Models\StockMovement;
use App\Models\Subcategory;
use App\Models\WarehouseStock;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;

class ProductImportExportController extends Controller
{
    // ──────────────────────────────────────────────────────────
    //  TEMPLATE  –  blank CSV with correct headers and example variants
    // ──────────────────────────────────────────────────────────
    public function template()
    {
        $headers = $this->csvHeaders();

        $callback = function () use ($headers) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);

            $baseProductA = [
                'Item Code' => 'ITEM-0001',
                'Product Name' => 'T-Shirt V-Neck',
                'Category' => 'Clothing',
                'Department' => 'Apparel',
                'Sub Category' => 'Shirts',
                'Brand' => 'Nike',
                'Product Type' => 'menu_direct',
                'Size Mode' => 'by_pieces',
                'Unit Label' => 'pcs',
                'Sub Unit Label' => '',
                'Sub Unit Conversion' => '',
                'Pieces Per Box' => '1',
                'Weight Per Piece (g)' => '0',
                'Height' => '0',
                'Width' => '0',
                'Sale Discount %' => '0',
                'Purchase Discount %' => '0',
                'Alert Quantity' => '5',
                'Alert Carton Quantity' => '',
                'Sort Order' => '1',
                'Is Active' => '1',
                'Is Web Visible' => '1',
                'Show On Homepage' => '0',
                'Auto Hide Out Of Stock' => '0',
                'Promo Tag' => 'New',
                'Web Sale Price' => '1600',
                'Wholesale Price' => '1400',
                'Meta Title' => 'T-Shirt V-Neck',
                'Meta Description' => '',
                'Model' => 'TS-VN',
                'HS Code' => '6109',
                'Product Barcode' => '876543210001',
                'Product Image' => '',
                'Flavours' => 'Gift Wrap:50; Custom Print:100',
            ];

            // Row 1: Product A – Variant 1 (by_pieces, base row)
            fputcsv($handle, $this->csvRow(array_merge($baseProductA, [
                'Variant Name' => 'T-Shirt V-Neck',
                'Variant Size' => 'S',
                'Variant Color' => 'Red',
                'Variant Unit' => 'Pcs',
                'Variant Conv Factor' => '1',
                'Variant Piece Wt (g)' => '0',
                'Variant Sale Price' => '1500',
                'Variant Wholesale' => '1400',
                'Variant Purch Price' => '1000',
                'Variant Alert' => '0',
                'Variant Barcode' => '876543210001',
                'Variant Is Base' => '1',
                'Variant Stock' => '50',
            ]), $headers));

            // Row 2: Product A – Variant 2 (child variant)
            fputcsv($handle, $this->csvRow(array_merge($baseProductA, [
                'Variant Name' => 'T-Shirt V-Neck',
                'Variant Size' => 'L',
                'Variant Color' => 'Blue',
                'Variant Unit' => 'Pcs',
                'Variant Conv Factor' => '1',
                'Variant Piece Wt (g)' => '0',
                'Variant Sale Price' => '1600',
                'Variant Wholesale' => '1500',
                'Variant Purch Price' => '1000',
                'Variant Alert' => '0',
                'Variant Barcode' => '876543210002',
                'Variant Is Base' => '0',
                'Variant Stock' => '30',
            ]), $headers));

            $baseProductB = [
                'Item Code' => 'ITEM-0002',
                'Product Name' => 'Steel Wire',
                'Category' => 'Hardware',
                'Department' => 'Electrical',
                'Sub Category' => 'Wires',
                'Brand' => 'General',
                'Product Type' => 'menu_direct',
                'Size Mode' => 'by_kg',
                'Unit Label' => 'kg',
                'Sub Unit Label' => 'gm',
                'Sub Unit Conversion' => '1000',
                'Pieces Per Box' => '1',
                'Weight Per Piece (g)' => '0',
                'Height' => '0',
                'Width' => '0',
                'Sale Discount %' => '0',
                'Purchase Discount %' => '0',
                'Alert Quantity' => '',
                'Alert Carton Quantity' => '',
                'Sort Order' => '',
                'Is Active' => '1',
                'Is Web Visible' => '0',
                'Show On Homepage' => '0',
                'Auto Hide Out Of Stock' => '0',
                'Promo Tag' => '',
                'Web Sale Price' => '',
                'Wholesale Price' => '950',
                'Meta Title' => '',
                'Meta Description' => '',
                'Model' => '',
                'HS Code' => '',
                'Product Barcode' => '876543210003',
                'Product Image' => '',
                'Flavours' => '',
            ];

            // Row 3: Kg Product – base variant (1 Kg unit)
            fputcsv($handle, $this->csvRow(array_merge($baseProductB, [
                'Variant Name' => 'Steel Wire',
                'Variant Size' => '-',
                'Variant Color' => '-',
                'Variant Unit' => 'Kg',
                'Variant Conv Factor' => '1',
                'Variant Piece Wt (g)' => '1000',
                'Variant Sale Price' => '1000',
                'Variant Wholesale' => '950',
                'Variant Purch Price' => '700',
                'Variant Alert' => '0',
                'Variant Barcode' => '876543210003',
                'Variant Is Base' => '1',
                'Variant Stock' => '10',
            ]), $headers));

            // Row 4: Kg Product – child Pcs variant (500g = 0.5 Kg)
            fputcsv($handle, $this->csvRow(array_merge($baseProductB, [
                'Variant Name' => 'Steel Wire 500g Roll',
                'Variant Size' => '-',
                'Variant Color' => '-',
                'Variant Unit' => 'Pcs',
                'Variant Conv Factor' => '0.5',
                'Variant Piece Wt (g)' => '500',
                'Variant Sale Price' => '500',
                'Variant Wholesale' => '470',
                'Variant Purch Price' => '350',
                'Variant Alert' => '5',
                'Variant Barcode' => '876543210004',
                'Variant Is Base' => '0',
                'Variant Stock' => '20',
            ]), $headers));

            fclose($handle);
        };

        return response()->stream($callback, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="products_template.csv"',
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ]);
    }

    // ──────────────────────────────────────────────────────────
    //  EXPORT  –  all products as CSV (Splitting Variants)
    // ──────────────────────────────────────────────────────────
    public function export(Request $request)
    {
        $query = Product::with([
            'category_relation',
            'sub_category_relation',
            'brand',
            'department',
            'unit',
        ])->orderBy('id');

        // Basic filtering
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->filled('brand_id')) {
            $query->where('brand_id', $request->brand_id);
        }
        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active' ? 1 : 0);
        }

        $products = $query->get();
        $headers = $this->csvHeaders();
        $productIds = $products->pluck('id')->all();
        $isRestaurant = \App\Helpers\BranchHelper::isRestaurantBranch();
        $branchId = \App\Helpers\BranchHelper::getActiveBranchId();

        // Flavours grouped by product
        $flavoursByProduct = [];
        if (!empty($productIds) && Schema::hasTable('product_flavours')) {
            $flavourRows = DB::table('product_flavours')
                ->whereIn('product_id', $productIds)
                ->orderBy('id')
                ->get(['product_id', 'name', 'extra_price']);
            foreach ($flavourRows as $flavourRow) {
                $flavoursByProduct[$flavourRow->product_id][] = [
                    'name' => $flavourRow->name,
                    'extra_price' => $flavourRow->extra_price,
                ];
            }
        }

        // Stock sources (warehouse for mart, shop_stocks for restaurant)
        $warehouseStocks = !empty($productIds)
            ? WarehouseStock::whereIn('product_id', $productIds)->get()->keyBy('product_id')
            : collect();
        $shopStockByProduct = [];
        $shopStockByVariant = [];
        $variantModelsByProduct = [];
        if ($isRestaurant && !empty($productIds)) {
            $shopRows = \App\Models\ShopStock::withoutBranch()
                ->where('branch_id', $branchId)
                ->whereIn('product_id', $productIds)
                ->get(['product_id', 'variant_id', 'quantity']);
            foreach ($shopRows as $shopRow) {
                $shopStockByProduct[$shopRow->product_id] = ($shopStockByProduct[$shopRow->product_id] ?? 0) + (float) $shopRow->quantity;
                if ($shopRow->variant_id !== null) {
                    $shopStockByVariant[$shopRow->product_id][(int) $shopRow->variant_id] =
                        ($shopStockByVariant[$shopRow->product_id][(int) $shopRow->variant_id] ?? 0) + (float) $shopRow->quantity;
                }
            }
            foreach (\App\Models\ProductVariant::whereIn('product_id', $productIds)->get() as $pv) {
                $variantModelsByProduct[$pv->product_id][] = $pv;
            }
        }

        $formatStock = function ($value): string {
            $num = (float) $value;
            return rtrim(rtrim(number_format($num, 3, '.', ''), '0'), '.') ?: '0';
        };

        $callback = function () use ($products, $headers, $flavoursByProduct, $warehouseStocks, $shopStockByProduct, $shopStockByVariant, $variantModelsByProduct, $isRestaurant, $formatStock) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);

            foreach ($products as $p) {
                $sizeMode = $p->size_mode ?? 'by_pieces';
                $pcsPerBox = $p->pieces_per_box > 0 ? $p->pieces_per_box : 1;

                $base = [
                    'Item Code' => $p->item_code,
                    'Product Name' => $p->item_name,
                    'Category' => $p->category_relation->name ?? '',
                    'Department' => $p->department->name ?? '',
                    'Sub Category' => $p->sub_category_relation->name ?? '',
                    'Brand' => $p->brand->name ?? '',
                    'Product Type' => $p->product_type ?? '',
                    'Size Mode' => $sizeMode,
                    'Unit Label' => $p->unit_label ?: ($p->unit->short_name ?? ''),
                    'Sub Unit Label' => $p->sub_unit_label ?? '',
                    'Sub Unit Conversion' => $p->sub_unit_conversion ?? '',
                    'Pieces Per Box' => $pcsPerBox,
                    'Weight Per Piece (g)' => $p->weight_per_piece ?? 0,
                    'Height' => $p->height ?? 0,
                    'Width' => $p->width ?? 0,
                    'Sale Discount %' => $p->sale_discount_percent ?? 0,
                    'Purchase Discount %' => $p->purchase_discount_percent ?? 0,
                    'Alert Quantity' => $p->alert_quantity ?? '',
                    'Alert Carton Quantity' => $p->alert_carton_quantity ?? '',
                    'Sort Order' => $p->sort_order ?? '',
                    'Is Active' => $p->is_active ? 1 : 0,
                    'Is Web Visible' => $p->is_web_visible ? 1 : 0,
                    'Show On Homepage' => $p->show_on_homepage ? 1 : 0,
                    'Auto Hide Out Of Stock' => $p->auto_hide_out_of_stock ? 1 : 0,
                    'Promo Tag' => $p->promo_tag ?? '',
                    'Web Sale Price' => $p->web_sale_price ?? '',
                    'Wholesale Price' => $p->wholesale_price ?? 0,
                    'Meta Title' => $p->meta_title ?? '',
                    'Meta Description' => $p->meta_description ?? '',
                    'Model' => $p->model ?? '',
                    'HS Code' => $p->hs_code ?? '',
                    'Product Barcode' => $p->barcode_path ?? '',
                    'Product Image' => $p->image ?? '',
                    'Flavours' => $this->formatFlavoursForExport($flavoursByProduct[$p->id] ?? []),
                ];

                $variants = [];
                if (!empty($p->color)) {
                    $parsed = is_string($p->color) ? json_decode($p->color, true) : $p->color;
                    if (is_array($parsed)) {
                        foreach ($parsed as $entry) {
                            if (is_array($entry) && !empty($entry)) {
                                $variants[] = $entry;
                            }
                        }
                    }
                }

                // Fallback to single variant row if no variants defined
                if (empty($variants)) {
                    if ($isRestaurant) {
                        $stockPieces = $shopStockByProduct[$p->id] ?? 0;
                    } else {
                        $ws = $warehouseStocks[$p->id] ?? null;
                        $stockPieces = $ws ? $ws->total_pieces : 0;
                    }

                    $vUnit = $p->unit_label ?: ($sizeMode === 'by_kg' ? 'Kg' : ($sizeMode === 'by_gm' ? 'Gm' : 'Pcs'));
                    $variantRow = array_merge($base, [
                        'Variant Name' => $p->item_name,
                        'Variant Size' => '-',
                        'Variant Color' => '-',
                        'Variant Unit' => $vUnit,
                        'Variant Conv Factor' => '1',
                        'Variant Piece Wt (g)' => strtolower($vUnit) === 'kg' ? '1000' : '0',
                        'Variant Sale Price' => round($p->sale_price_per_piece ?? 0, 2),
                        'Variant Wholesale' => round($p->wholesale_price ?? 0, 2),
                        'Variant Purch Price' => round($p->purchase_price_per_piece ?? 0, 2),
                        'Variant Alert' => $p->alert_quantity ?? 0,
                        'Variant Barcode' => $p->barcode_path,
                        'Variant Is Base' => '1',
                        'Variant Stock' => $formatStock($stockPieces),
                    ]);
                    fputcsv($handle, $this->csvRow($variantRow, $headers));
                    continue;
                }

                foreach ($variants as $idx => $v) {
                    $vSize = trim((string) ($v['size'] ?? '-'));
                    if ($vSize === '') {
                        $vSize = '-';
                    }
                    $vColor = trim((string) ($v['color'] ?? '-'));
                    if ($vColor === '') {
                        $vColor = '-';
                    }

                    $vName = trim((string) ($v['name'] ?? ''));
                    if ($vName === '') {
                        $vName = ($vSize !== '-' ? $vSize : $p->item_name);
                    }

                    $vUnit = $v['unit'] ?? ($p->unit_label ?: ($sizeMode === 'by_kg' ? 'Kg' : ($sizeMode === 'by_gm' ? 'Gm' : 'Pcs')));
                    $vFactor = $v['conv_factor'] ?? $v['multiplier'] ?? 1;
                    if ((float) $vFactor <= 0) {
                        $vFactor = 1;
                    }
                    $vWeight = $v['weight_per_piece'] ?? (strtolower((string) $vUnit) === 'kg' ? 1000 : 0);
                    $vIsBase = array_key_exists('is_base_variant', $v)
                        ? (int) $v['is_base_variant']
                        : ($idx === 0 ? 1 : 0);
                    $vAlert = $v['alert'] ?? 0;

                    // Resolve live stock for restaurant variants from shop_stocks
                    $vStock = $v['stock'] ?? null;
                    if ($isRestaurant) {
                        $matchedModel = null;
                        foreach (($variantModelsByProduct[$p->id] ?? []) as $pv) {
                            $pvName = trim((string) $pv->name);
                            if (strcasecmp($pvName, $vName) === 0
                                || ($vSize !== '-' && strcasecmp($pvName, $vSize) === 0)
                                || strcasecmp($pvName, trim((string) $p->item_name . ' ' . $vSize)) === 0) {
                                $matchedModel = $pv;
                                break;
                            }
                        }
                        if ($matchedModel) {
                            $vStock = $shopStockByVariant[$p->id][(int) $matchedModel->id] ?? 0;
                        }
                        if ($vStock === null) {
                            $vStock = 0;
                        }
                    }
                    if ($vStock === null) {
                        $vStock = 0;
                    }

                    $variantRow = array_merge($base, [
                        'Variant Name' => $vName,
                        'Variant Size' => $vSize,
                        'Variant Color' => $vColor,
                        'Variant Unit' => $vUnit,
                        'Variant Conv Factor' => $vFactor,
                        'Variant Piece Wt (g)' => $vWeight,
                        'Variant Sale Price' => round($v['sale_price'] ?? $v['price'] ?? $p->sale_price_per_piece ?? 0, 2),
                        'Variant Wholesale' => round($v['wholesale_price'] ?? $p->wholesale_price ?? 0, 2),
                        'Variant Purch Price' => round($v['purch_price'] ?? $v['purchase_price'] ?? $p->purchase_price_per_piece ?? 0, 2),
                        'Variant Alert' => $vAlert,
                        'Variant Barcode' => $v['barcode'] ?? '',
                        'Variant Is Base' => $vIsBase,
                        'Variant Stock' => $formatStock($vStock),
                    ]);
                    fputcsv($handle, $this->csvRow($variantRow, $headers));
                }
            }
            fclose($handle);
        };

        $filename = 'products_export_' . now()->format('Y-m-d_H-i') . '.csv';

        return response()->stream($callback, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ]);
    }

    // ──────────────────────────────────────────────────────────
    //  IMPORT STEP 1: VALIDATE & PREVIEW
    // ──────────────────────────────────────────────────────────
    public function importValidate(Request $request)
    {
        if (!$request->hasFile('csv_file') && $request->hasFile('file')) {
            $request->files->set('csv_file', $request->file('file'));
        }
        if (!$request->filled('import_mode')) {
            $request->merge(['import_mode' => 'create']);
        }

        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:5120',
            'import_mode' => 'required|in:create,update_only',
        ]);

        $mode = $request->input('import_mode', 'create');
        $autoCreate = $request->boolean('auto_create');
        
        $file = $request->file('csv_file');
        $handle = fopen($file->getRealPath(), 'r');

        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") rewind($handle);

        $headerRow = null;
        while (($line = fgetcsv($handle)) !== false) {
            $nonEmpty = array_filter($line, function ($v) {
                return trim((string) $v) !== '';
            });
            if (!empty($nonEmpty)) {
                $headerRow = $line;
                break;
            }
        }
        if (!$headerRow) {
            fclose($handle);
            return redirect()->back()->with('error', 'CSV file is empty or invalid.');
        }

        $headerMap = [];
        foreach ($headerRow as $i => $col) {
            $cleanCol = preg_replace('/^\xEF\xBB\xBF/', '', (string) $col);
            $headerMap[strtolower(trim($cleanCol))] = $i;
        }
        
        // Mapping accepted header names (Product Reference is optional now)
        $requiredCols = [
            'product_name'    => ['product name', 'product_name', 'item_name', 'item_name (*)'],
            'variant_name'    => ['variant name', 'variant_name', 'item_name (*)'],
            'sale_price'      => ['variant sale price', 'sale_price', 'variant_sale_price_per_piece', 'sale_price_per_piece'],
            'wholesale_price' => ['variant wholesale', 'variant wholesale price', 'wholesale_price'],
            'purch_price'     => ['variant purch price', 'variant purchase price', 'purchase_price', 'variant_purchase_price_per_piece', 'purchase_price_per_piece'],
        ];

        $matchedHeaders = [];
        foreach ($requiredCols as $key => $possibleNames) {
            $found = false;
            foreach ($possibleNames as $pName) {
                if (isset($headerMap[$pName])) {
                    $matchedHeaders[$key] = $headerMap[$pName];
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                return redirect()->back()->with('error', "Required column matching '{$possibleNames[0]}' not found. Please use the downloaded template.");
            }
        }

        $get = function (array $row, $possibleNames, $default = '') use ($headerMap) {
            if (!is_array($possibleNames)) $possibleNames = [$possibleNames];
            foreach ($possibleNames as $pName) {
                $key = strtolower(trim($pName));
                if (isset($headerMap[$key]) && isset($row[$headerMap[$key]])) {
                    return trim($row[$headerMap[$key]]);
                }
            }
            return $default;
        };

        // Returns null when the CSV header is absent, or the trimmed cell value when present.
        $getNullable = function (array $row, $possibleNames) use ($headerMap) {
            if (!is_array($possibleNames)) $possibleNames = [$possibleNames];
            foreach ($possibleNames as $pName) {
                $key = strtolower(trim($pName));
                if (array_key_exists($key, $headerMap) && array_key_exists($headerMap[$key], $row)) {
                    return trim((string) $row[$headerMap[$key]]);
                }
            }
            return null;
        };

        $toNullableFloat = function ($value) {
            if ($value === null || trim((string) $value) === '') {
                return null;
            }
            return is_numeric($value) ? (float) $value : null;
        };

        $toNullableInt = function ($value) {
            if ($value === null || trim((string) $value) === '') {
                return null;
            }
            return is_numeric($value) ? (int) $value : null;
        };

        $toNullableBool = function ($value) {
            if ($value === null || trim((string) $value) === '') {
                return null;
            }
            $normalized = strtolower(trim((string) $value));
            return in_array($normalized, ['1', 'true', 'yes', 'y', 'on', 'active'], true) ? 1 : 0;
        };

        $isRestaurant = \App\Helpers\BranchHelper::isRestaurantBranch();

        $categories = [];
        foreach (Category::pluck('id', 'name') as $name => $id) {
            $categories[strtolower(trim((string) $name))] = $id;
        }
        $subCategories = [];
        foreach (Subcategory::pluck('id', 'name') as $name => $id) {
            $subCategories[strtolower(trim((string) $name))] = $id;
        }
        $brands = [];
        foreach (Brand::pluck('id', 'name') as $name => $id) {
            $brands[strtolower(trim((string) $name))] = $id;
        }
        $departments = [];
        foreach (ProductDepartment::pluck('id', 'name') as $name => $id) {
            $departments[strtolower(trim((string) $name))] = $id;
        }
        
        $productsByRef = [];
        $errors = [];
        $rowNum = 1;
        $barcodesSeen = [];
        
        // For preview tracking
        $masterDataToCreate = [
            'categories' => [],
            'subcategories' => [],
            'brands' => [],
            'departments' => [],
        ];

        $queueMasterName = function (array &$list, string $name): void {
            foreach ($list as $existingName) {
                if (strcasecmp((string) $existingName, $name) === 0) {
                    return;
                }
            }
            $list[] = $name;
        };

        while (($row = fgetcsv($handle)) !== false) {
            $rowNum++;
            if (empty(array_filter($row))) continue;

            $prodRef = $get($row, ['item code', 'item_code', 'product reference', 'product_reference', 'id']);
            $prodName = $get($row, $requiredCols['product_name']);
            
            if (empty($prodRef)) {
                $prodRef = 'AUTO_GEN_' . $rowNum;
            }
            
            if (empty($prodName)) {
                $errors[] = ["row" => $rowNum, "msg" => "Product Name is required."];
                continue;
            }

            $catName = $get($row, ['category', 'category name']);
            $deptName = $get($row, ['department', 'department name', 'product department', 'dept']);
            $subCatName = $get($row, ['sub_category', 'sub category', 'subcategory', 'sub category name']);
            $brandName = $get($row, ['brand', 'brand name']);
            if ($deptName === '' && $isRestaurant) {
                // Restaurant menus are grouped by department on POS. When a CSV has no Department
                // column/value, use Category as the department and auto-create it.
                $deptName = $catName;
            }
            $vBarcode = $get($row, ['variant barcode', 'barcode']);
            
            if (!empty($vBarcode)) {
                if (isset($barcodesSeen[$vBarcode])) {
                    $errors[] = ["row" => $rowNum, "msg" => "Duplicate barcode '$vBarcode' found in CSV (Row ".$barcodesSeen[$vBarcode].")."];
                }
                $barcodesSeen[$vBarcode] = $rowNum;
            }
            
            // Check master data
            $catKey = strtolower($catName);
            if ($catName !== '' && !isset($categories[$catKey])) {
                if ($autoCreate) {
                    $queueMasterName($masterDataToCreate['categories'], $catName);
                } else {
                    $errors[] = ["row" => $rowNum, "msg" => "Category '$catName' does not exist."];
                }
            }

            $deptKey = strtolower($deptName);
            if ($deptName !== '' && !isset($departments[$deptKey])) {
                if ($autoCreate) {
                    $queueMasterName($masterDataToCreate['departments'], $deptName);
                } else {
                    $errors[] = ["row" => $rowNum, "msg" => "Department '$deptName' does not exist."];
                }
            }

            $subCatKey = strtolower($subCatName);
            if ($subCatName !== '' && !isset($subCategories[$subCatKey])) {
                if ($autoCreate) {
                    $exists = false;
                    foreach ($masterDataToCreate['subcategories'] as $subEntry) {
                        $existingName = is_array($subEntry) ? ($subEntry['name'] ?? '') : (string) $subEntry;
                        if (strcasecmp($existingName, $subCatName) === 0) {
                            $exists = true;
                            break;
                        }
                    }
                    if (!$exists) {
                        $masterDataToCreate['subcategories'][] = [
                            'name' => $subCatName,
                            'category' => $catName,
                        ];
                    }
                } else {
                    $errors[] = ["row" => $rowNum, "msg" => "Sub Category '$subCatName' does not exist."];
                }
            }
            
            $brandKey = strtolower($brandName);
            if ($brandName !== '' && !isset($brands[$brandKey])) {
                if ($autoCreate) {
                    $queueMasterName($masterDataToCreate['brands'], $brandName);
                } else {
                    $errors[] = ["row" => $rowNum, "msg" => "Brand '$brandName' does not exist."];
                }
            }

            $flavoursRaw = $getNullable($row, ['flavours', 'flavors', 'flavour', 'flavour list', 'flavor list']);
            $rowFlavours = $flavoursRaw === null ? null : $this->parseFlavourCell($flavoursRaw);

            if (!isset($productsByRef[$prodRef])) {
                $rawSizeMode = strtolower(trim($get($row, ['size mode', 'size_mode', 'mode'], 'by_pieces')));
                $sizeMode = 'by_pieces';
                if (in_array($rawSizeMode, ['by_kg', 'kg', 'kgs', 'kilogram', 'kilograms'])) {
                    $sizeMode = 'by_kg';
                } elseif (in_array($rawSizeMode, ['by_gm', 'gm', 'g', 'gram', 'grams'])) {
                    $sizeMode = 'by_gm';
                } elseif (in_array($rawSizeMode, ['by_cartons', 'carton', 'cartons'])) {
                    $sizeMode = 'by_cartons';
                } elseif (in_array($rawSizeMode, ['by_feet', 'ft', 'feet'])) {
                    $sizeMode = 'by_feet';
                } elseif (in_array($rawSizeMode, ['by_meter', 'meter', 'mtr'])) {
                    $sizeMode = 'by_meter';
                }

                $productsByRef[$prodRef] = [
                    'ref' => $prodRef,
                    'name' => $prodName,
                    'category' => $catName,
                    'department' => $deptName,
                    'sub_category' => $subCatName,
                    'brand' => $brandName,
                    'product_type' => $this->normalizeProductTypeValue($getNullable($row, ['product type', 'product_type', 'type'])),
                    'size_mode' => $sizeMode,
                    'unit_label' => $getNullable($row, ['unit label', 'unit_label', 'base unit']),
                    'sub_unit_label' => $getNullable($row, ['sub unit label', 'sub_unit_label', 'secondary unit', 'bulk unit']),
                    'sub_unit_conversion' => $toNullableFloat($getNullable($row, ['sub unit conversion', 'sub_unit_conversion'])),
                    'pcs_per_carton' => max(1, (int)$get($row, ['pcs per box', 'pieces per box', 'pcs_per_carton', 'pcs_per_box'], 1)),
                    'weight_per_piece' => $toNullableFloat($getNullable($row, ['weight per piece (g)', 'weight per piece', 'weight_per_piece'])),
                    'height' => $toNullableFloat($getNullable($row, ['height'])),
                    'width' => $toNullableFloat($getNullable($row, ['width'])),
                    'sale_discount' => max(0, (float)$get($row, ['sale discount %', 'sale_discount_%'], 0)),
                    'purch_discount' => max(0, (float)$get($row, ['purchase discount %', 'purchase_discount_%'], 0)),
                    'alert_quantity' => $toNullableFloat($getNullable($row, ['alert quantity', 'alert_quantity', 'product alert quantity'])),
                    'alert_carton_quantity' => $toNullableInt($getNullable($row, ['alert carton quantity', 'alert_carton_quantity'])),
                    'sort_order' => $toNullableInt($getNullable($row, ['sort order', 'sort_order'])),
                    'is_active' => $toNullableBool($getNullable($row, ['is_active', 'is active'])),
                    'is_web_visible' => $toNullableBool($getNullable($row, ['is web visible', 'is_web_visible'])),
                    'show_on_homepage' => $toNullableBool($getNullable($row, ['show on homepage', 'show_on_homepage'])),
                    'auto_hide_out_of_stock' => $toNullableBool($getNullable($row, ['auto hide out of stock', 'auto_hide_out_of_stock'])),
                    'promo_tag' => $getNullable($row, ['promo tag', 'promo_tag']),
                    'web_sale_price' => $toNullableFloat($getNullable($row, ['web sale price', 'web_sale_price'])),
                    'wholesale_price' => $toNullableFloat($getNullable($row, ['wholesale price', 'product wholesale price'])),
                    'meta_title' => $getNullable($row, ['meta title', 'meta_title']),
                    'meta_description' => $getNullable($row, ['meta description', 'meta_description']),
                    'model' => $getNullable($row, ['model']),
                    'hs_code' => $getNullable($row, ['hs code', 'hs_code']),
                    'barcode_path' => $getNullable($row, ['product barcode', 'product_barcode', 'barcode path', 'barcode_path']),
                    'image' => $getNullable($row, ['product image', 'product_image', 'image']),
                    'flavours' => $rowFlavours ?? [],
                    'flavours_provided' => $rowFlavours !== null,
                    'variants' => []
                ];
            } else {
                // Check conflicting product info
                if (strtolower($productsByRef[$prodRef]['name']) !== strtolower($prodName)) {
                    $errors[] = ["row" => $rowNum, "msg" => "Conflicting product name for reference '$prodRef'."];
                }

                // Merge flavours across rows of the same product (deduplicated by name).
                if ($rowFlavours !== null) {
                    $productsByRef[$prodRef]['flavours_provided'] = true;
                    $existingFlavourNames = [];
                    foreach (($productsByRef[$prodRef]['flavours'] ?? []) as $existingFlavour) {
                        $existingFlavourNames[strtolower((string) ($existingFlavour['name'] ?? ''))] = true;
                    }
                    foreach ($rowFlavours as $rowFlavour) {
                        $flavourKey = strtolower((string) ($rowFlavour['name'] ?? ''));
                        if ($flavourKey !== '' && !isset($existingFlavourNames[$flavourKey])) {
                            $existingFlavourNames[$flavourKey] = true;
                            $productsByRef[$prodRef]['flavours'][] = $rowFlavour;
                        }
                    }
                }
            }

            $vUnit = $get($row, ['variant unit', 'variant_unit', 'unit'], ($productsByRef[$prodRef]['size_mode'] === 'by_kg' ? 'Kg' : 'Pcs'));
            $vPieceWt = (float) $get($row, ['variant piece wt (g)', 'variant piece weight (g)', 'variant_weight_per_piece', 'weight_per_piece', 'piece_weight'], 0);
            $vConvFactor = (float) $get($row, ['variant conv factor', 'variant_conv_factor', 'conv_factor', 'factor'], 1);
            $vIsBase = (int) $get($row, ['variant is base', 'variant_is_base', 'is_base'], 0);
            $vAlert  = (float) $get($row, ['variant alert', 'variant_alert_qty', 'alert'], 0);

            if ($vPieceWt > 0 && ($vConvFactor == 1 || $vConvFactor == 0)) {
                $vConvFactor = $vPieceWt > 10 ? ($vPieceWt / 1000.0) : $vPieceWt;
            }

            // Variant Data
            $productsByRef[$prodRef]['variants'][] = [
                'row'             => $rowNum,
                'name'            => $get($row, $requiredCols['variant_name'], $prodName),
                'size'            => $get($row, ['variant size', 'variant_size'], '-'),
                'color'           => $get($row, ['variant color', 'variant_color'], '-'),
                'unit'            => $vUnit,
                'conv_factor'     => $vConvFactor,
                'weight_per_piece'=> $vPieceWt,
                'barcode'         => $vBarcode,
                'stock'           => max(0, (float)$get($row, ['variant stock', 'variant stock pieces', 'variant_stock', 'stock_total_pieces'], 0)),
                'sale_price'      => max(0, (float)$get($row, $requiredCols['sale_price'], 0)),
                'wholesale_price' => max(0, (float)$get($row, $requiredCols['wholesale_price'], 0)),
                'purch_price'     => max(0, (float)$get($row, $requiredCols['purch_price'], 0)),
                'is_base_variant' => $vIsBase,
                'alert'           => $vAlert,
            ];
        }

        fclose($handle);

        // Prepare Preview Summary
        $existingCodes = [];
        foreach (Product::get(['id', 'item_code']) as $existingProductRow) {
            $existingCodes[strtolower(trim((string) $existingProductRow->item_code))] = $existingProductRow->id;
        }
        $productsToCreate = 0;
        $productsToUpdate = 0;
        $variantsToCreate = 0;
        $variantsToUpdate = 0;
        $ignored = 0;
        
        $validPayload = [];

        foreach ($productsByRef as $ref => $pData) {
            $lookupKey = strtolower(trim((string) $ref));
            $isUpdate = isset($existingCodes[$lookupKey]);
            
            if ($isUpdate) {
                $existingProduct = Product::find($existingCodes[$lookupKey]);
                $existingVariants = $existingProduct ? $this->normalizeStoredVariants($existingProduct) : [];
                
                $newVCount = 0;
                $updVCount = 0;
                $filteredVariants = [];
                
                foreach ($pData['variants'] as $newV) {
                    $found = false;
                    foreach ($existingVariants as $eV) {
                        if (strcasecmp($eV['name'], $newV['name']) === 0
                            && strcasecmp($eV['size'], $newV['size']) === 0
                            && strcasecmp($eV['color'], $newV['color']) === 0) {
                            $found = true;
                            break;
                        }
                    }
                    if ($found) {
                        $updVCount++;
                        $filteredVariants[] = $newV;
                    } else {
                        $newVCount++;
                        $filteredVariants[] = $newV;
                    }
                }
                
                $pData['variants'] = $filteredVariants;
                $pData['is_update'] = true;
                if (empty($filteredVariants) && $mode === 'update_only') {
                    continue; // Skip product completely if all variants ignored
                }
                
                $productsToUpdate++;
                $variantsToUpdate += $updVCount;
                $variantsToCreate += $newVCount;
                
            } else {
                if ($mode === 'update_only') {
                    $ignored += count($pData['variants']);
                    continue; // Skip new products entirely
                }
                $productsToCreate++;
                $variantsToCreate += count($pData['variants']);
                $pData['is_update'] = false;
            }
            
            $validPayload[$ref] = $pData;
        }

        $flavoursTotal = 0;
        foreach ($validPayload as $payloadProduct) {
            $flavoursTotal += count($payloadProduct['flavours'] ?? []);
        }

        // Store payload in session for confirmation
        Session::put('import_payload', [
            'mode' => $mode,
            'auto_create' => $autoCreate,
            'products' => $validPayload,
            'master_data' => $masterDataToCreate,
            'errors' => $errors,
            'preview_stats' => [
                'products_create' => $productsToCreate,
                'products_update' => $productsToUpdate,
                'variants_create' => $variantsToCreate,
                'variants_update' => $variantsToUpdate,
                'ignored' => $ignored,
                'flavours' => $flavoursTotal,
                'master_create' => count($masterDataToCreate['categories'])
                    + count($masterDataToCreate['subcategories'])
                    + count($masterDataToCreate['brands'])
                    + count($masterDataToCreate['departments'])
            ]
        ]);

        return redirect()->route('products.import.preview');
    }
    
    // ──────────────────────────────────────────────────────────
    //  IMPORT STEP 2: SHOW PREVIEW
    // ──────────────────────────────────────────────────────────
    public function importPreview()
    {
        if (!Session::has('import_payload')) {
            return redirect()->route('product')->with('error', 'Import session expired or invalid.');
        }
        
        $payload = $this->enrichPreviewPayload(Session::get('import_payload'));
        Session::put('import_payload', $payload);
        return view('admin_panel.product.import_preview', compact('payload'));
    }

    /**
     * Enrich older session payloads with department fallback/master data so previews stay consistent.
     */
    private function enrichPreviewPayload(array $payload): array
    {
        $master = $payload['master_data'] ?? [];
        $master += [
            'categories' => [],
            'subcategories' => [],
            'brands' => [],
            'departments' => [],
        ];

        $existingDepartments = [];
        foreach (ProductDepartment::pluck('name') as $name) {
            $existingDepartments[strtolower(trim((string) $name))] = true;
        }
        $pendingDepartments = [];
        foreach ($master['departments'] as $name) {
            $pendingDepartments[strtolower(trim((string) $name))] = true;
        }

        $isRestaurant = \App\Helpers\BranchHelper::isRestaurantBranch();
        $products = $payload['products'] ?? [];
        foreach ($products as $ref => &$pData) {
            $category = trim((string) ($pData['category'] ?? ''));
            $department = trim((string) ($pData['department'] ?? ''));
            if ($department === '' && $isRestaurant) {
                $department = $category;
                $pData['department'] = $department;
            }
            if ($department !== '') {
                $key = strtolower($department);
                if (!isset($existingDepartments[$key]) && !isset($pendingDepartments[$key])) {
                    $master['departments'][] = $department;
                    $pendingDepartments[$key] = true;
                }
            }
        }
        unset($pData);

        $payload['products'] = $products;
        $payload['master_data'] = $master;
        if (!empty($payload['preview_stats'])) {
            $payload['preview_stats']['master_create'] = count($master['categories'])
                + count($master['subcategories'])
                + count($master['brands'])
                + count($master['departments']);
        }

        return $payload;
    }
    
    // ──────────────────────────────────────────────────────────
    //  IMPORT STEP 3: CONFIRM & IMPORT
    // ──────────────────────────────────────────────────────────
    public function importConfirm()
    {
        if (!Session::has('import_payload')) {
            return redirect()->route('product')->with('error', 'Import session expired.');
        }

        $payload = Session::get('import_payload');
        $productsToProcess = $payload['products'] ?? [];
        $autoCreate = (bool) ($payload['auto_create'] ?? false);
        $mode = $payload['mode'] ?? 'create';
        $masterData = $payload['master_data'] ?? [];
        
        $createdProducts = 0;
        $updatedProducts = 0;
        $createdVariants = 0;
        $updatedVariants = 0;
        $flavoursSynced = 0;
        $createdMaster = [
            'categories' => 0,
            'subcategories' => 0,
            'brands' => 0,
            'departments' => 0,
        ];

        $isRestaurant = \App\Helpers\BranchHelper::isRestaurantBranch();
        $branchId = \App\Helpers\BranchHelper::getActiveBranchId();
        $defaultWarehouseId = \App\Models\Warehouse::orderBy('id')->value('id');

        DB::beginTransaction();
        try {
            // 1. Auto Create Master Data
            $buildMap = function (string $modelClass): array {
                $map = [];
                foreach ($modelClass::pluck('id', 'name') as $name => $id) {
                    $map[strtolower(trim((string) $name))] = $id;
                }
                return $map;
            };
            $catMap = $buildMap(Category::class);
            $brandMap = $buildMap(Brand::class);
            $subCatMap = $buildMap(Subcategory::class);
            $deptMap = $buildMap(ProductDepartment::class);

            $ensureCategory = function (string $name) use (&$catMap, $branchId, $autoCreate, &$createdMaster) {
                $name = trim($name);
                if ($name === '') {
                    return null;
                }
                $key = strtolower($name);
                if (!isset($catMap[$key])) {
                    if (!$autoCreate) {
                        return null;
                    }
                    $category = Category::create([
                        'name' => $name,
                        'branch_id' => $branchId,
                    ]);
                    $catMap[$key] = $category->id;
                    $createdMaster['categories']++;
                }
                return $catMap[$key];
            };

            $ensureDepartment = function (string $name) use (&$deptMap, $branchId, $autoCreate, &$createdMaster) {
                $name = trim($name);
                if ($name === '') {
                    return null;
                }
                $key = strtolower($name);
                if (!isset($deptMap[$key])) {
                    if (!$autoCreate) {
                        return null;
                    }
                    $department = ProductDepartment::create([
                        'branch_id' => $branchId,
                        'name' => $name,
                        'is_active' => 1,
                    ]);
                    $deptMap[$key] = $department->id;
                    $createdMaster['departments']++;
                }
                return $deptMap[$key];
            };

            $ensureBrand = function (string $name) use (&$brandMap, $branchId, $autoCreate, &$createdMaster) {
                $name = trim($name);
                if ($name === '') {
                    return null;
                }
                $key = strtolower($name);
                if (!isset($brandMap[$key])) {
                    if (!$autoCreate) {
                        return null;
                    }
                    $brand = Brand::create([
                        'name' => $name,
                        'branch_id' => $branchId,
                    ]);
                    $brandMap[$key] = $brand->id;
                    $createdMaster['brands']++;
                }
                return $brandMap[$key];
            };

            $ensureSubcategory = function (string $name, string $categoryName = '') use (&$subCatMap, $autoCreate, &$createdMaster, $ensureCategory) {
                $name = trim($name);
                if ($name === '') {
                    return null;
                }
                $key = strtolower($name);
                if (!isset($subCatMap[$key])) {
                    if (!$autoCreate) {
                        return null;
                    }
                    $categoryId = trim($categoryName) !== '' ? $ensureCategory($categoryName) : null;
                    $subcategory = Subcategory::create([
                        'name' => $name,
                        'category_id' => $categoryId,
                    ]);
                    $subCatMap[$key] = $subcategory->id;
                    $createdMaster['subcategories']++;
                }
                return $subCatMap[$key];
            };

            foreach (($masterData['categories'] ?? []) as $catName) {
                $ensureCategory((string) $catName);
            }
            foreach (($masterData['departments'] ?? []) as $deptName) {
                $ensureDepartment((string) $deptName);
            }
            foreach (($masterData['brands'] ?? []) as $brandName) {
                $ensureBrand((string) $brandName);
            }
            foreach (($masterData['subcategories'] ?? []) as $subEntry) {
                if (is_array($subEntry)) {
                    $ensureSubcategory((string) ($subEntry['name'] ?? ''), (string) ($subEntry['category'] ?? ''));
                } else {
                    $ensureSubcategory((string) $subEntry);
                }
            }

            // 2. Process Products
            foreach ($productsToProcess as $ref => $pData) {
                $ref = trim((string) $ref);
                $product = Product::where('item_code', $ref)->first();
                $sizeMode = $pData['size_mode'] ?? 'by_pieces';

                $catName = trim((string) ($pData['category'] ?? ''));
                $deptName = trim((string) ($pData['department'] ?? ''));
                $subCatName = trim((string) ($pData['sub_category'] ?? ''));
                $brandName = trim((string) ($pData['brand'] ?? ''));

                if ($deptName === '' && $isRestaurant) {
                    // Backward compatibility for preview payloads created before Department support.
                    $deptName = $catName;
                }

                $cId = $catName !== '' ? $ensureCategory($catName) : null;
                $deptId = $deptName !== '' ? $ensureDepartment($deptName) : null;
                $sId = $subCatName !== '' ? $ensureSubcategory($subCatName, $catName) : null;
                $bId = $brandName !== '' ? $ensureBrand($brandName) : null;

                if ($product) {
                    // Preserve existing taxonomies when the CSV column is blank or unavailable.
                    if ($cId === null) $cId = $product->category_id;
                    if ($deptId === null) $deptId = $product->department_id;
                    if ($sId === null) $sId = $product->sub_category_id;
                    if ($bId === null) $bId = $product->brand_id;
                }
                
                // Compile final variant array
                $finalVariants = [];
                $stockTotal = 0;
                
                if ($product) {
                    // Update
                    $existingVariants = $this->normalizeStoredVariants($product);
                    
                    // If mode is 'update_only', we strictly sync (delete omitted).
                    // If mode is 'create', we preserve all existing variants and merge/append the CSV ones.
                    if ($mode === 'update_only') {
                        $finalVariants = []; // Wipe and replace
                    } else {
                        $finalVariants = $existingVariants; // Preserve and merge
                    }
                    
                    foreach (($pData['variants'] ?? []) as $newV) {
                        $foundIdx = -1;
                        $oldBarcode = '';
                        
                        foreach ($finalVariants as $idx => $eV) {
                            if (strcasecmp((string) ($eV['name'] ?? ''), (string) ($newV['name'] ?? '')) === 0
                                && strcasecmp((string) ($eV['size'] ?? ''), (string) ($newV['size'] ?? '')) === 0
                                && strcasecmp((string) ($eV['color'] ?? ''), (string) ($newV['color'] ?? '')) === 0) {
                                $foundIdx = $idx;
                                $oldBarcode = (string) ($eV['barcode'] ?? '');
                                break;
                            }
                        }
                        
                        $vArr = $this->buildImportVariant($newV, $sizeMode, $oldBarcode, true);
                        
                        if ($foundIdx >= 0) {
                            $finalVariants[$foundIdx] = $vArr;
                            $updatedVariants++;
                        } else {
                            $finalVariants[] = $vArr;
                            $createdVariants++;
                        }
                    }

                    if (empty($finalVariants)) {
                        continue;
                    }
                    
                    $stockTotal = $this->calculateStockTotal($finalVariants, $sizeMode);
                    
                    $isSingleFlatItem = $isRestaurant && count($finalVariants) === 1
                        && strcasecmp(trim((string) ($finalVariants[0]['name'] ?? '')), trim((string) $pData['name'])) === 0
                        && in_array(trim((string) ($finalVariants[0]['size'] ?? '-')), ['', '-'], true)
                        && in_array(trim((string) ($finalVariants[0]['color'] ?? '-')), ['', '-'], true);

                    $variantsForStorage = $this->stripVariantMeta($finalVariants);
                    $isActiveValue = array_key_exists('is_active', $pData) && $pData['is_active'] !== null
                        ? (int) (bool) $pData['is_active']
                        : (int) ($product->is_active ?? 1);

                    $updatePayload = [
                        'item_name' => $pData['name'],
                        'category_id' => $cId,
                        'department_id' => $deptId,
                        'sub_category_id' => $sId,
                        'brand_id' => $bId,
                        'size_mode' => $sizeMode,
                        'pieces_per_box' => $pData['pcs_per_carton'] ?? 1,
                        'sale_discount_percent' => $pData['sale_discount'] ?? 0,
                        'purchase_discount_percent' => $pData['purch_discount'] ?? 0,
                        'sale_price_per_piece' => $variantsForStorage[0]['sale_price'] ?? 0,
                        'sale_price_per_box' => $variantsForStorage[0]['sale_price'] ?? 0,
                        'wholesale_price' => $variantsForStorage[0]['wholesale_price'] ?? 0,
                        'purchase_price_per_piece' => $variantsForStorage[0]['purch_price'] ?? 0,
                        'purchase_price_per_box' => $variantsForStorage[0]['purch_price'] ?? 0,
                        'color' => $isSingleFlatItem ? null : json_encode($variantsForStorage),
                        'is_active' => $isActiveValue,
                    ];

                    $metaFields = $this->buildImportedProductMeta(
                        $pData,
                        $product,
                        $isRestaurant,
                        (string) ($variantsForStorage[0]['unit'] ?? '')
                    );
                    $updatePayload = array_merge($updatePayload, $metaFields);

                    $product->update($updatePayload);

                    if (($pData['flavours_provided'] ?? false) === true) {
                        $flavoursSynced += $this->syncImportedFlavours($product, $pData['flavours'] ?? []);
                    }

                    if ($isRestaurant) {
                        $this->syncImportedRestaurantStock($product, $finalVariants, $isSingleFlatItem, (int) $branchId, (float) $stockTotal);
                    } elseif ($defaultWarehouseId) {
                        $ws = WarehouseStock::firstOrNew([
                            'warehouse_id' => $defaultWarehouseId,
                            'product_id' => $product->id
                        ]);
                        $diff = $stockTotal - ($ws->total_pieces ?? 0);
                        $ws->total_pieces = $stockTotal;
                        $ws->quantity = floor($stockTotal / max(1, $pData['pcs_per_carton']));
                        $ws->remarks = 'Updated via Bulk Import';
                        $ws->save();

                        if ($diff != 0) {
                            StockMovement::create([
                                'product_id' => $product->id,
                                'type'       => 'adjustment',
                                'qty'        => $diff,
                                'ref_type'   => 'IMPORT',
                                'note'       => 'Stock adjusted via CSV import',
                            ]);
                        }
                    }

                    $updatedProducts++;
                    
                } else {
                    foreach (($pData['variants'] ?? []) as $newV) {
                        $finalVariants[] = $this->buildImportVariant($newV, $sizeMode, '', true);
                        $createdVariants++;
                    }

                    if (empty($finalVariants)) {
                        continue;
                    }
                    
                    $stockTotal = $this->calculateStockTotal($finalVariants, $sizeMode);
                    
                    // Keep the CSV Item Code for new products when it is available and free,
                    // so re-importing the same file updates instead of creating duplicates.
                    $actualRef = trim((string) $ref);
                    $needsGeneratedRef = $actualRef === ''
                        || stripos($actualRef, 'AUTO_GEN_') === 0
                        || Product::where('item_code', $actualRef)->exists();

                    if ($needsGeneratedRef) {
                        $maxId = (int) Product::withoutBranch()->withTrashed()->max('id');
                        $nextNum = $maxId + 1;
                        do {
                            $actualRef = 'ITEM-' . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
                            $nextNum++;
                        } while (Product::withoutBranch()->withTrashed()->where('item_code', $actualRef)->exists());
                    }

                    $isSingleFlatItem = $isRestaurant && count($finalVariants) === 1
                        && strcasecmp(trim((string) ($finalVariants[0]['name'] ?? '')), trim((string) $pData['name'])) === 0
                        && in_array(trim((string) ($finalVariants[0]['size'] ?? '-')), ['', '-'], true)
                        && in_array(trim((string) ($finalVariants[0]['color'] ?? '-')), ['', '-'], true);

                    $variantsForStorage = $this->stripVariantMeta($finalVariants);
                    $isActiveValue = array_key_exists('is_active', $pData) && $pData['is_active'] !== null
                        ? (int) (bool) $pData['is_active']
                        : 1;

                    $createPayload = [
                        'branch_id' => $branchId,
                        'creater_id' => Auth::id(),
                        'item_code' => $actualRef,
                        'item_name' => $pData['name'],
                        'category_id' => $cId,
                        'department_id' => $deptId,
                        'sub_category_id' => $sId,
                        'brand_id' => $bId,
                        'size_mode' => $sizeMode,
                        'pieces_per_box' => $pData['pcs_per_carton'] ?? 1,
                        'sale_discount_percent' => $pData['sale_discount'] ?? 0,
                        'purchase_discount_percent' => $pData['purch_discount'] ?? 0,
                        'sale_price_per_piece' => $variantsForStorage[0]['sale_price'] ?? 0,
                        'sale_price_per_box' => $variantsForStorage[0]['sale_price'] ?? 0,
                        'wholesale_price' => $variantsForStorage[0]['wholesale_price'] ?? 0,
                        'purchase_price_per_piece' => $variantsForStorage[0]['purch_price'] ?? 0,
                        'purchase_price_per_box' => $variantsForStorage[0]['purch_price'] ?? 0,
                        'color' => $isSingleFlatItem ? null : json_encode($variantsForStorage),
                        'is_active' => $isActiveValue,
                        'is_part' => 0,
                        'is_assembled' => 0,
                        'barcode_path' => ($variantsForStorage[0]['barcode'] ?? '') ?: (string) rand(100000000000, 999999999999),
                        'total_m2' => 0,
                        'price_per_m2' => 0,
                        'purchase_price_per_m2' => 0,
                        'pieces_per_m2' => 0,
                        'height' => 0,
                        'width' => 0,
                    ];

                    $metaFields = $this->buildImportedProductMeta(
                        $pData,
                        null,
                        $isRestaurant,
                        (string) ($variantsForStorage[0]['unit'] ?? '')
                    );
                    $createPayload = array_merge($createPayload, $metaFields);

                    $product = Product::create($createPayload);

                    if (($pData['flavours_provided'] ?? false) === true || !empty($pData['flavours'])) {
                        $flavoursSynced += $this->syncImportedFlavours($product, $pData['flavours'] ?? []);
                    }

                    if ($isRestaurant) {
                        $this->syncImportedRestaurantStock($product, $finalVariants, $isSingleFlatItem, (int) $branchId, (float) $stockTotal);
                    } elseif ($defaultWarehouseId) {
                        WarehouseStock::create([
                            'warehouse_id' => $defaultWarehouseId,
                            'product_id'   => $product->id,
                            'quantity'     => floor($stockTotal / max(1, $pData['pcs_per_carton'] ?? 1)),
                            'total_pieces' => $stockTotal,
                            'remarks'      => 'Initial Stock via Import',
                        ]);

                        if ($stockTotal > 0) {
                            StockMovement::create([
                                'product_id' => $product->id,
                                'type'       => 'adjustment',
                                'qty'        => $stockTotal,
                                'ref_type'   => 'IMPORT',
                                'note'       => 'Initial Stock via CSV import',
                            ]);
                        }
                    }

                    $createdProducts++;
                }
            }

            DB::commit();
            Session::forget('import_payload');

            $masterTotal = array_sum($createdMaster);
            $masterNote = '';
            if ($masterTotal > 0) {
                $parts = [];
                foreach ($createdMaster as $type => $count) {
                    if ($count > 0) {
                        $parts[] = "{$count} {$type}";
                    }
                }
                $masterNote = ' Auto-created master data: ' . implode(', ', $parts) . '.';
            }
            
            $flavourNote = $flavoursSynced > 0 ? " {$flavoursSynced} flavours imported." : '';

            return redirect()->route('product')->with('success', "Import completed successfully. {$createdProducts} products created, {$updatedProducts} products updated. {$createdVariants} variants created, {$updatedVariants} variants updated." . $flavourNote . $masterNote);
            
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->route('product')->with('error', 'Import failed: ' . $e->getMessage());
        }
    }

    /**
     * Build optional product-level fields (new columns, flavours metadata, flags) from an import payload.
     * Missing payload keys are ignored so older CSV exports/session payloads stay fully compatible.
     */
    private function buildImportedProductMeta(array $pData, ?Product $existing, bool $isRestaurant, string $fallbackUnit = ''): array
    {
        $fields = [];
        $has = function (string $key) use ($pData): bool {
            return array_key_exists($key, $pData) && $pData[$key] !== null;
        };

        // Product Type
        if ($has('product_type')) {
            $type = $this->normalizeProductTypeValue((string) $pData['product_type']);
            if ($type !== null) {
                $fields['product_type'] = $type;
            }
        } elseif (!$existing && $isRestaurant) {
            $fields['product_type'] = Product::TYPE_MENU_DIRECT;
        }

        // Base unit label + matching unit_id
        $fallbackUnit = trim($fallbackUnit);
        if ($has('unit_label')) {
            $label = trim((string) $pData['unit_label']);
            $fields['unit_label'] = $label !== '' ? $label : null;
            if ($label !== '') {
                $unitId = $this->resolveImportedUnitId($label);
                if ($unitId !== null) {
                    $fields['unit_id'] = $unitId;
                } elseif (!$existing) {
                    $fields['unit_id'] = null;
                }
            } elseif (!$existing) {
                $fields['unit_id'] = null;
            }
        } elseif ($isRestaurant && (!$existing || empty($existing->unit_label)) && $fallbackUnit !== '') {
            $label = strtolower($fallbackUnit) ?: 'pcs';
            $fields['unit_label'] = $label;
            $unitId = $this->resolveImportedUnitId($label);
            if ($unitId !== null) {
                $fields['unit_id'] = $unitId;
            }
        }

        // Secondary / bulk unit
        if ($has('sub_unit_label')) {
            $subLabel = trim((string) $pData['sub_unit_label']);
            $fields['sub_unit_label'] = $subLabel !== '' ? $subLabel : null;
            $conv = $pData['sub_unit_conversion'] ?? null;
            if ($subLabel === '') {
                $fields['sub_unit_conversion'] = null;
            } elseif ($conv !== null && $conv !== '' && is_numeric($conv) && (float) $conv > 0) {
                $fields['sub_unit_conversion'] = (float) $conv;
            } elseif (!$existing) {
                $fields['sub_unit_conversion'] = null;
            }
        } elseif ($has('sub_unit_conversion')) {
            $conv = $pData['sub_unit_conversion'];
            if (is_numeric($conv) && (float) $conv > 0) {
                $fields['sub_unit_conversion'] = (float) $conv;
            }
        }

        // Numeric product fields
        if ($has('weight_per_piece')) {
            $fields['weight_per_piece'] = max(0, (float) $pData['weight_per_piece']);
        } elseif (!$existing) {
            $fields['weight_per_piece'] = 0;
        }
        if ($has('height')) {
            $fields['height'] = max(0, (float) $pData['height']);
        } elseif (!$existing) {
            $fields['height'] = 0;
        }
        if ($has('width')) {
            $fields['width'] = max(0, (float) $pData['width']);
        } elseif (!$existing) {
            $fields['width'] = 0;
        }
        if ($has('alert_quantity')) {
            $fields['alert_quantity'] = max(0, (float) $pData['alert_quantity']);
        }
        if ($has('alert_carton_quantity')) {
            $fields['alert_carton_quantity'] = max(0, (int) $pData['alert_carton_quantity']);
        }
        if ($has('sort_order')) {
            $fields['sort_order'] = max(0, (int) $pData['sort_order']);
        }
        if ($has('web_sale_price')) {
            $fields['web_sale_price'] = max(0, (float) $pData['web_sale_price']);
        }
        if ($has('wholesale_price')) {
            $fields['wholesale_price'] = max(0, (float) $pData['wholesale_price']);
        }

        // Boolean flags
        foreach (['is_web_visible', 'show_on_homepage', 'auto_hide_out_of_stock'] as $boolField) {
            if ($has($boolField)) {
                $fields[$boolField] = (int) ((bool) $pData[$boolField]);
            } elseif (!$existing) {
                $fields[$boolField] = 0;
            }
        }

        // Text fields (blank value clears on update when the column was provided)
        foreach (['promo_tag', 'meta_title', 'meta_description', 'model', 'hs_code'] as $textField) {
            if (array_key_exists($textField, $pData) && $pData[$textField] !== null) {
                $value = trim((string) $pData[$textField]);
                $fields[$textField] = $value !== '' ? $value : null;
            }
        }

        // Product-level barcode
        if (array_key_exists('barcode_path', $pData) && trim((string) $pData['barcode_path']) !== '') {
            $fields['barcode_path'] = trim((string) $pData['barcode_path']);
        }

        // Product image (only reuse a file that already exists in uploads/products)
        if (array_key_exists('image', $pData) && trim((string) $pData['image']) !== '') {
            $imageName = basename(str_replace('\\', '/', trim((string) $pData['image'])));
            if ($imageName !== '' && is_file(public_path('uploads/products/' . $imageName))) {
                $fields['image'] = $imageName;
            }
        }

        return $fields;
    }

    /**
     * Sync imported variants & shop_stocks for restaurant branches (no WarehouseStock needed).
     */
    private function syncImportedRestaurantStock(Product $product, array $finalVariants, bool $isSingleFlatItem, int $branchId, float $stockTotal): void
    {
        $importedVariants = array_values(array_filter($finalVariants, function ($v) {
            return !array_key_exists('_imported', $v) || (bool) $v['_imported'];
        }));

        if ($isSingleFlatItem || empty($finalVariants)) {
            if (!empty($finalVariants) && empty($importedVariants)) {
                return;
            }
            $stock = \App\Models\ShopStock::withoutBranch()->firstOrCreate(
                ['branch_id' => $branchId, 'product_id' => $product->id, 'variant_id' => null],
                ['quantity' => 0]
            );
            $diff = round($stockTotal - (float) $stock->quantity, 3);
            $stock->quantity = round($stockTotal, 3);
            $stock->save();

            if (abs($diff) >= 0.0001) {
                StockMovement::create([
                    'branch_id'     => $branchId,
                    'location_type' => \App\Services\ShopStockService::LOCATION_TYPE,
                    'product_id'    => $product->id,
                    'variant_id'    => null,
                    'type'          => 'adjustment',
                    'qty'           => $diff,
                    'ref_type'      => 'IMPORT',
                    'note'          => 'Stock imported via CSV',
                ]);
            }
            return;
        }

        // Nothing from the CSV needs stock syncing (e.g. only preserved legacy variants).
        if (empty($importedVariants)) {
            return;
        }

        $baseStockRows = \App\Models\ShopStock::withoutBranch()
            ->where('branch_id', $branchId)
            ->where('product_id', $product->id)
            ->whereNull('variant_id')
            ->get();
        $carryQty = 0.0;
        foreach ($baseStockRows as $baseStockRow) {
            $carryQty += (float) $baseStockRow->quantity;
        }

        $nameCounts = [];
        foreach ($importedVariants as $importedVariant) {
            $baseName = $this->resolveImportedVariantName($product, $importedVariant);
            $key = mb_strtolower($baseName);
            $nameCounts[$key] = ($nameCounts[$key] ?? 0) + 1;
        }

        $sort = 1;
        $usedNames = [];
        $firstVariantStock = null;

        foreach ($finalVariants as $v) {
            $isImported = !array_key_exists('_imported', $v) || (bool) $v['_imported'];
            if (!$isImported) {
                continue;
            }

            $vName = $this->resolveImportedVariantName($product, $v);
            $vColor = trim((string) ($v['color'] ?? ''));
            if (($nameCounts[mb_strtolower($vName)] ?? 0) > 1
                && $vColor !== '' && $vColor !== '-' && stripos($vName, $vColor) === false) {
                $vName = trim($vName . ' ' . $vColor);
            }

            $baseCandidate = mb_substr($vName, 0, 120);
            $finalName = $baseCandidate;
            $suffix = 2;
            while (isset($usedNames[mb_strtolower($finalName)])) {
                $finalName = mb_substr($baseCandidate, 0, 112) . ' ' . $suffix;
                $suffix++;
            }
            $usedNames[mb_strtolower($finalName)] = true;

            $convFactor = (float) ($v['conv_factor'] ?? 1);
            if ($convFactor <= 0) {
                $convFactor = 1;
            }

            $variant = \App\Models\ProductVariant::updateOrCreate(
                ['product_id' => $product->id, 'name' => $finalName],
                [
                    'sale_price'     => round((float) ($v['sale_price'] ?? 0), 2),
                    'purchase_price' => round((float) ($v['purch_price'] ?? 0), 2),
                    'multiplier'     => round($convFactor, 4),
                    'sort_order'     => $sort++,
                    'is_active'      => true,
                ]
            );

            $vQty = round((float) ($v['stock'] ?? 0), 3);
            $vStock = \App\Models\ShopStock::withoutBranch()->firstOrCreate(
                ['branch_id' => $branchId, 'product_id' => $product->id, 'variant_id' => $variant->id],
                ['quantity' => 0]
            );
            $diff = round($vQty - (float) $vStock->quantity, 3);
            $vStock->quantity = $vQty;
            $vStock->save();
            if ($firstVariantStock === null) {
                $firstVariantStock = $vStock;
            }

            if (abs($diff) >= 0.0001) {
                StockMovement::create([
                    'branch_id'     => $branchId,
                    'location_type' => \App\Services\ShopStockService::LOCATION_TYPE,
                    'product_id'    => $product->id,
                    'variant_id'    => $variant->id,
                    'type'          => 'adjustment',
                    'qty'           => $diff,
                    'ref_type'      => 'IMPORT',
                    'note'          => 'Variant stock imported via CSV',
                ]);
            }
        }

        // Move any old base stock into the first imported variant, then remove NULL base rows.
        if (abs($carryQty) >= 0.0001 && $firstVariantStock) {
            $firstVariantStock->quantity = round((float) $firstVariantStock->quantity + $carryQty, 3);
            $firstVariantStock->save();
        }
        foreach ($baseStockRows as $baseStockRow) {
            $baseStockRow->delete();
        }
    }

    /**
     * Normalize legacy/new color-JSON variants into a complete, safe shape.
     */
    private function normalizeStoredVariants(Product $product): array
    {
        $parsed = [];
        if (!empty($product->color)) {
            $decoded = is_string($product->color) ? json_decode($product->color, true) : $product->color;
            if (is_array($decoded)) {
                $parsed = $decoded;
            }
        }

        $branchId = \App\Helpers\BranchHelper::getActiveBranchId();
        $variantModels = \App\Models\ProductVariant::where('product_id', $product->id)->get();
        $normalized = [];

        foreach ($parsed as $v) {
            if (!is_array($v)) {
                continue;
            }

            $size = trim((string) ($v['size'] ?? '-'));
            $color = trim((string) ($v['color'] ?? '-'));
            $name = trim((string) ($v['name'] ?? ''));
            if ($name === '') {
                $name = ($size !== '' && $size !== '-') ? $size : trim((string) $product->item_name);
            }

            $unit = trim((string) ($v['unit'] ?? ''));
            if ($unit === '') {
                $unit = $product->unit_label ?: (($product->size_mode ?? '') === 'by_kg' ? 'kg' : 'pcs');
            }

            $conv = $v['conv_factor'] ?? $v['multiplier'] ?? 1;
            if ((float) $conv <= 0) {
                $conv = 1;
            }

            $stock = $v['stock'] ?? null;
            if ($stock === null) {
                $matchedVariant = $variantModels->first(function ($model) use ($name, $size, $product) {
                    $modelName = trim((string) $model->name);
                    return strcasecmp($modelName, $name) === 0
                        || ($size !== '' && $size !== '-' && strcasecmp($modelName, $size) === 0)
                        || strcasecmp($modelName, trim((string) $product->item_name . ' ' . $size)) === 0;
                });
                if ($matchedVariant) {
                    $stock = (float) \App\Models\ShopStock::withoutBranch()
                        ->where('branch_id', $branchId)
                        ->where('product_id', $product->id)
                        ->where('variant_id', $matchedVariant->id)
                        ->value('quantity');
                } else {
                    $stock = 0;
                }
            }

            $normalized[] = [
                'name' => $name,
                'size' => $v['size'] ?? '-',
                'color' => $v['color'] ?? '-',
                'unit' => $unit,
                'conv_factor' => (float) $conv,
                'weight_per_piece' => (float) ($v['weight_per_piece'] ?? 0),
                'stock' => (float) $stock,
                'sale_price' => (float) ($v['sale_price'] ?? $v['price'] ?? $product->sale_price_per_piece ?? 0),
                'wholesale_price' => (float) ($v['wholesale_price'] ?? $product->wholesale_price ?? 0),
                'purch_price' => (float) ($v['purch_price'] ?? $v['purchase_price'] ?? $product->purchase_price_per_piece ?? 0),
                'barcode' => (string) ($v['barcode'] ?? ''),
                'is_base_variant' => (int) ($v['is_base_variant'] ?? 0),
                'alert' => (float) ($v['alert'] ?? 0),
                '_imported' => false,
            ];
        }

        // Flat / single-variant products (restaurant direct items, raw materials) store color = null.
        // Synthesize their single variant so preview & re-import match them as updates instead of creates.
        if (empty($normalized)) {
            $sizeMode = $product->size_mode ?? 'by_pieces';
            $unit = $product->unit_label ?: ($sizeMode === 'by_kg' ? 'kg' : ($sizeMode === 'by_gm' ? 'gm' : 'pcs'));
            $baseStock = (float) \App\Models\ShopStock::withoutBranch()
                ->where('branch_id', $branchId)
                ->where('product_id', $product->id)
                ->whereNull('variant_id')
                ->sum('quantity');

            $normalized[] = [
                'name' => trim((string) $product->item_name),
                'size' => '-',
                'color' => '-',
                'unit' => $unit,
                'conv_factor' => 1.0,
                'weight_per_piece' => (float) ($product->weight_per_piece ?? 0),
                'stock' => $baseStock,
                'sale_price' => (float) ($product->sale_price_per_piece ?? 0),
                'wholesale_price' => (float) ($product->wholesale_price ?? 0),
                'purch_price' => (float) ($product->purchase_price_per_piece ?? 0),
                'barcode' => (string) ($product->barcode_path ?? ''),
                'is_base_variant' => 1,
                'alert' => (float) ($product->alert_quantity ?? 0),
                '_imported' => false,
            ];
        }

        return $normalized;
    }

    /**
     * Build a complete variant row from CSV/preview variant data.
     */
    private function buildImportVariant(array $v, string $sizeMode, string $oldBarcode = '', bool $imported = true): array
    {
        $convFactor = (float) ($v['conv_factor'] ?? 1);
        if ($convFactor <= 0) {
            $convFactor = 1;
        }

        return [
            'name' => trim((string) ($v['name'] ?? '')),
            'size' => trim((string) ($v['size'] ?? '-')),
            'color' => trim((string) ($v['color'] ?? '-')),
            'unit' => trim((string) ($v['unit'] ?? '')) ?: ($sizeMode === 'by_kg' ? 'Kg' : 'Pcs'),
            'conv_factor' => $convFactor,
            'weight_per_piece' => (float) ($v['weight_per_piece'] ?? 0),
            'stock' => (float) ($v['stock'] ?? 0),
            'sale_price' => (float) ($v['sale_price'] ?? 0),
            'wholesale_price' => (float) ($v['wholesale_price'] ?? 0),
            'purch_price' => (float) ($v['purch_price'] ?? 0),
            'barcode' => trim((string) ($v['barcode'] ?? '')) ?: $oldBarcode,
            'is_base_variant' => (int) ($v['is_base_variant'] ?? 0),
            'alert' => (float) ($v['alert'] ?? 0),
            '_imported' => $imported,
        ];
    }

    private function stripVariantMeta(array $variants): array
    {
        return array_map(function ($v) {
            unset($v['_imported']);
            return $v;
        }, $variants);
    }

    private function calculateStockTotal(array $variants, string $sizeMode): float
    {
        $total = 0.0;
        foreach ($variants as $v) {
            $stk = (float) ($v['stock'] ?? 0);
            $factor = (float) ($v['conv_factor'] ?? 1);
            $unit = strtolower(trim((string) ($v['unit'] ?? '')));
            if (($sizeMode === 'by_kg' || $sizeMode === 'by_gm') && ($unit === 'pcs' || $unit === 'pc') && $factor > 0) {
                $total += ($stk * $factor);
            } elseif ($unit === 'gm' || $unit === 'g') {
                $total += ($stk / 1000.0);
            } else {
                $total += $stk;
            }
        }
        return $total;
    }

    private function resolveImportedVariantName(Product $product, array $variant): string
    {
        $size = trim((string) ($variant['size'] ?? ''));
        $name = ($size !== '' && $size !== '-') ? $size : trim((string) ($variant['name'] ?? $product->item_name));
        if ($name === '') {
            $name = trim((string) $product->item_name);
        }
        return $name;
    }

    // ──────────────────────────────────────────────────────────
    //  Helper – canonical CSV column headers
    //  ORDER matches create_product form variant columns exactly
    // ──────────────────────────────────────────────────────────
    private function csvHeaders(): array
    {
        return [
            'Item Code',            // Product reference key
            'Product Name',         // item_name
            'Category',
            'Department',
            'Sub Category',
            'Brand',
            'Product Type',         // menu_direct / menu_recipe / raw_material
            'Size Mode',            // by_pieces / by_kg / by_gm / by_cartons / by_size
            'Unit Label',           // Base stock unit (pcs, kg, gm, plate...)
            'Sub Unit Label',       // Secondary / bulk unit
            'Sub Unit Conversion',  // 1 Secondary Unit = X Base Units
            'Pieces Per Box',
            'Weight Per Piece (g)',
            'Height',
            'Width',
            'Sale Discount %',
            'Purchase Discount %',
            'Alert Quantity',
            'Alert Carton Quantity',
            'Sort Order',
            'Is Active',
            'Is Web Visible',
            'Show On Homepage',
            'Auto Hide Out Of Stock',
            'Promo Tag',
            'Web Sale Price',
            'Wholesale Price',
            'Meta Title',
            'Meta Description',
            'Model',
            'HS Code',
            'Product Barcode',
            'Product Image',
            'Flavours',             // Format: "Name:Extra Price; Name2:Extra Price"
            // Variant columns — same order as create_product table headers
            'Variant Name',          // variant_name[]
            'Variant Size',          // variant_size[]
            'Variant Color',         // variant_color[]
            'Variant Unit',          // variant_unit[]: Kg/Pcs/Gm/Ft/Meter/Box/Dozen
            'Variant Conv Factor',   // variant_conv_factor[]
            'Variant Piece Wt (g)',  // variant_weight_per_piece[]
            'Variant Sale Price',    // variant_sale_price[]
            'Variant Wholesale',     // variant_wholesale_price[]
            'Variant Purch Price',   // variant_purchase_price[]
            'Variant Alert',         // variant_alert_qty[]
            'Variant Barcode',       // variant_barcode[]
            'Variant Is Base',       // variant_is_base[]: 1=base row 0=child
            'Variant Stock',         // variant_stock[] (initial stock in base unit)
        ];
    }

    /**
     * Build a CSV row ordered exactly like the header list.
     */
    private function csvRow(array $values, array $headers): array
    {
        $row = [];
        foreach ($headers as $header) {
            $row[] = $values[$header] ?? '';
        }
        return $row;
    }

    /**
     * Parse flavours cell text into [{name, extra_price}, ...].
     * Supports "Name:Price; Name2:Price2", "Name=Price", "Name (Price)",
     * comma separated entries, and JSON arrays/objects.
     */
    private function parseFlavourCell(string $raw): array
    {
        $raw = trim($raw);
        if ($raw === '') {
            return [];
        }

        $entries = [];
        if (str_starts_with($raw, '[') || str_starts_with($raw, '{')) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                if (isset($decoded['name'])) {
                    $entries[] = $decoded;
                } else {
                    foreach ($decoded as $key => $val) {
                        if (is_array($val)) {
                            $entries[] = [
                                'name' => $val['name'] ?? ($val['flavour'] ?? ($val['flavor'] ?? '')),
                                'extra_price' => $val['extra_price'] ?? ($val['price'] ?? 0),
                            ];
                        } elseif (is_string($key) && (is_numeric($val) || $val === '')) {
                            $entries[] = ['name' => $key, 'extra_price' => $val];
                        } elseif (is_string($val)) {
                            $entries[] = ['name' => $val, 'extra_price' => 0];
                        }
                    }
                }
            }
        }

        if (empty($entries)) {
            $parts = preg_split('/[;|\r\n]+/', $raw) ?: [];
            $parts = array_values(array_filter(array_map('trim', $parts), fn ($x) => $x !== ''));
            if (count($parts) === 1 && strpos($parts[0], ',') !== false && preg_match('/[:=]\s*-?\d/', $parts[0])) {
                $parts = array_values(array_filter(array_map('trim', explode(',', $parts[0])), fn ($x) => $x !== ''));
            }
            foreach ($parts as $part) {
                $name = $part;
                $price = 0.0;
                if (preg_match('/^(.*?)[:=]\s*(-?\d+(?:\.\d+)?)\s*$/u', $part, $m)) {
                    $name = $m[1];
                    $price = (float) $m[2];
                } elseif (preg_match('/^(.*?)\s*[\(\[]\s*(-?\d+(?:\.\d+)?)\s*[\)\]]\s*$/u', $part, $m)) {
                    $name = $m[1];
                    $price = (float) $m[2];
                }
                $entries[] = ['name' => $name, 'extra_price' => $price];
            }
        }

        $out = [];
        $seen = [];
        foreach ($entries as $entry) {
            $name = trim((string) ($entry['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $name = mb_substr($name, 0, 80);
            $key = mb_strtolower($name);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $out[] = [
                'name' => $name,
                'extra_price' => round(max(0, (float) ($entry['extra_price'] ?? 0)), 2),
            ];
        }

        return $out;
    }

    /**
     * Format product flavours for CSV export.
     */
    private function formatFlavoursForExport(array $flavours): string
    {
        $parts = [];
        foreach ($flavours as $flavour) {
            $name = trim((string) ($flavour['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $extra = (float) ($flavour['extra_price'] ?? 0);
            $extraText = rtrim(rtrim(number_format($extra, 2, '.', ''), '0'), '.');
            $parts[] = $name . ':' . ($extraText === '' ? '0' : $extraText);
        }
        return implode('; ', $parts);
    }

    /**
     * Normalize product type text to Product constants.
     */
    private function normalizeProductTypeValue(?string $raw): ?string
    {
        $value = strtolower(trim((string) $raw));
        if ($value === '') {
            return null;
        }
        $value = preg_replace('/[^a-z0-9]+/', '_', $value);
        $value = trim($value, '_');
        if (in_array($value, ['raw_material', 'raw', 'raw_materials'], true)) {
            return Product::TYPE_RAW_MATERIAL;
        }
        if (in_array($value, ['menu_recipe', 'recipe', 'menu_item_recipe_based', 'menu_item_recipe'], true)) {
            return Product::TYPE_MENU_RECIPE;
        }
        if (in_array($value, ['menu_direct', 'direct', 'menu_item_direct_stock', 'menu_item_direct'], true)) {
            return Product::TYPE_MENU_DIRECT;
        }
        return null;
    }

    /**
     * Resolve a Unit row id from a free-text unit label.
     */
    private function resolveImportedUnitId(?string $label): ?int
    {
        $clean = trim((string) $label);
        if ($clean === '') {
            return null;
        }
        $lower = mb_strtolower($clean);
        $unit = Unit::query()
            ->whereRaw('LOWER(TRIM(COALESCE(short_name, ""))) = ?', [$lower])
            ->orWhereRaw('LOWER(TRIM(name)) = ?', [$lower])
            ->first();
        return $unit ? (int) $unit->id : null;
    }

    /**
     * Replace product flavours with the imported list (auto-creating rows).
     */
    private function syncImportedFlavours(Product $product, array $flavours): int
    {
        if (!Schema::hasTable('product_flavours')) {
            return 0;
        }

        DB::table('product_flavours')->where('product_id', $product->id)->delete();

        $now = now();
        $rows = [];
        $seen = [];
        foreach ($flavours as $flavour) {
            if (!is_array($flavour)) {
                continue;
            }
            $name = trim((string) ($flavour['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $name = mb_substr($name, 0, 80);
            $key = mb_strtolower($name);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $rows[] = [
                'product_id' => $product->id,
                'name' => $name,
                'extra_price' => round(max(0, (float) ($flavour['extra_price'] ?? 0)), 2),
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (!empty($rows)) {
            DB::table('product_flavours')->insert($rows);
        }

        return count($rows);
    }
}

