<?php

namespace App\Http\Controllers;

use App\Helpers\BranchHelper;
use App\Models\Waiter;
use Illuminate\Http\Request;

class RestaurantWaiterController extends Controller
{
    public function index()
    {
        $branchId = BranchHelper::getActiveBranchId();
        $waiters = Waiter::where('branch_id', $branchId)->orderBy('name')->get();
        return view('admin_panel.restaurant.waiters.index', compact('waiters'));
    }

    public function store(Request $request)
    {
        $branchId = BranchHelper::getActiveBranchId();
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'nullable|string|max:30',
            'commission_rate' => 'nullable|numeric|min:0|max:100',
            'is_active' => 'nullable|boolean',
        ]);
        Waiter::create([
            'branch_id' => $branchId,
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'commission_rate' => $data['commission_rate'] ?? 0,
            'is_active' => $request->has('is_active') ? 1 : 1,
        ]);
        return redirect()->route('restaurant.waiters.index')->with('success', 'Waiter added successfully.');
    }

    public function update(Request $request, $id)
    {
        $branchId = BranchHelper::getActiveBranchId();
        $waiter = Waiter::where('branch_id', $branchId)->findOrFail($id);
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'nullable|string|max:30',
            'commission_rate' => 'nullable|numeric|min:0|max:100',
            'is_active' => 'nullable|boolean',
        ]);
        $waiter->update([
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'commission_rate' => $data['commission_rate'] ?? 0,
            'is_active' => $request->boolean('is_active') ? 1 : 0,
        ]);
        return redirect()->route('restaurant.waiters.index')->with('success', 'Waiter updated.');
    }

    public function destroy($id)
    {
        $branchId = BranchHelper::getActiveBranchId();
        $waiter = Waiter::where('branch_id', $branchId)->findOrFail($id);
        $waiter->delete();
        return redirect()->route('restaurant.waiters.index')->with('success', 'Waiter removed.');
    }
}
