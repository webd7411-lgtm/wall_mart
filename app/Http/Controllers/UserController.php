<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Branch;
use App\Models\Role;
use App\Helpers\BranchHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class UserController extends Controller
{
    public function index()
    {
        $currentBranchId = BranchHelper::getActiveBranchId();

        $users = User::with('branch')
            ->where('email', '!=', 'superadmin@example.com')
            ->where('branch_id', $currentBranchId)
            ->get();

        $allRoles = Role::with('branch')
            ->where(function ($q) use ($currentBranchId) {
                $q->whereNull('branch_id')->orWhere('branch_id', $currentBranchId);
            })
            ->orderBy('name', 'ASC')
            ->get();

        $currentBranch = BranchHelper::getActiveBranch();

        return view('admin_panel.users.users', compact(['users', 'allRoles', 'currentBranchId', 'currentBranch']));
    }

    public function store(Request $request)
    {
        $editId = $request->edit_id ?? null;
        $passwordRule = $editId ? 'nullable' : 'required';
        $currentBranchId = BranchHelper::getActiveBranchId();

        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'email' => 'required|unique:users,email,'.$editId,
            'password' => $passwordRule,
            'branch_id' => 'nullable|exists:branches,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()]);
        }

        if (! empty($editId)) {
            $user = User::findOrFail($editId);

            $msg = [
                'success' => 'User Updated Successfully',
                'reload' => true,
            ];
        } else {
            $user = new User;
            $msg = [
                'success' => 'User Created Successfully',
                'redirect' => route('users.index'),
            ];
        }

        $user->name = $request->name;
        $user->email = $request->email;
        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        $user->branch_id = $currentBranchId;

        $user->save();

        // Safely sync roles under user's branch context
        $user->syncUserRoles($request->roles ?? [], $user->branch_id);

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
        $user = User::findOrFail($id);

        $user->delete();

        return redirect()->route('users.index')->with('success', 'User deleted successfully.');

    }

    public function updateRoles(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'edit_id' => 'required|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()]);
        }

        $user = User::findOrFail($request->edit_id);

        // Safely sync roles under user's branch context
        $user->syncUserRoles($request->roles ?? [], $user->branch_id);

        return response()->json(['success' => 'User roles updated successfully!', 'reload' => true]);
    }
}
