<?php

namespace App\Http\Controllers;

use App\Helpers\BranchHelper;
use App\Models\OrderDeal;
use Illuminate\Http\Request;

class RestaurantOrderDealController extends Controller
{
    public function index()
    {
        $branchId = BranchHelper::getActiveBranchId();
        $deals = OrderDeal::where('branch_id', $branchId)->orderByDesc('id')->get();
        return view('admin_panel.restaurant.deals.index', compact('deals'));
    }

    public function store(Request $request)
    {
        $branchId = BranchHelper::getActiveBranchId();
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'description' => 'nullable|string',
            'discount_type' => 'required|in:percent,fixed',
            'discount_value' => 'required|numeric|min:0',
            'min_order_amount' => 'nullable|numeric|min:0',
            'is_active' => 'nullable|boolean',
        ]);
        OrderDeal::create([
            'branch_id' => $branchId,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'discount_type' => $data['discount_type'],
            'discount_value' => $data['discount_value'],
            'min_order_amount' => $data['min_order_amount'] ?? 0,
            'is_active' => $request->boolean('is_active', true) ? 1 : 0,
        ]);
        return redirect()->route('restaurant.deals.index')->with('success', 'Order deal created.');
    }

    public function update(Request $request, $id)
    {
        $branchId = BranchHelper::getActiveBranchId();
        $deal = OrderDeal::where('branch_id', $branchId)->findOrFail($id);
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'description' => 'nullable|string',
            'discount_type' => 'required|in:percent,fixed',
            'discount_value' => 'required|numeric|min:0',
            'min_order_amount' => 'nullable|numeric|min:0',
            'is_active' => 'nullable|boolean',
        ]);
        $deal->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'discount_type' => $data['discount_type'],
            'discount_value' => $data['discount_value'],
            'min_order_amount' => $data['min_order_amount'] ?? 0,
            'is_active' => $request->boolean('is_active') ? 1 : 0,
        ]);
        return redirect()->route('restaurant.deals.index')->with('success', 'Order deal updated.');
    }

    public function destroy($id)
    {
        $branchId = BranchHelper::getActiveBranchId();
        $deal = OrderDeal::where('branch_id', $branchId)->findOrFail($id);
        $deal->delete();
        return redirect()->route('restaurant.deals.index')->with('success', 'Order deal removed.');
    }
}
