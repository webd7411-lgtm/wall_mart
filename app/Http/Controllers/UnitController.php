<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
class UnitController extends Controller
{
    public function index()
    {
        $unit = Unit::with('baseUnit')->get();
        $baseUnits = Unit::whereNull('base_unit_id')->orderBy('name')->get();

        return view('admin_panel.unit.index', compact('unit', 'baseUnits'));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'              => 'required|string|max:100|unique:units,name,' . $request->edit_id,
            'short_name'        => 'nullable|string|max:20',
            'base_unit_id'      => 'nullable|integer|exists:units,id',
            'conversion_factor' => 'nullable|numeric|gt:0',
        ]);

        if ($validator->fails()) {
            return ['errors' => $validator->errors()];
        }

        $editId = $request->filled('edit_id') ? (int) $request->edit_id : null;
        $baseUnitId = $request->filled('base_unit_id') ? (int) $request->base_unit_id : null;
        if ($editId && $baseUnitId === $editId) {
            $baseUnitId = null;
        }

        $factor = $baseUnitId
            ? (float) ($request->input('conversion_factor') ?: 1)
            : 1.0;

        if ($editId) {
            $Company = Unit::findOrFail($editId);
            $msg = [
                'success' => 'Unit Updated Successfully',
                'reload'  => true,
            ];
        } else {
            $Company = new Unit();
            $msg = [
                'success'  => 'Unit Created Successfully',
                'redirect' => route('Unit.home'),
            ];
        }

        $Company->name = trim((string) $request->name);
        $Company->short_name = $request->filled('short_name') ? trim((string) $request->short_name) : null;
        $Company->base_unit_id = $baseUnitId;
        $Company->conversion_factor = $factor;
        $Company->save();

        return response()->json($msg);
    }

    public function delete($id)
    {

        $company = Unit::find($id);
        if ($company) {
            $company->delete();
            $msg = [
                'success' => 'Unit Deleted Successfully',
                'reload' =>  route('Unit.home'),
            ];
        } else {
            $msg = ['error' => 'Unit Not Found'];
        }
        return response()->json($msg);
    }
}
