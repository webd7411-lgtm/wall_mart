<?php

namespace App\Http\Controllers;

use App\Helpers\BranchHelper;
use App\Models\RestaurantClocking;
use App\Models\RestaurantShift;
use App\Models\User;
use Illuminate\Http\Request;

class RestaurantStaffController extends Controller
{
    public function clockingIndex()
    {
        $branchId = BranchHelper::getActiveBranchId();
        $shifts = RestaurantShift::where('branch_id', $branchId)->orderBy('start_time')->get();
        $staff = User::where('branch_id', $branchId)->orderBy('name')->get();
        $clockings = RestaurantClocking::with('shift')
            ->where('branch_id', $branchId)->latest('id')->limit(50)->get();
        return view('admin_panel.restaurant.staff.clocking', compact('shifts', 'staff', 'clockings'));
    }

    public function clockIn(Request $request)
    {
        $branchId = BranchHelper::getActiveBranchId();
        $data = $request->validate([
            'user_id' => 'nullable|integer',
            'employee_name' => 'required|string|max:150',
            'shift_id' => 'nullable|integer',
            'notes' => 'nullable|string|max:255',
        ]);
        RestaurantClocking::create([
            'branch_id' => $branchId,
            'user_id' => $data['user_id'] ?? null,
            'employee_name' => $data['employee_name'],
            'shift_id' => $data['shift_id'] ?? null,
            'date' => now()->toDateString(),
            'clock_in' => now(),
            'notes' => $data['notes'] ?? null,
        ]);
        return back()->with('success', 'Employee clocked in.');
    }

    public function clockOut($id)
    {
        $branchId = BranchHelper::getActiveBranchId();
        $row = RestaurantClocking::where('branch_id', $branchId)->findOrFail($id);
        $row->update(['clock_out' => now()]);
        return back()->with('success', 'Employee clocked out.');
    }

    public function shiftsIndex()
    {
        $branchId = BranchHelper::getActiveBranchId();
        $shifts = RestaurantShift::where('branch_id', $branchId)->orderBy('start_time')->get();
        return view('admin_panel.restaurant.staff.shifts', compact('shifts'));
    }

    public function shiftsStore(Request $request)
    {
        $branchId = BranchHelper::getActiveBranchId();
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'start_time' => 'nullable',
            'end_time' => 'nullable',
        ]);
        RestaurantShift::create([
            'branch_id' => $branchId,
            'name' => $data['name'],
            'start_time' => $data['start_time'] ?? null,
            'end_time' => $data['end_time'] ?? null,
            'is_active' => 1,
        ]);
        return back()->with('success', 'Shift added.');
    }

    public function shiftsDestroy($id)
    {
        $branchId = BranchHelper::getActiveBranchId();
        RestaurantShift::where('branch_id', $branchId)->findOrFail($id)->delete();
        return back()->with('success', 'Shift deleted.');
    }
}
