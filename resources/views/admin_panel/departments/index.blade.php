@extends('admin_panel.layout.app')
@section('content')

<style>
    .dept-page {
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
        color: #1e293b;
        padding-bottom: 40px;
    }
    .dept-header {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        padding: 20px 24px;
        border-radius: 16px;
        margin-bottom: 20px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.02);
    }
    .dept-title {
        font-weight: 800;
        font-size: 1.35rem;
        color: #0f172a;
        margin-bottom: 2px;
        letter-spacing: -0.02em;
    }
    .dept-sub { font-size: 0.82rem; color: #64748b; }
    .dept-stat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px 20px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.02);
        display: flex;
        align-items: center;
        gap: 16px;
        height: 100%;
    }
    .dept-stat-icon {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        flex-shrink: 0;
    }
    .dept-stat-val { font-weight: 800; font-size: 1.25rem; color: #0f172a; line-height: 1.2; }
    .dept-stat-lbl { font-size: 0.78rem; color: #64748b; font-weight: 500; }
    .btn-dept-primary {
        background: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%);
        color: #ffffff !important;
        border: none;
        padding: 10px 20px;
        font-size: 0.86rem;
        font-weight: 600;
        border-radius: 10px;
        box-shadow: 0 4px 12px rgba(79, 70, 229, 0.22);
        display: inline-flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
    }
    .dept-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(15, 23, 42, 0.03);
        overflow: hidden;
    }
    .dept-card-header {
        padding: 18px 24px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }
    .dept-table-wrap { overflow-x: auto; }
    .dept-table { width: 100%; margin-bottom: 0; }
    .dept-table thead th {
        background: #f8fafc;
        color: #475569;
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        border-bottom: 1px solid #e2e8f0;
        padding: 14px 20px;
        white-space: nowrap;
    }
    .dept-table tbody td {
        padding: 14px 20px;
        vertical-align: middle;
        font-size: 0.88rem;
        border-bottom: 1px solid #f1f5f9;
    }
    .dept-table tbody tr:hover { background-color: #f8fafc; }
    .dept-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 700;
    }
    .dept-badge.active { background: #ecfdf5; color: #059669; }
    .dept-badge.inactive { background: #fef2f2; color: #dc2626; }
    .dept-badge.count { background: #eef2ff; color: #4f46e5; }
    .dept-action-form { display: inline; }
    .btn-dept-sm {
        border-radius: 8px;
        font-size: 0.78rem;
        font-weight: 600;
        padding: 5px 12px;
    }
    .dept-name-cell {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .dept-thumb {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        object-fit: cover;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        flex-shrink: 0;
    }
    .dept-thumb-placeholder {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        border: 1px dashed #cbd5e1;
        background: #f8fafc;
        color: #94a3b8;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .dept-image-preview-wrap {
        width: 76px;
        height: 76px;
        border-radius: 12px;
        border: 1.5px dashed #cbd5e1;
        background: #f8fafc;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        color: #94a3b8;
        flex-shrink: 0;
    }
    .dept-image-preview-wrap img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    @media (max-width: 768px) {
        .dept-header { flex-direction: column; align-items: stretch !important; }
        .btn-dept-primary { width: 100%; justify-content: center; }
    }
</style>

<div class="dept-page container-fluid px-3 px-md-4 pt-3">

    <div class="dept-header d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
        <div>
            <h3 class="dept-title"><i class="fas fa-sitemap text-primary me-2"></i>Product Departments</h3>
            <div class="dept-sub">Menu aur raw-material departments manage karein (Kitchen, Beverages, Fast Food, Raw Material, etc.)</div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('product') }}" class="btn btn-outline-secondary" style="border-radius:10px; font-weight:600;">
                <i class="fas fa-arrow-left me-1"></i> Products / Menu
            </a>
            @can('products.create')
                <button type="button" class="btn-dept-primary" data-toggle="modal" data-target="#departmentModal" id="btnAddDepartment">
                    <i class="fas fa-plus"></i> Add Department
                </button>
            @endcan
        </div>
    </div>

    @php $printerNames = collect($printers ?? [])->pluck('name')->all(); @endphp

    @if (isset($errors) && $errors->any())
        <div class="alert alert-danger mb-3" style="border-radius:12px;">
            <strong>Please fix the following:</strong>
            <ul class="mb-0 mt-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-md-4">
            <div class="dept-stat-card">
                <div class="dept-stat-icon" style="background:#eef2ff; color:#4f46e5;"><i class="fas fa-sitemap"></i></div>
                <div>
                    <div class="dept-stat-val">{{ $departments->count() }}</div>
                    <div class="dept-stat-lbl">Total Departments</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-md-4">
            <div class="dept-stat-card">
                <div class="dept-stat-icon" style="background:#ecfdf5; color:#059669;"><i class="fas fa-check-circle"></i></div>
                <div>
                    <div class="dept-stat-val">{{ $departments->where('is_active', true)->count() }}</div>
                    <div class="dept-stat-lbl">Active Departments</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="dept-stat-card">
                <div class="dept-stat-icon" style="background:#fffbeb; color:#d97706;"><i class="fas fa-boxes"></i></div>
                <div>
                    <div class="dept-stat-val">{{ $departments->sum('products_count') }}</div>
                    <div class="dept-stat-lbl">Assigned Products / Raw Materials</div>
                </div>
            </div>
        </div>
    </div>

    <div class="dept-card mb-4">
        <div class="dept-card-header">
            <div class="fw-bold text-dark"><i class="fas fa-print me-1 text-muted"></i> KOT Printer Setup (80mm Thermal)</div>
            <div class="text-muted small">USB / Bluetooth printers jo Windows mein installed hain</div>
        </div>
        <div class="p-4">
            @if (!empty($printerError))
                <div class="alert alert-warning mb-3" style="border-radius:10px;">
                    <i class="fas fa-exclamation-triangle me-1"></i> Printer list read nahi ho saki: {{ $printerError }}
                </div>
            @endif
            @if (count($printers ?? []) === 0)
                <div class="alert alert-info mb-3" style="border-radius:10px;">
                    <i class="fas fa-info-circle me-1"></i>
                    Windows par koi printer install/pair nahi mila. Printer ko Windows mein install karein (USB ya Bluetooth), phir is page ko refresh karein. Jab tak printer assign nahi, KOT browser print view mein khulegi.
                </div>
            @endif
            @canany(['products.create', 'products.edit'])
                <form action="{{ route('departments.printer_settings') }}" method="POST" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-12 col-md-6">
                        <label for="defaultPrinterSelect" class="form-label fw-semibold small text-dark mb-1">Default / Fallback KOT Printer</label>
                        <select name="default_printer" id="defaultPrinterSelect" class="form-select" style="border-radius:10px; border:1.5px solid #cbd5e1;">
                            <option value="">-- No default (use browser print) --</option>
                            @foreach ($printers as $printer)
                                <option value="{{ $printer['name'] }}" {{ $defaultPrinter === $printer['name'] ? 'selected' : '' }}>
                                    {{ $printer['name'] }}{{ !empty($printer['is_default']) ? ' (Windows Default)' : '' }}
                                </option>
                            @endforeach
                            @if ($defaultPrinter && !in_array($defaultPrinter, $printerNames, true))
                                <option value="{{ $defaultPrinter }}" selected>{{ $defaultPrinter }} (not found)</option>
                            @endif
                        </select>
                        <small class="text-muted d-block mt-1" style="font-size:0.72rem;">
                            Jis department ka printer assign nahi, uski KOT is printer par jayegi. Khali chhodne par browser print view khulega.
                        </small>
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-primary fw-semibold" style="border-radius:10px; background:linear-gradient(135deg,#4f46e5 0%,#3730a3 100%); border:none;">
                            <i class="fas fa-save me-1"></i> Save Default
                        </button>
                    </div>
                    <div class="col-auto">
                        <button type="button" class="btn btn-outline-dark fw-semibold" id="btnTestDefaultPrinter" style="border-radius:10px;">
                            <i class="fas fa-print me-1"></i> Test Print
                        </button>
                    </div>
                    <div class="col-12"><span id="defaultPrinterStatus" class="small fw-semibold"></span></div>
                </form>
            @else
                <div class="text-muted small">Current default printer: <strong>{{ $defaultPrinter ?: 'Not set' }}</strong></div>
            @endcanany
        </div>
    </div>

    <div class="dept-card">
        <div class="dept-card-header">
            <div class="fw-bold text-dark"><i class="fas fa-list me-1 text-muted"></i> All Departments</div>
            <div class="text-muted small">Showing {{ $departments->count() }} entries</div>
        </div>

        <div class="dept-table-wrap">
            <table class="table dept-table">
                <thead>
                    <tr>
                        <th style="width:80px;">#</th>
                        <th>Department Name</th>
                        <th>Description</th>
                        <th style="width:130px;">Products</th>
                        <th style="width:120px;">Status</th>
                        <th style="min-width:240px;">KOT Printer</th>
                        <th class="text-end" style="width:190px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($departments as $department)
                        <tr>
                            <td><span class="text-muted fw-bold">#{{ $department->id }}</span> <span class="badge bg-light text-dark border ms-1" title="POS Display Order">Order: {{ $department->sort_order !== null ? $department->sort_order : 'Auto' }}</span></td>
                            <td>
                                <div class="dept-name-cell">
                                    @if ($department->image)
                                        <img src="{{ asset('uploads/departments/' . $department->image) }}" alt="{{ $department->name }}" class="dept-thumb">
                                    @else
                                        <span class="dept-thumb-placeholder"><i class="fas fa-image"></i></span>
                                    @endif
                                    <span class="fw-semibold text-dark">{{ $department->name }}</span>
                                </div>
                            </td>
                            <td class="text-muted">{{ $department->description ?: '-' }}</td>
                            <td><span class="dept-badge count"><i class="fas fa-box"></i> {{ $department->products_count }}</span></td>
                            <td>
                                @if($department->is_active)
                                    <span class="dept-badge active"><i class="fas fa-check"></i> Active</span>
                                @else
                                    <span class="dept-badge inactive"><i class="fas fa-ban"></i> Inactive</span>
                                @endif
                            </td>
                            <td>
                                @php $currentPrinter = trim((string) ($department->printer_name ?? '')); @endphp
                                @canany(['products.create', 'products.edit'])
                                    <div class="d-flex align-items-center gap-1">
                                        <select class="form-select form-select-sm dept-printer-select"
                                            data-save-url="{{ route('departments.printer', $department->id) }}"
                                            data-saved="{{ $currentPrinter }}"
                                            style="border-radius:8px; min-width:145px;">
                                            <option value="">Default / Not assigned</option>
                                            @foreach ($printers as $printer)
                                                <option value="{{ $printer['name'] }}" {{ $currentPrinter === $printer['name'] ? 'selected' : '' }}>{{ $printer['name'] }}</option>
                                            @endforeach
                                            @if ($currentPrinter !== '' && !in_array($currentPrinter, $printerNames, true))
                                                <option value="{{ $currentPrinter }}" selected>{{ $currentPrinter }} (not found)</option>
                                            @endif
                                        </select>
                                        <button type="button" class="btn btn-outline-dark btn-dept-sm btn-test-printer" title="Test print on this printer">
                                            <i class="fas fa-print"></i>
                                        </button>
                                    </div>
                                    <span class="small fw-semibold dept-printer-status d-block mt-1"></span>
                                @else
                                    <span class="text-muted">{{ $currentPrinter !== '' ? $currentPrinter : 'Default / Not assigned' }}</span>
                                @endcanany
                            </td>
                            <td class="text-end">
                                @can('products.edit')
                                    <button type="button"
                                        class="btn btn-outline-primary btn-dept-sm btn-edit-department"
                                        data-name="{{ $department->name }}"
                                        data-description="{{ $department->description }}"
                                        data-printer="{{ $department->printer_name }}"
                                        data-sort-order="{{ $department->sort_order !== null ? $department->sort_order : '' }}"
                                        data-image="{{ $department->image ? asset('uploads/departments/' . $department->image) : '' }}"
                                        data-active="{{ $department->is_active ? '1' : '0' }}"
                                        data-update-url="{{ route('departments.update', $department->id) }}">
                                        <i class="fas fa-pencil-alt me-1"></i> Edit
                                    </button>
                                @endcan
                                @canany(['products.delete', 'products.edit'])
                                    <form action="{{ route('departments.destroy', $department->id) }}" method="POST" class="dept-action-form"
                                        onsubmit="return confirm('Delete department {{ addslashes($department->name) }}? Iske products unassigned ho jayenge.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-dept-sm">
                                            <i class="fas fa-trash-alt me-1"></i> Delete
                                        </button>
                                    </form>
                                @endcanany
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="fas fa-sitemap fa-2x mb-3 d-block" style="opacity:.35;"></i>
                                Abhi koi department nahi hai. Pehla department add karein.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Add / Edit Department Modal --}}
<div class="modal fade" id="departmentModal" tabindex="-1" role="dialog" aria-labelledby="departmentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius:16px; overflow:hidden;">
            <div class="modal-header bg-white px-4 py-3 border-bottom">
                <h5 class="modal-title fw-bold text-dark" id="departmentModalLabel">
                    <i class="fas fa-sitemap text-primary me-2"></i><span id="departmentModalTitle">Add Department</span>
                </h5>
                <button type="button" class="close btn-close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="departmentForm" action="{{ route('departments.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="_method" id="departmentMethod" value="">
                <div class="modal-body p-4">
                    <div class="mb-3 d-flex align-items-center gap-3">
                        <div class="dept-image-preview-wrap" id="departmentImagePreviewWrap">
                            <i class="fas fa-image fa-lg"></i>
                        </div>
                        <div class="flex-grow-1">
                            <label class="form-label fw-semibold text-dark small mb-1">Department Picture</label>
                            <input type="file" name="image" id="departmentImage" class="form-control form-control-sm"
                                accept="image/jpg,image/jpeg,image/png,image/webp,image/gif"
                                style="border-radius:10px; border:1.5px solid #cbd5e1;">
                            <small class="text-muted d-block mt-1" style="font-size:0.72rem;">JPG, PNG, WEBP ya GIF (max 2MB). POS par department ke sath dikhegi.</small>
                            <div class="form-check mt-1 d-none" id="departmentRemoveImageWrap">
                                <input class="form-check-input" type="checkbox" name="remove_image" value="1" id="departmentRemoveImage">
                                <label class="form-check-label small text-danger fw-semibold" for="departmentRemoveImage">Remove current picture</label>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-dark small">Department Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="departmentName" class="form-control"
                            placeholder="e.g. Kitchen, Beverages, Fast Food, Raw Material" required maxlength="120"
                            style="border-radius:10px; border:1.5px solid #cbd5e1;">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-dark small">POS Display Order</label>
                        <input type="number" name="sort_order" id="departmentSortOrder" class="form-control"
                            placeholder="Blank = auto (baad me show hoga)" min="0" max="9999" value=""
                            style="border-radius:10px; border:1.5px solid #cbd5e1;">
                        <small class="text-muted" style="font-size:0.72rem;">Chhota number (e.g. 1, 2, 3) POS par pehle show hoga. Khali chhorne par baad me show hoga.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-dark small">Description</label>
                        <textarea name="description" id="departmentDescription" rows="2" class="form-control"
                            placeholder="Optional short note" maxlength="255"
                            style="border-radius:10px; border:1.5px solid #cbd5e1;"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-dark small" for="departmentPrinter">KOT Printer (80mm Thermal)</label>
                        <select name="printer_name" id="departmentPrinter" class="form-select" style="border-radius:10px; border:1.5px solid #cbd5e1;">
                            <option value="">Use default / Not assigned</option>
                            @foreach ($printers as $printer)
                                <option value="{{ $printer['name'] }}">{{ $printer['name'] }}</option>
                            @endforeach
                        </select>
                        <small class="text-muted d-block mt-1" style="font-size:0.72rem;">Is department ki KOT usi printer par jayegi. List Windows mein installed printers ki hai.</small>
                    </div>
                    <div class="form-check">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" id="departmentActive" class="form-check-input" checked>
                        <label class="form-check-label fw-semibold small" for="departmentActive">Active department</label>
                    </div>
                </div>
                <div class="modal-footer bg-light px-4 py-3 border-top">
                    <button type="button" class="btn btn-outline-secondary px-4 fw-semibold" data-dismiss="modal" style="border-radius:8px;">Close</button>
                    <button type="submit" class="btn btn-primary px-4 fw-bold" style="border-radius:8px; background:linear-gradient(135deg,#4f46e5 0%,#3730a3 100%); border:none;">
                        <i class="fas fa-check me-1"></i> <span id="departmentSubmitText">Save Department</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@section('js')
<script>
    (function () {
        var storeUrl = @json(route('departments.store'));
        var form = document.getElementById('departmentForm');
        var methodInput = document.getElementById('departmentMethod');
        var titleEl = document.getElementById('departmentModalTitle');
        var submitText = document.getElementById('departmentSubmitText');
        var imageInput = document.getElementById('departmentImage');
        var previewWrap = document.getElementById('departmentImagePreviewWrap');
        var removeWrap = document.getElementById('departmentRemoveImageWrap');
        var removeCheckbox = document.getElementById('departmentRemoveImage');
        var printerSelect = document.getElementById('departmentPrinter');
        var csrfToken = @json(csrf_token());
        var testPrinterUrl = @json(route('departments.test_printer'));

        function postForm(url, data) {
            var body = new FormData();
            body.append('_token', csrfToken);
            Object.keys(data || {}).forEach(function (key) {
                body.append(key, data[key] === null || data[key] === undefined ? '' : data[key]);
            });
            return fetch(url, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: body,
                credentials: 'same-origin'
            }).then(function (response) {
                return response.json().catch(function () { return {}; }).then(function (json) {
                    return { ok: response.ok, status: response.status, json: json || {} };
                });
            });
        }

        function setStatus(el, message, ok) {
            if (!el) return;
            el.textContent = message || '';
            el.style.color = ok === true ? '#059669' : (ok === false ? '#dc2626' : '#64748b');
        }

        function setPrinterSelectValue(select, value) {
            if (!select) return;
            Array.prototype.slice.call(select.querySelectorAll('option[data-temp="1"]')).forEach(function (opt) {
                opt.remove();
            });
            select.value = value || '';
            if (value && select.value !== value) {
                var opt = document.createElement('option');
                opt.value = value;
                opt.textContent = value + ' (not found)';
                opt.setAttribute('data-temp', '1');
                opt.selected = true;
                select.appendChild(opt);
            }
        }

        function setPreview(url) {
            if (!previewWrap) return;
            if (url) {
                previewWrap.innerHTML = '<img src="' + url + '" alt="Department picture">';
            } else {
                previewWrap.innerHTML = '<i class="fas fa-image fa-lg"></i>';
            }
        }

        function resetForm() {
            if (!form) return;
            form.reset();
            form.action = storeUrl;
            methodInput.value = '';
            document.getElementById('departmentName').value = '';
            document.getElementById('departmentDescription').value = '';
            document.getElementById('departmentSortOrder').value = '';
            if (printerSelect) setPrinterSelectValue(printerSelect, '');
            document.getElementById('departmentActive').checked = true;
            if (removeWrap) removeWrap.classList.add('d-none');
            if (removeCheckbox) removeCheckbox.checked = false;
            setPreview('');
            titleEl.textContent = 'Add Department';
            submitText.textContent = 'Save Department';
        }

        if (imageInput) {
            imageInput.addEventListener('change', function () {
                var file = this.files && this.files[0];
                if (!file) {
                    setPreview('');
                    return;
                }
                if (removeCheckbox) removeCheckbox.checked = false;
                var reader = new FileReader();
                reader.onload = function (e) {
                    setPreview(e.target.result);
                };
                reader.readAsDataURL(file);
            });
        }

        var addBtn = document.getElementById('btnAddDepartment');
        if (addBtn) {
            addBtn.addEventListener('click', resetForm);
        }

        document.querySelectorAll('.btn-edit-department').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (!form) return;
                form.reset();
                form.action = btn.dataset.updateUrl;
                methodInput.value = 'PUT';
                document.getElementById('departmentName').value = btn.dataset.name || '';
                document.getElementById('departmentDescription').value = btn.dataset.description || '';
                document.getElementById('departmentSortOrder').value = btn.dataset.sortOrder !== undefined ? btn.dataset.sortOrder : '';
                if (printerSelect) setPrinterSelectValue(printerSelect, btn.dataset.printer || '');
                document.getElementById('departmentActive').checked = btn.dataset.active === '1';
                var img = btn.dataset.image || '';
                setPreview(img);
                if (removeCheckbox) removeCheckbox.checked = false;
                if (removeWrap) removeWrap.classList.toggle('d-none', !img);
                titleEl.textContent = 'Edit Department';
                submitText.textContent = 'Update Department';
                if (window.jQuery && jQuery('#departmentModal').modal) {
                    jQuery('#departmentModal').modal('show');
                }
            });
        });

        // Inline per-department printer assignment
        document.querySelectorAll('.dept-printer-select').forEach(function (select) {
            select.addEventListener('change', function () {
                var row = select.closest('td');
                var rowStatus = row ? row.querySelector('.dept-printer-status') : null;
                var newValue = select.value || '';
                select.disabled = true;
                setStatus(rowStatus, 'Saving...', null);
                postForm(select.dataset.saveUrl, { printer_name: newValue }).then(function (result) {
                    if (result.ok && result.json.status === 'success') {
                        select.dataset.saved = newValue;
                        setStatus(rowStatus, result.json.message || 'Printer saved.', true);
                    } else {
                        select.value = select.dataset.saved || '';
                        setStatus(rowStatus, result.json.message || 'Printer save nahi hua.', false);
                    }
                }).catch(function () {
                    select.value = select.dataset.saved || '';
                    setStatus(rowStatus, 'Network error: printer save nahi hua.', false);
                }).finally(function () {
                    select.disabled = false;
                });
            });
        });

        function runTestPrint(printer, statusEl, button) {
            printer = (printer || '').trim();
            if (!printer) {
                setStatus(statusEl, 'Pehle printer select karein.', false);
                return;
            }
            if (button) button.disabled = true;
            setStatus(statusEl, 'Test print bheja ja raha hai...', null);
            postForm(testPrinterUrl, { printer_name: printer }).then(function (result) {
                if (result.ok && result.json.status === 'success') {
                    setStatus(statusEl, result.json.message || 'Test print sent.', true);
                } else {
                    setStatus(statusEl, result.json.message || 'Test print failed.', false);
                }
            }).catch(function () {
                setStatus(statusEl, 'Network error: test print failed.', false);
            }).finally(function () {
                if (button) button.disabled = false;
            });
        }

        document.querySelectorAll('.btn-test-printer').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var cell = btn.closest('td');
                var select = cell ? cell.querySelector('.dept-printer-select') : null;
                var statusEl = cell ? cell.querySelector('.dept-printer-status') : null;
                runTestPrint(select ? select.value : '', statusEl, btn);
            });
        });

        var defaultTestBtn = document.getElementById('btnTestDefaultPrinter');
        if (defaultTestBtn) {
            defaultTestBtn.addEventListener('click', function () {
                var defaultSelect = document.getElementById('defaultPrinterSelect');
                runTestPrint(defaultSelect ? defaultSelect.value : '', document.getElementById('defaultPrinterStatus'), defaultTestBtn);
            });
        }

        if (window.jQuery) {
            jQuery('#departmentModal').on('show.bs.modal', function (e) {
                if (e.relatedTarget && e.relatedTarget.id === 'btnAddDepartment') {
                    resetForm();
                }
            });
            jQuery('#departmentModal').on('hidden.bs.modal', function () {
                if (document.activeElement) document.activeElement.blur();
            });
        }
    })();
</script>
@endsection
