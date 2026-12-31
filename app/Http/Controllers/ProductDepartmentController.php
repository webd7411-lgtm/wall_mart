<?php

namespace App\Http\Controllers;

use App\Helpers\BranchHelper;
use App\Models\ProductDepartment;
use App\Services\KotPrintService;
use App\Services\PrinterService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ProductDepartmentController extends Controller
{
    public function index()
    {
        $departments = ProductDepartment::withCount('products')
            ->orderByRaw('sort_order IS NULL ASC')
            ->orderBy('sort_order', 'asc')
            ->orderBy('name', 'asc')
            ->get();

        $printerService = app(PrinterService::class);
        $printers = [];
        $printerError = '';
        try {
            $printers = $printerService->listPrinters();
        } catch (\Throwable $e) {
            $printerError = $e->getMessage();
        }
        $defaultPrinter = $printerService->defaultPrinter();

        return view('admin_panel.departments.index', compact('departments', 'printers', 'printerError', 'defaultPrinter'));
    }

    public function store(Request $request)
    {
        $branchId = BranchHelper::getActiveBranchId();
        $editId = $request->filled('edit_id') ? (int) $request->edit_id : null;

        $validator = Validator::make($request->all(), [
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('product_departments', 'name')
                    ->where('branch_id', $branchId)
                    ->ignore($editId),
            ],
            'description' => 'nullable|string|max:255',
            'printer_name' => 'nullable|string|max:150',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:2048',
            'sort_order' => 'nullable|integer|min:0|max:9999',
            'remove_image' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $validator->errors()->first(),
                    'errors' => $validator->errors(),
                ], 422);
            }

            return redirect()->back()->withErrors($validator)->withInput();
        }

        $department = null;
        if ($editId) {
            $department = ProductDepartment::findOrFail($editId);
        }

        $imageName = $department?->image;
        if ($request->hasFile('image')) {
            $this->deleteDepartmentImage($imageName);
            $imageName = $this->storeDepartmentImage($request);
        } elseif ($request->boolean('remove_image')) {
            $this->deleteDepartmentImage($imageName);
            $imageName = null;
        }

        $data = [
            'name' => trim($request->name),
            'description' => $request->filled('description') ? trim($request->description) : null,
            'printer_name' => $request->filled('printer_name') ? trim((string) $request->printer_name) : null,
            'image' => $imageName,
            'sort_order' => $request->filled('sort_order') ? (int) $request->sort_order : null,
            'is_active' => $request->has('is_active') ? (bool) $request->is_active : true,
        ];

        if ($department) {
            $department->update($data);
            $message = 'Department updated successfully.';
        } else {
            $data['branch_id'] = $branchId;
            ProductDepartment::create($data);
            $message = 'Department created successfully.';
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => $message,
            ]);
        }

        return redirect()->route('departments.index')->with('success', $message);
    }

    public function update(Request $request, $id)
    {
        $request->merge(['edit_id' => $id]);

        return $this->store($request);
    }

    public function updatePrinter(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'printer_name' => 'nullable|string|max:150',
        ]);

        if ($validator->fails()) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $validator->errors()->first(),
                ], 422);
            }

            return redirect()->back()->withErrors($validator)->withInput();
        }

        $department = ProductDepartment::findOrFail($id);
        $department->printer_name = $request->filled('printer_name') ? trim((string) $request->printer_name) : null;
        $department->save();

        $message = 'Printer saved for ' . $department->name . '.';
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['status' => 'success', 'message' => $message]);
        }

        return redirect()->route('departments.index')->with('success', $message);
    }

    public function updatePrinterSettings(Request $request, PrinterService $printers)
    {
        $validator = Validator::make($request->all(), [
            'default_printer' => 'nullable|string|max:150',
        ]);

        if ($validator->fails()) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $validator->errors()->first(),
                ], 422);
            }

            return redirect()->back()->withErrors($validator)->withInput();
        }

        $printers->setDefaultPrinter($request->filled('default_printer') ? trim((string) $request->default_printer) : null);
        $message = 'Default KOT printer saved.';

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['status' => 'success', 'message' => $message]);
        }

        return redirect()->route('departments.index')->with('success', $message);
    }

    public function testPrinter(Request $request, KotPrintService $kotPrint)
    {
        $validator = Validator::make($request->all(), [
            'printer_name' => 'required|string|max:150',
            'department_id' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'message' => $validator->errors()->first()], 422);
        }

        $printer = trim((string) $request->printer_name);
        $result = $kotPrint->testPrinter($printer);

        if (! empty($result['success'])) {
            return response()->json([
                'status' => 'success',
                'message' => 'Test print sent to "' . $printer . '".',
            ]);
        }

        return response()->json([
            'status' => 'error',
            'message' => 'Print failed: ' . ($result['error'] ?: 'Unknown printer error.'),
        ], 422);
    }

    public function destroy($id)
    {
        $department = ProductDepartment::findOrFail($id);
        $imageName = $department->image;

        DB::transaction(function () use ($department) {
            // Keep products, just unassign them from the deleted department.
            \App\Models\Product::withoutBranch()
                ->where('department_id', $department->id)
                ->update(['department_id' => null]);

            $department->delete();
        });

        $this->deleteDepartmentImage($imageName);

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Department deleted successfully.',
            ]);
        }

        return redirect()->route('departments.index')->with('success', 'Department deleted successfully.');
    }

    private function storeDepartmentImage(Request $request): ?string
    {
        if (! $request->hasFile('image')) {
            return null;
        }

        $file = $request->file('image');
        $filename = time() . '_' . uniqid() . '.' . strtolower($file->getClientOriginalExtension());
        $destination = public_path('uploads/departments');
        if (! is_dir($destination)) {
            @mkdir($destination, 0775, true);
        }
        $file->move($destination, $filename);

        return $filename;
    }

    private function deleteDepartmentImage(?string $imageName): void
    {
        if (! $imageName) {
            return;
        }

        $path = public_path('uploads/departments/' . $imageName);
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
