<?php

namespace App\Http\Controllers;

use App\Helpers\BranchHelper;
use App\Models\Product;
use App\Models\ProductDeal;
use Illuminate\Http\Request;

class ProductDealController extends Controller
{
    public function index()
    {
        $branchId = BranchHelper::getActiveBranchId();
        $deals = ProductDeal::with(['items.product', 'items.variant'])
            ->where('branch_id', $branchId)
            ->orderByDesc('id')
            ->get();
        $products = Product::with('activeVariants')
            ->orderBy('item_name')
            ->get(['id', 'item_name', 'item_code', 'sale_price_per_piece', 'sale_price_per_box']);

        return view('admin_panel.product.deals.index', compact('deals', 'products'));
    }

    public function edit($id)
    {
        $branchId = BranchHelper::getActiveBranchId();
        $deal = ProductDeal::with(['items.product', 'items.variant'])->where('branch_id', $branchId)->findOrFail($id);
        $products = Product::with('activeVariants')
            ->orderBy('item_name')
            ->get(['id', 'item_name', 'item_code', 'sale_price_per_piece', 'sale_price_per_box']);

        return view('admin_panel.product.deals.edit', compact('deal', 'products'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $branchId = BranchHelper::getActiveBranchId();

        $imageName = $this->uploadImage($request);

        $deal = ProductDeal::create([
            'branch_id' => $branchId,
            'name' => $data['name'],
            'image' => $imageName,
            'description' => $data['description'] ?? null,
            'deal_price' => $data['deal_price'],
            'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null,
            'is_active' => $request->boolean('is_active', true) ? 1 : 0,
        ]);

        $this->syncItems($deal, $data['items']);

        return redirect()->route('product_deals.index')->with('success', 'Product deal created.');
    }

    public function update(Request $request, $id)
    {
        $branchId = BranchHelper::getActiveBranchId();
        $deal = ProductDeal::where('branch_id', $branchId)->findOrFail($id);
        $data = $this->validated($request);

        $imageName = $deal->image;
        if ($request->hasFile('image')) {
            $this->deleteImage($deal->image);
            $imageName = $this->uploadImage($request);
        } elseif ($request->boolean('remove_image')) {
            $this->deleteImage($deal->image);
            $imageName = null;
        }

        $deal->update([
            'name' => $data['name'],
            'image' => $imageName,
            'description' => $data['description'] ?? null,
            'deal_price' => $data['deal_price'],
            'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null,
            'is_active' => $request->boolean('is_active') ? 1 : 0,
        ]);

        $deal->items()->delete();
        $this->syncItems($deal, $data['items']);

        return redirect()->route('product_deals.index')->with('success', 'Product deal updated.');
    }

    public function destroy($id)
    {
        $branchId = BranchHelper::getActiveBranchId();
        $deal = ProductDeal::where('branch_id', $branchId)->findOrFail($id);
        $this->deleteImage($deal->image);
        $deal->items()->delete();
        $deal->delete();

        return redirect()->route('product_deals.index')->with('success', 'Product deal removed.');
    }

    public function toggleStatus($id)
    {
        $branchId = BranchHelper::getActiveBranchId();
        $deal = ProductDeal::where('branch_id', $branchId)->findOrFail($id);
        $deal->is_active = ! $deal->is_active;
        $deal->save();

        return redirect()->back()->with('success', 'Deal status updated.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:150',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:4096',
            'description' => 'nullable|string',
            'deal_price' => 'required|numeric|min:0',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'is_active' => 'nullable|boolean',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|string|max:64',
            'items.*.quantity' => 'nullable|numeric|min:0.01',
        ], [
            'items.required' => 'Add at least one product to the deal.',
            'items.min' => 'Add at least one product to the deal.',
        ]);
    }

    private function syncItems(ProductDeal $deal, array $items): void
    {
        $merged = [];
        foreach ($items as $item) {
            $parsed = \App\Models\ProductVariant::parseSelection($item['product_id'] ?? '');
            $productId = $parsed['product_id'];
            $variantId = $parsed['variant_id'];
            if ($productId <= 0) {
                continue;
            }
            $qty = (float) ($item['quantity'] ?? 1);
            if ($qty <= 0) {
                $qty = 1;
            }
            $key = \App\Models\ProductVariant::encodeSelection($productId, $variantId);
            if (! isset($merged[$key])) {
                $merged[$key] = ['product_id' => $productId, 'variant_id' => $variantId, 'quantity' => 0.0];
            }
            $merged[$key]['quantity'] += $qty;
        }

        foreach ($merged as $entry) {
            $deal->items()->create([
                'product_id' => $entry['product_id'],
                'variant_id' => $entry['variant_id'],
                'quantity' => $entry['quantity'],
            ]);
        }
    }

    private function uploadImage(Request $request): ?string
    {
        if (! $request->hasFile('image')) {
            return null;
        }
        $file = $request->file('image');
        $dir = public_path('uploads/deals');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $filename = time() . '_' . uniqid() . '.' . strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $file->move($dir, $filename);

        return $filename;
    }

    private function deleteImage(?string $filename): void
    {
        if (! $filename) {
            return;
        }
        $path = public_path('uploads/deals/' . $filename);
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
