<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Branch;
use App\Models\Role;
use App\Helpers\BranchHelper;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;

class RoleController extends Controller
{
    public function index()
    {
        $activeBranchId = BranchHelper::getActiveBranchId();
        $rolesQuery = Role::with('branch')->orderBy('name', "ASC");

        if ($activeBranchId) {
            $rolesQuery->where(function ($q) use ($activeBranchId) {
                $q->whereNull('branch_id')->orWhere('branch_id', $activeBranchId);
            });
            $branches = Branch::where('id', $activeBranchId)->where('status', 1)->get();
        } else {
            $branches = Branch::where('status', 1)->get();
        }

        $roles = $rolesQuery->get();
        $currentBranch = BranchHelper::getActiveBranch();
        $branchType = $currentBranch ? $currentBranch->type : null;

        // Strictly filter permissions for the current branch type
        $allPermissions = Permission::orderBy('name', 'ASC')->get()->filter(function ($p) use ($branchType) {
            return BranchHelper::isPermissionAllowedForBranchType($p->name, $branchType);
        })->values();

        return view('admin_panel.roles.role', compact(['roles', 'allPermissions', 'branches', 'activeBranchId', 'currentBranch']));
    }

    public function store(Request $request)
    {
        $editId = $request->edit_id ?? null;
        $activeBranchId = BranchHelper::getActiveBranchId();
        
        // If active branch is set, force the role to that branch
        // If in All Branches mode, use the selected branch_id from form (or null for global)
        $branchId = $activeBranchId ? $activeBranchId : ($request->filled('branch_id') ? (int) $request->branch_id : null);

        $validator = Validator::make($request->all(), [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('roles', 'name')->where(function ($query) use ($branchId) {
                    return $branchId ? $query->where('branch_id', $branchId) : $query->whereNull('branch_id');
                })->ignore($editId)
            ],
            'branch_id' => 'nullable|exists:branches,id',
        ], [
            'name.unique' => 'A role with this name already exists for the selected branch/global scope.'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()]);
        }

        if (!empty($editId)) {
            $role = Role::findOrFail($editId);
            $msg = [
                'success' => 'Role Updated Successfully',
                'reload' => true
            ];
        } else {
            $role = new Role();
            $role->guard_name = 'web';
            $msg = [
                'success' => 'Role Created Successfully',
                'redirect' => route('roles.index')
            ];
        }

        $role->name = $request->name;
        $role->branch_id = $branchId;
        $role->save();

        return response()->json($msg);
    }

    /**
     * Display the specified resource.
     */

    /**
     * Remove the specified resource from storage.
     */
    public function delete(string $id)
    {
        $role = Role::findOrFail($id);

        if (strtolower(trim($role->name)) === 'super admin') {
            return redirect()->route('roles.index')->with('error', 'Super Admin role cannot be deleted.');
        }

        $role->delete();

        return redirect()->route('roles.index')->with('success', 'Role deleted successfully.');
    }

    public function editPermissions(string $id)
    {
        $role = Role::with('branch')->findOrFail($id);
        $currentBranch = BranchHelper::getActiveBranch();
        $branchType = $role->branch?->type ?: ($currentBranch?->type ?: null);

        $allPermissions = Permission::orderBy('name', 'ASC')->get()->filter(function ($p) use ($branchType) {
            return BranchHelper::isPermissionAllowedForBranchType($p->name, $branchType);
        })->values();

        $assignedPermissions = $role->getPermissionNames()->toArray();

        return view('admin_panel.roles.edit_permissions', compact(
            'role',
            'allPermissions',
            'assignedPermissions',
            'branchType',
            'currentBranch'
        ));
    }

    public function updatePermissions(Request $request)
    {
        $role = Role::findOrFail($request->edit_id);

        // Assign new permissions (by name)
        $role->syncPermissions($request->permissions ?? []);

        return redirect()->route('roles.index')->with('success', 'Role permissions updated successfully!');
    }
}
