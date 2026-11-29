@extends('layouts.backend.app')

@section('title','Admin | Employees')

@push('css')
    <!-- JQuery DataTable Css -->
    <link href="{{ asset('backend/plugins/jquery-datatable/skin/bootstrap/css/dataTables.bootstrap.css') }}" rel="stylesheet">
    <link href="{{ asset('backend/js/pages/tables/buttons.dataTables.min.css') }}" rel="stylesheet">
    <style>
        .table td{
            vertical-align: middle !important;
        }
        .status-badge{
            display:inline-block;
            padding:4px 10px;
            border-radius:12px;
            font-size:12px;
            font-weight:600;
            white-space:nowrap;
        }
        .status-badge.active{ background:#e8f5e9; color:#2e7d32; }
        .status-badge.inactive{ background:#ffebee; color:#c62828; }
        tr.employee-inactive td{ opacity:.65; }
        tr.employee-inactive td:last-child{ opacity:1; }
        .employee-counts .badge{ margin-left:6px; }
        .employee-counts .badge.bg-green{ background:#4caf50; }
        .employee-counts .badge.bg-red{ background:#f44336; }
        .status-modal-submit[disabled]{ opacity:.7; cursor:wait; }
        tr.status-flash td{ transition: background-color 1.2s ease; background-color:#fff8e1 !important; }
    </style>
@endpush
@section('content')
<div class="container-fluid">
    <div class="block-header">
        <a href="{{ route('employees.create') }}" class="btn btn-primary waves-effect pull-right" style="margin-bottom:10px;" >
            <i class="material-icons">add</i>
            <span>Add New Employee</span>
        </a>

    </div>
    <!-- Exportable Table -->
    <div class="row clearfix">
        <div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
            <div class="card">
                <div class="header">
                    <h2>
                        <span class="employee-counts">
                            All Employees
                            <span class="badge" title="Total" id="count-total">{{ $employees->count() }}</span>
                            <span class="badge bg-green" title="Active">Active: <span id="count-active">{{ $employees->where('status', 1)->count() }}</span></span>
                            <span class="badge bg-red" title="Inactive">Inactive: <span id="count-inactive">{{ $employees->where('status', '!=', 1)->count() }}</span></span>
                        </span>
                    </h2>
                </div>
                <div class="body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover dataTable js-exportable">
                            <thead>
                                <tr>
                                    <th>SL</th>
                                    <th>Name</th>
                                    <th>Department</th>
                                    <th>Employee ID</th>
                                    <th>Phone</th>
                                    <th>Office Email</th>
                                    <th>Status</th>
                                    <th>Image</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tfoot>
                                <tr>
                                    <th>SL</th>
                                    <th>Name</th>
                                    <th>Department</th>
                                    <th>Employee ID</th>
                                    <th>Phone</th>
                                    <th>Office Email</th>
                                    <th>Status</th>
                                    <th>Image</th>
                                    <th>Action</th>
                                </tr>
                            </tfoot>
                            <tbody>
                                @foreach( $employees as $key => $data)
                                <tr class="{{ $data->status == 1 ? '' : 'employee-inactive' }}">
                                    <td>{{ $key + 1 }}</td>
                                    <td>{{ $data->name }}</td>
                                    <td>{{ $data->department->name ?? '-' }}</td>
                                    <td>{{ sprintf('%03d', $data->emply_id) }}</td>
                                    <td>{{ $data->phone }} </td>
                                    <td>{{ $data->email }} </td>
                                    <td class="status-cell">
                                        @if($data->status == 1)
                                            <span class="status-badge active">Active</span>
                                        @else
                                            <span class="status-badge inactive">Inactive</span>
                                        @endif
                                    </td>
                                    <td class="text-center"> <img src="{{ asset('images/employee/'. $data->image) }}" style="height:100px;" alt=""> </td>
                                    <td>
                                        <a href="{{ route('employees.show', $data->id) }}" class="btn btn-info waves-effect " title="View Employee" >
                                            <i class="material-icons">visibility</i>
                                        </a>

                                        <a href="{{ route('employees.edit', $data->id) }}" class="btn btn-warning waves-effect edit" title="Edit Employee">
                                            <i class="material-icons">create</i>
                                        </a>
                                        @if($data->status == 1)
                                        <button type="button" class="btn btn-danger waves-effect status-toggle"
                                            data-url="{{ route('employees.status', $data->id) }}"
                                            data-name="{{ $data->name }}"
                                            data-action="disable"
                                            data-toggle="modal" data-target="#status-modal" title="Disable Employee">
                                            <i class="material-icons">person_off</i>
                                        </button>
                                        @else
                                        <button type="button" class="btn btn-success waves-effect status-toggle"
                                            data-url="{{ route('employees.status', $data->id) }}"
                                            data-name="{{ $data->name }}"
                                            data-action="enable"
                                            data-toggle="modal" data-target="#status-modal" title="Enable Employee">
                                            <i class="material-icons">person</i>
                                        </button>
                                        @endif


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
    <!-- #END# Exportable Table -->
</div>


{{-- Status Modal --}}
<div class="modal fade" id="status-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <form class="status-form" method="post" action="">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title status-modal-title">Update Employee Status</h4>
                </div>
                <div class="modal-body">
                    <p class="status-modal-message" style="font-size:15px; margin-bottom:8px;"></p>
                    <small class="text-muted status-modal-hint"></small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default waves-effect" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn waves-effect status-modal-submit">Confirm</button>
                </div>
            </div>
        </form>
    </div>
</div>
<!-- /.modal -->

@endsection

@push('js')
    <!-- Jquery DataTable Plugin Js -->
    <script src="{{ asset('backend/plugins/jquery-datatable/jquery.dataTables.js') }}"></script>
    <script src="{{ asset('backend/plugins/jquery-datatable/skin/bootstrap/js/dataTables.bootstrap.js') }}"></script>
    <script src="{{ asset('backend/plugins/jquery-datatable/extensions/export/dataTables.buttons.min.js') }}"></script>
    <script src="{{ asset('backend/plugins/jquery-datatable/extensions/export/buttons.flash.min.js') }}"></script>
    <script src="{{ asset('backend/plugins/jquery-datatable/extensions/export/jszip.min.js') }}"></script>
    <script src="{{ asset('backend/plugins/jquery-datatable/extensions/export/pdfmake.min.js') }}"></script>
    <script src="{{ asset('backend/plugins/jquery-datatable/extensions/export/vfs_fonts.js') }}"></script>
    <script src="{{ asset('backend/plugins/jquery-datatable/extensions/export/buttons.html5.min.js') }}"></script>
    <script src="{{ asset('backend/plugins/jquery-datatable/extensions/export/buttons.print.min.js') }}"></script>




    <script src="{{ asset('backend/js/pages/tables/jquery-datatable.js') }}"></script>

<script>

var $activeBtn = null;

// Delegated so it also works on DataTables pages other than the first
$(document).on('click', '.status-toggle', function () {
    var $btn    = $(this);
    var disable = $btn.attr('data-action') === 'disable';
    var name    = $('<div>').text($btn.attr('data-name')).html();

    $activeBtn = $btn;
    $('.status-form').attr('action', $btn.attr('data-url'));
    $('.status-modal-title').text(disable ? 'Disable Employee' : 'Enable Employee');
    $('.status-modal-message').html(
        'Are you sure you want to <strong>' + (disable ? 'disable' : 'enable') + '</strong> ' + name + '?'
    );
    $('.status-modal-hint').text(disable
        ? 'Disabled employees will no longer appear in the visitor registration forms.'
        : 'This employee will appear again in the visitor registration forms.');
    $('.status-modal-submit')
        .prop('disabled', false)
        .removeClass('btn-danger btn-success')
        .addClass(disable ? 'btn-danger' : 'btn-success')
        .text(disable ? 'Disable' : 'Enable');
});

// Update one row's badge + button to match the new status
function renderEmployeeStatus($btn, isActive) {
    var $tr = $btn.closest('tr');

    $tr.toggleClass('employee-inactive', !isActive);
    $tr.find('.status-cell').html(isActive
        ? '<span class="status-badge active">Active</span>'
        : '<span class="status-badge inactive">Inactive</span>');

    $btn.attr('data-action', isActive ? 'disable' : 'enable')
        .attr('title', isActive ? 'Disable Employee' : 'Enable Employee')
        .removeClass('btn-danger btn-success')
        .addClass(isActive ? 'btn-danger' : 'btn-success')
        .find('.material-icons').text(isActive ? 'person_off' : 'person');

    // Let DataTables re-read the row so search/sort/export see the new status
    if ($.fn.dataTable && $.fn.dataTable.isDataTable('.js-exportable')) {
        $('.js-exportable').DataTable().row($tr).invalidate('dom').draw(false);
    }

    $tr.addClass('status-flash');
    setTimeout(function () { $tr.removeClass('status-flash'); }, 1200);
}

$('.status-form').on('submit', function (e) {
    e.preventDefault();

    var $form   = $(this);
    var $submit = $form.find('.status-modal-submit');
    var label   = $submit.text();

    $submit.prop('disabled', true).text('Saving...');

    $.ajax({
        url: $form.attr('action'),
        type: 'POST',
        data: $form.serialize(),
        dataType: 'json',
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
            'Accept': 'application/json'
        }
    }).done(function (res) {
        if ($activeBtn) {
            renderEmployeeStatus($activeBtn, res.employee.status === 1);
        }
        $('#count-total').text(res.counts.total);
        $('#count-active').text(res.counts.active);
        $('#count-inactive').text(res.counts.inactive);

        $('#status-modal').modal('hide');
        toastr.success(res.message, 'Success');
    }).fail(function (xhr) {
        var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Could not update the employee status. Please try again.';
        if (xhr.status === 419) {
            msg = 'Your session has expired. Please refresh the page and try again.';
        }
        toastr.error(msg, 'Error');
    }).always(function () {
        $submit.prop('disabled', false).text(label);
    });
});

</script>


@endpush
