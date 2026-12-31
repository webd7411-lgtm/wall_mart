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
    private function isCurrentUserSuperAdmin(): bool
    {
        $u = auth()->user();
        if (! $u) {
            return false;
        }
        if ($u->id === 1 || $u->email === 'superadmin@example.com') {
            return true;
        }
        return \Illuminate\Support\Facades\DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.model_id', $u->id)
            ->whereIn('roles.name', ['Super Admin', 'superAdmin'])
            ->exists();
    }

    private function isProtectedSuperAdminRole(Role $role): bool
    {
        return in_array(strtolower(trim($role->name)), ['super admin', 'superadmin'], true);
    }

    public function index()
    {
        $activeBranchId = BranchHelper::getActiveBranchId();
        $rolesQuery = Role::with('branch')->orderBy('name', "ASC");

        $rolesQuery->where(function ($q) use ($activeBranchId) {
            $q->whereNull('branch_id')->orWhere('branch_id', $activeBranchId);
        });

        $roles = $rolesQuery->get();
        $currentBranch = BranchHelper::getActiveBranch();
        $allPermissions = Permission::orderBy('name', 'ASC')->get();

        return view('admin_panel.roles.role', compact(['roles', 'allPermissions', 'activeBranchId', 'currentBranch']));
    }

    public function store(Request $request)
    {
        $editId = $request->edit_id ?? null;
        $activeBranchId = BranchHelper::getActiveBranchId();
        
        $branchId = $activeBranchId;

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
            if ($this->isProtectedSuperAdminRole($role)) {
                return response()->json([
                    'errors' => ['name' => ['Super Admin role cannot be renamed or modified.']]
                ], 403);
            }
            $msg = [
                'success' => 'Role Updated Successfully',
                'reload' => true
            ];
        } else {
            if (in_array(strtolower(trim((string) $request->name)), ['super admin', 'superadmin'], true) && ! $this->isCurrentUserSuperAdmin()) {
                return response()->json([
                    'errors' => ['name' => ['Only Super Admin can create this role name.']]
                ], 403);
            }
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

        if ($this->isProtectedSuperAdminRole($role)) {
            return redirect()->route('roles.index')->with('error', 'Super Admin role cannot be deleted.');
        }

        $assignedUsersCount = \Illuminate\Support\Facades\DB::table('model_has_roles')
            ->where('role_id', $role->id)
            ->count();
        if ($assignedUsersCount > 0) {
            return redirect()->route('roles.index')->with('error', "Cannot delete role '{$role->name}' because {$assignedUsersCount} user(s) are currently assigned to it.");
        }

        $role->delete();

        return redirect()->route('roles.index')->with('success', 'Role deleted successfully.');
    }

    public function editPermissions(string $id)
    {
        $role = Role::with('branch')->findOrFail($id);
        if ($this->isProtectedSuperAdminRole($role) && ! $this->isCurrentUserSuperAdmin()) {
            abort(403, 'Only Super Admin can edit Super Admin role permissions.');
        }
        $currentBranch = BranchHelper::getActiveBranch();

        $allPermissions = Permission::orderBy('name', 'ASC')->get();

        $assignedPermissions = $role->getPermissionNames()->toArray();

        return view('admin_panel.roles.edit_permissions', compact(
            'role',
            'allPermissions',
            'assignedPermissions',
            'currentBranch'
        ));
    }

    public function updatePermissions(Request $request)
    {
        $role = Role::findOrFail($request->edit_id);
        if ($this->isProtectedSuperAdminRole($role) && ! $this->isCurrentUserSuperAdmin()) {
            abort(403, 'Only Super Admin can update Super Admin role permissions.');
        }

        // Assign new permissions (by name)
        $role->syncPermissions($request->permissions ?? []);

        return redirect()->route('roles.index')->with('success', 'Role permissions updated successfully!');
    }
}
