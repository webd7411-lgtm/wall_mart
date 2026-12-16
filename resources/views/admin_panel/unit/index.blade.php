 @extends('admin_panel.layout.app')
 @section('content')
     <div class="main-content">
         <div class="main-content-inner">
             <div class="container">
                 <div class="row">
                     <div class="col-lg-12">
                         <div class="d-flex justify-content-between align-items-center mb-3">
                             <h3>Units</h3>
                             @can('units.create')
                                 <button type="button" class="btn btn-primary" data-toggle="modal"
                                     data-target="#exampleModal" id="reset">Create</button>
                             @endcan
                         </div>
                         <div class="border mt-1 shadow rounded " style="background-color: white;">
                             <div class="col-lg-12 m-auto">
                                 <div class="table-responsive mt-5 mb-5 ">
                                     <table id="default-datatable" class="table ">
                                         <thead class="text-center">
                                            <tr>
                                                <th class="text-center">Id</th>
                                                <th class="text-center">Name</th>
                                                <th class="text-center">Short Name</th>
                                                <th class="text-center">Base Unit</th>
                                                <th class="text-center">Conversion</th>
                                                <th class="text-center">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody class="text-center">
                                            @foreach ($unit as $company)
                                                <tr>
                                                    <td class="id">{{ $company->id }}</td>
                                                    <td class="name">{{ $company->name }}</td>
                                                    <td class="short_name">{{ $company->short_name ?? '-' }}</td>
                                                    <td>{{ optional($company->baseUnit)->name ?? 'Base Unit' }}</td>
                                                    <td>
                                                        @if($company->baseUnit)
                                                            1 {{ $company->short_name ?: $company->name }} = {{ rtrim(rtrim(number_format((float) $company->conversion_factor, 4, '.', ''), '0'), '.') }} {{ $company->baseUnit->short_name ?: $company->baseUnit->name }}
                                                        @else
                                                            1 (Base)
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <span class="d-none unit-meta"
                                                            data-short="{{ $company->short_name }}"
                                                            data-base="{{ $company->base_unit_id }}"
                                                            data-factor="{{ $company->conversion_factor ?? 1 }}"></span>
                                                        @include('admin_panel.partials.action_buttons', [
                                                            'editRoute' => route('store.Unit'),
                                                            'deleteRoute' => route('delete.Unit', $company->id),
                                                            'editIsLink' => false,
                                                            'permissions' => [
                                                                'edit' => 'units.edit',
                                                                'delete' => 'units.delete',
                                                            ],
                                                            'dataId' => $company->id,
                                                        ])
                                                    </td>
                                                </tr>
                                            @endforeach
                                         </tbody>
                                     </table>
                                 </div>

                             </div>

                         </div>
                     </div>

                 </div>
             </div>
         </div>
     </div>
     </div>
     </div>

     <div class="modal fade" id="exampleModal" tabindex="-1" aria-labelledby="exampleModalLabel" >
         <div class="modal-dialog">
             <div class="modal-content">
                 <div class="modal-header">
                     <h5 class="modal-title" id="exampleModalLabel">Add Units</h5>
                 </div>
                 <div class="modal-body">
                     <form class="myform" action="{{ route('store.Unit') }}" method="POST">
                         @csrf
                         <input type="hidden" name="edit_id" id="id" />
                        <div class="mb-3">
                            <label for="name" class="form-label">Unit Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" id="name" placeholder="e.g. Kilogram, Gram, Carton" required />
                        </div>
                        <div class="mb-3">
                            <label for="short_name" class="form-label">Short Code</label>
                            <input type="text" name="short_name" class="form-control" id="short_name" placeholder="e.g. kg, gm, ctn, pcs" maxlength="20" />
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label for="base_unit_id" class="form-label">Base Unit (Optional)</label>
                                <select name="base_unit_id" id="base_unit_id" class="form-control">
                                    <option value="">-- This is a Base Unit --</option>
                                    @foreach($baseUnits as $bu)
                                        <option value="{{ $bu->id }}">{{ $bu->name }}{{ $bu->short_name ? ' (' . $bu->short_name . ')' : '' }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="conversion_factor" class="form-label">1 Unit = X Base</label>
                                <input type="number" step="0.0001" min="0.0001" name="conversion_factor" id="conversion_factor" class="form-control" value="1" />
                            </div>
                        </div>
                 </div>
                 <div class="modal-footer">
                     <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                     @can('units.create')
                         <input type="submit" class="btn btn-primary save-btn">
                     @endcan
                 </div>
                 </form>
             </div>
         </div>
     </div>
     <!-- DataTable CSS -->
    

     <!-- jQuery -->
     <script src="{{ asset('assets/js/jquery.min.js') }}"></script>
<!-- DataTable JS -->
     
     
     <script src="{{ asset('assets/js/jquery.min.js') }}"></script>
<script src="{{ asset('assets/js/mycode.js') }}"></script>
     <script>
        // Fix ARIA focus warning on modal close
        $('.modal').on('hide.bs.modal', function () {
            if (document.activeElement) {
                document.activeElement.blur();
            }
        });

         $(document).on('submit', '.myform', function(e) {
             e.preventDefault();
             var formdata = new FormData(this);
             url = $(this).attr('action');
             method = $(this).attr('method');
             $(this).find(':submit').attr('disabled', true);
             myAjax(url, formdata, method);
         });
         $(document).on('click', '#reset', function() {
             $('#id').val('');
             $('#name').val('');
             $('#short_name').val('');
             $('#base_unit_id').val('');
             $('#conversion_factor').val('1');
         });
         $(document).on('click', '.edit-btn', function() {

             var tr = $(this).closest("tr");
             var id = tr.find(".id").text().trim();
             var name = tr.find(".name").text().trim();
             var meta = tr.find(".unit-meta");
             $('#id').val(id);
             $('#name').val(name);
             $('#short_name').val(meta.data('short') || '');
             $('#base_unit_id').val(meta.data('base') || '');
             $('#conversion_factor').val(meta.data('factor') || '1');
             $("#exampleModal").modal("show");


         });
     </script>
     <script>
        // Fix ARIA focus warning on modal close
        $('.modal').on('hide.bs.modal', function () {
            if (document.activeElement) {
                document.activeElement.blur();
            }
        });

         $(document).ready(function() {
             $('#default-datatable').DataTable({
                 "pageLength": 10,
                 "lengthMenu": [5, 10, 25, 50, 100],
                 "order": [
                     [0, 'desc']
                 ],
                 "language": {
                     "search": "Search Category:",
                     "lengthMenu": "Show _MENU_ entries"
                 }
             });
         });
     </script>
 @endsection
