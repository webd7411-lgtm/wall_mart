<?php

namespace App\Http\Controllers;

use App\Helpers\BranchHelper;
use App\Models\Product;
use App\Models\ProductDepartment;
use App\Models\ProductRecipe;
use App\Models\RecipeItem;
use App\Services\UnitConversionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class RecipeController extends Controller
{
    /**
     * Recipe list: all recipe-based menu items with assigned/unassigned status.
     */
    public function index(Request $request)
    {
        $query = Product::with(['department', 'category_relation', 'recipe.items.rawMaterial', 'recipe.items.variant'])
            ->menuItems();

        if ($request->filled('product_type')) {
            $query->where('product_type', $request->product_type);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('item_name', 'like', "%{$s}%")
                    ->orWhere('item_code', 'like', "%{$s}%");
            });
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        if ($request->filled('assignment')) {
            if ($request->assignment === 'assigned') {
                $query->whereHas('recipe');
            } elseif ($request->assignment === 'unassigned') {
                $query->whereDoesntHave('recipe');
            }
        }

        $products = $query->orderBy('item_name')->get();
        $departments = ProductDepartment::orderBy('name')->get();

        $totalMenuItems = Product::menuItems()->count();
        $assignedCount = Product::menuItems()->whereHas('recipe')->count();
        $unassignedCount = max(0, $totalMenuItems - $assignedCount);
        $rawMaterialsCount = Product::where('product_type', Product::TYPE_RAW_MATERIAL)->count();

        return view('admin_panel.recipes.index', compact(
            'products',
            'departments',
            'totalMenuItems',
            'assignedCount',
            'unassignedCount',
            'rawMaterialsCount'
        ));
    }

    /**
     * Assign / edit recipe screen.
     */
    public function create(Request $request)
    {
        $recipeProducts = Product::with(['department', 'activeVariants'])
            ->menuItems()
            ->orderBy('item_name')
            ->get();

        $selectedProduct = null;
        $recipe = null;

        if ($request->filled('product_id')) {
            $selectedProduct = $recipeProducts->firstWhere('id', (int) $request->product_id);
            if ($selectedProduct) {
                $recipe = ProductRecipe::with(['items.rawMaterial', 'items.variant', 'items.recipe'])
                    ->where('product_id', $selectedProduct->id)
                    ->first();
            }
        }

        $rawMaterials = $this->rawMaterials();
        $unitService = app(UnitConversionService::class);
        $orderTypeLabels = RecipeItem::orderTypeLabels();
        $productVariantsMap = $recipeProducts->mapWithKeys(function ($p) {
            return [$p->id => ($p->activeVariants ?? collect())->map(fn ($v) => ['id' => $v->id, 'name' => $v->name])->values()->all()];
        })->all();

        $oldItems = old('items');
        if (!is_array($oldItems) || count($oldItems) === 0) {
            if ($recipe && $recipe->items->count() > 0) {
                $oldItems = $recipe->items->map(function ($item) use ($unitService) {
                    $baseLabel = $item->rawMaterial ? $unitService->baseUnitLabel($item->rawMaterial) : 'pcs';

                    return [
                        'raw_material_id' => $item->raw_material_id,
                        'variant_id'      => $item->variant_id ?? '',
                        'order_types'     => $item->order_types ?: RecipeItem::ORDER_TYPE_ALL,
                        'quantity'        => $item->input_quantity ?? $item->quantity,
                        'unit'            => $item->unit_label ?: $baseLabel,
                    ];
                })->all();
            } else {
                $oldItems = [['raw_material_id' => '', 'variant_id' => '', 'order_types' => RecipeItem::ORDER_TYPE_ALL, 'quantity' => '', 'unit' => '']];
            }
        }

        return view('admin_panel.recipes.form', compact(
            'recipeProducts',
            'selectedProduct',
            'recipe',
            'rawMaterials',
            'oldItems',
            'unitService',
            'orderTypeLabels',
            'productVariantsMap'
        ));
    }

    /**
     * Edit an existing recipe by id.
     */
    public function edit($id)
    {
        $recipe = ProductRecipe::with(['product.department', 'product.activeVariants', 'items.rawMaterial', 'items.variant'])->findOrFail($id);
        if (!$recipe->product) {
            return redirect()->route('recipes.index')->with('error', 'Recipe ka menu product nahi mila.');
        }

        $recipeProducts = Product::with(['department', 'activeVariants'])
            ->menuItems()
            ->orderBy('item_name')
            ->get();

        $selectedProduct = $recipe->product;
        $rawMaterials = $this->rawMaterials();
        $unitService = app(UnitConversionService::class);
        $orderTypeLabels = RecipeItem::orderTypeLabels();
        $productVariantsMap = $recipeProducts->mapWithKeys(function ($p) {
            return [$p->id => ($p->activeVariants ?? collect())->map(fn ($v) => ['id' => $v->id, 'name' => $v->name])->values()->all()];
        })->all();

        $oldItems = old('items');
        if (!is_array($oldItems) || count($oldItems) === 0) {
            $oldItems = $recipe->items->map(function ($item) use ($unitService) {
                $baseLabel = $item->rawMaterial ? $unitService->baseUnitLabel($item->rawMaterial) : 'pcs';

                return [
                    'raw_material_id' => $item->raw_material_id,
                    'variant_id'      => $item->variant_id ?? '',
                    'order_types'     => $item->order_types ?: RecipeItem::ORDER_TYPE_ALL,
                    'quantity'        => $item->input_quantity ?? $item->quantity,
                    'unit'            => $item->unit_label ?: $baseLabel,
                ];
            })->all();

            if (count($oldItems) === 0) {
                $oldItems = [['raw_material_id' => '', 'variant_id' => '', 'order_types' => RecipeItem::ORDER_TYPE_ALL, 'quantity' => '', 'unit' => '']];
            }
        }

        return view('admin_panel.recipes.form', compact(
            'recipeProducts',
            'selectedProduct',
            'recipe',
            'rawMaterials',
            'oldItems',
            'unitService',
            'orderTypeLabels',
            'productVariantsMap'
        ));
    }

    public function store(Request $request)
    {
        $branchId = BranchHelper::getActiveBranchId();

        $validator = $this->validateRecipe($request, $branchId, null);
        if ($validator->fails()) {
            return $this->validationFailure($request, $validator);
        }

        $quantities = $this->collectQuantities($request);
        if (empty($quantities)) {
            return redirect()->back()
                ->withErrors(['items' => 'Kam az kam ek valid raw material aur quantity add karein.'])
                ->withInput();
        }

        $recipe = DB::transaction(function () use ($request, $branchId, $quantities) {
            $recipe = ProductRecipe::create([
                'branch_id' => $branchId,
                'product_id' => (int) $request->product_id,
                'notes' => $request->filled('notes') ? trim($request->notes) : null,
                'is_active' => $request->boolean('is_active', true) ? 1 : 0,
            ]);

            foreach ($quantities as $itemData) {
                RecipeItem::create([
                    'product_recipe_id' => $recipe->id,
                    'raw_material_id'   => $itemData['raw_material_id'],
                    'variant_id'        => $itemData['variant_id'],
                    'order_types'       => $itemData['order_types'],
                    'quantity'          => $itemData['base_qty'],
                    'input_quantity'    => $itemData['input_qty'],
                    'unit_label'        => $itemData['unit'],
                ]);
            }

            return $recipe;
        });

        $message = 'Recipe saved successfully.';

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => $message,
                'id' => $recipe->id,
            ]);
        }

        return redirect()->route('recipes.index')->with('success', $message);
    }

    public function update(Request $request, $id)
    {
        $recipe = ProductRecipe::findOrFail($id);
        $branchId = BranchHelper::getActiveBranchId();

        // The recipe always stays attached to its menu product.
        $request->merge(['product_id' => $recipe->product_id]);

        $validator = $this->validateRecipe($request, $branchId, $recipe->id);
        if ($validator->fails()) {
            return $this->validationFailure($request, $validator);
        }

        $quantities = $this->collectQuantities($request);
        if (empty($quantities)) {
            return redirect()->back()
                ->withErrors(['items' => 'Kam az kam ek valid raw material aur quantity add karein.'])
                ->withInput();
        }

        DB::transaction(function () use ($request, $recipe, $quantities) {
            $recipe->update([
                'notes' => $request->filled('notes') ? trim($request->notes) : null,
                'is_active' => $request->has('is_active')
                    ? ($request->boolean('is_active') ? 1 : 0)
                    : $recipe->is_active,
                'updated_at' => now(),
            ]);

            $recipe->items()->delete();

            foreach ($quantities as $itemData) {
                RecipeItem::create([
                    'product_recipe_id' => $recipe->id,
                    'raw_material_id'   => $itemData['raw_material_id'],
                    'variant_id'        => $itemData['variant_id'],
                    'order_types'       => $itemData['order_types'],
                    'quantity'          => $itemData['base_qty'],
                    'input_quantity'    => $itemData['input_qty'],
                    'unit_label'        => $itemData['unit'],
                ]);
            }
        });

        $message = 'Recipe updated successfully.';

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => $message,
            ]);
        }

        return redirect()->route('recipes.index')->with('success', $message);
    }

    public function destroy($id)
    {
        $recipe = ProductRecipe::findOrFail($id);
        $recipe->delete();

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Recipe deleted successfully.',
            ]);
        }

        return redirect()->route('recipes.index')->with('success', 'Recipe deleted successfully.');
    }

    private function rawMaterials()
    {
        $branchId = BranchHelper::getActiveBranchId();

        return Product::with(['department', 'unit'])
            ->where('product_type', Product::TYPE_RAW_MATERIAL)
            ->withSum(['shopStocks as shop_stock_quantity' => function ($q) use ($branchId) {
                $q->withoutBranch()->where('shop_stocks.branch_id', $branchId);
            }], 'quantity')
            ->orderBy('item_name')
            ->get();
    }

    private function validateRecipe(Request $request, int $branchId, ?int $recipeId)
    {
        return Validator::make($request->all(), [
            'product_id' => [
                'required',
                Rule::exists('products', 'id')
                    ->where('branch_id', $branchId)
                    ->where(function ($q) {
                        $q->whereNull('product_type')->orWhere('product_type', '!=', Product::TYPE_RAW_MATERIAL);
                    })
                    ->whereNull('deleted_at'),
                Rule::unique('product_recipes', 'product_id')
                    ->where('branch_id', $branchId)
                    ->ignore($recipeId),
            ],
            'notes' => 'nullable|string|max:2000',
            'is_active' => 'nullable|boolean',
            'items' => 'required|array|min:1',
            'items.*.raw_material_id' => [
                'required',
                Rule::exists('products', 'id')
                    ->where('branch_id', $branchId)
                    ->where('product_type', Product::TYPE_RAW_MATERIAL)
                    ->whereNull('deleted_at'),
            ],
            'items.*.variant_id'  => 'nullable|integer|exists:product_variants,id',
            'items.*.order_types' => ['nullable', 'string', Rule::in(array_keys(RecipeItem::orderTypeLabels()))],
            'items.*.quantity'    => 'required|numeric|gt:0',
            'items.*.unit'        => 'nullable|string|max:50',
        ], [
            'product_id.required' => 'Menu product select karein.',
            'product_id.unique' => 'Is menu product ki recipe pehle se maujood hai. Usay edit karein.',
            'items.required' => 'Kam az kam ek raw material add karein.',
            'items.*.raw_material_id.required' => 'Har row me raw material select karein.',
            'items.*.raw_material_id.exists' => 'Selected raw material restaurant branch me nahi mila.',
            'items.*.quantity.required' => 'Har row me quantity likhein.',
            'items.*.quantity.gt' => 'Quantity zero se zyada honi chahiye.',
        ]);
    }

    private function collectQuantities(Request $request): array
    {
        $unitService = app(UnitConversionService::class);
        $rawItems = $request->input('items', []);
        $materials = Product::with('unit')
            ->whereIn('id', collect($rawItems)->pluck('raw_material_id')->filter()->unique()->all())
            ->get()
            ->keyBy('id');

        $productId = (int) $request->input('product_id', 0);
        $validVariantIds = $productId > 0
            ? \App\Models\ProductVariant::where('product_id', $productId)->pluck('id')->flip()->all()
            : [];
        $validOrderTypes = array_keys(RecipeItem::orderTypeLabels());

        $quantities = [];
        foreach ($rawItems as $item) {
            $rawMaterialId = (int) ($item['raw_material_id'] ?? 0);
            $qty = (float) ($item['quantity'] ?? 0);
            $selectedUnit = isset($item['unit']) ? trim((string) $item['unit']) : null;
            $variantId = ! empty($item['variant_id']) && isset($validVariantIds[(int) $item['variant_id']])
                ? (int) $item['variant_id']
                : null;
            $orderTypes = isset($item['order_types']) && in_array($item['order_types'], $validOrderTypes, true)
                ? $item['order_types']
                : RecipeItem::ORDER_TYPE_ALL;
            $orderTypesDb = ($orderTypes === RecipeItem::ORDER_TYPE_ALL) ? null : $orderTypes;
            $material = $materials->get($rawMaterialId);

            if ($rawMaterialId > 0 && $qty > 0 && $material) {
                $baseQty = $unitService->toBaseQuantity($material, $qty, $selectedUnit);
                if ($baseQty <= 0) {
                    continue;
                }

                $baseLabel = $unitService->baseUnitLabel($material);
                $mergeKey = $rawMaterialId . ':' . ($variantId ?? 'all') . ':' . ($orderTypesDb ?? 'all');
                if (! isset($quantities[$mergeKey])) {
                    $quantities[$mergeKey] = [
                        'raw_material_id' => $rawMaterialId,
                        'variant_id'      => $variantId,
                        'order_types'     => $orderTypesDb,
                        'base_qty'        => $baseQty,
                        'input_qty'       => round($qty, 3),
                        'unit'            => $selectedUnit ?: $baseLabel,
                    ];
                } else {
                    $mergedBase = round($quantities[$mergeKey]['base_qty'] + $baseQty, 3);
                    $quantities[$mergeKey]['base_qty'] = $mergedBase;
                    $quantities[$mergeKey]['input_qty'] = $mergedBase;
                    $quantities[$mergeKey]['unit'] = $baseLabel;
                }
            }
        }

        return $quantities;
    }

    private function validationFailure(Request $request, $validator)
    {
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        return redirect()->back()->withErrors($validator)->withInput();
    }
}
