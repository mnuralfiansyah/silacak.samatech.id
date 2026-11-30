@extends('layouts.app')

@section('title', 'Edit Role')

@section('content')
@php
    // ====== KUMPUL ACTIONS DINAMIS DARI $tasks->permissions ======
    $actions = collect();
    $known = ['view','create','edit','update','delete','destroy','export','import','approve','print','download','upload','archive','restore'];

    foreach ($tasks as $t) {
        foreach ($t->permissions as $p) {
            $name = $p->name;
            $parts = explode('.', $name);
            $act = $name;
            if (count($parts) === 2) {
                [$a,$b] = $parts;
                if (in_array(strtolower($a), $known)) $act = strtolower($a);
                elseif (in_array(strtolower($b), $known)) $act = strtolower($b);
                elseif ($a === $t->name) $act = strtolower($b);
                elseif ($b === $t->name) $act = strtolower($a);
                else $act = strtolower($a);
            }
            $actions->push($act);
        }
    }
    $actions = $actions->unique()->sort()->values();

    // Urutan prioritas yang nyaman dibaca
    $priority = ['view','create','edit','update','delete','export','import','approve','print'];
    $actions = $actions->sortBy(function($x) use ($priority) {
        $i = array_search($x, $priority);
        return $i !== false ? $i : (100 + ord($x[0]));
    })->values();

    // ====== PERMISSION TERPILIH: old() -> role permissions ======
    $selectedPermissions = collect(old('permissions', $role->permissions->pluck('name')->toArray()));
@endphp

<div class="content-wrapper">
    <!-- Content Header -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-user-shield text-primary"></i> Edit Role
                    </h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item">
                            <a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> Home</a>
                        </li>
                        <li class="breadcrumb-item">
                            <a href="{{ route('roles.index') }}">Role</a>
                        </li>
                        <li class="breadcrumb-item active">Edit</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <!-- Main -->
    <section class="content">
        <div class="container-fluid">
            <div class="row"><div class="col-12">
                <div class="card card-primary card-outline">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title">
                            <i class="fas fa-edit"></i> Form Edit Role
                        </h3>
                        <div class="card-tools">
                            <div class="custom-control custom-checkbox d-inline-block">
                                <input type="checkbox" class="custom-control-input" id="masterToggle">
                                <label class="custom-control-label" for="masterToggle">Pilih Semua Permissions</label>
                            </div>
                        </div>
                    </div>

                    <form action="{{ route('roles.update', $role->id) }}" method="POST" id="formRole">
                        @csrf
                        @method('PUT')

                        <div class="card-body">
                            <!-- Nama Role -->
                            <div class="form-group">
                                <label for="name" class="form-label">Nama Role <span class="text-danger">*</span></label>
                                <div class="input-group input-group-lg">
                                    <input type="text"
                                           class="form-control @error('name') is-invalid @enderror"
                                           id="name" name="name"
                                           placeholder="Contoh: warehouse_manager"
                                           value="{{ old('name', $role->name) }}" required>
                                    @error('name')
                                        <span class="invalid-feedback d-block">{{ $message }}</span>
                                    @enderror
                                </div>
                                <small class="form-text text-muted">
                                    <i class="fas fa-info-circle"></i> Gunakan huruf/angka/underscore/dash.
                                </small>
                            </div>

                            <hr>

                            <div class="mb-2">
                                <h5 class="mb-1">Pilih Permissions untuk Role ini</h5>
                                <small class="text-muted">Centang permission berdasarkan task dan aksi yang dibutuhkan role.</small>
                            </div>

                            <!-- Toolbar atas tabel -->
                            <div class="row align-items-end mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Cari Task</label>
                                    <div class="input-group">
                                        <input type="text" id="taskSearch" class="form-control" placeholder="Ketik nama task...">
                                        <div class="input-group-append">
                                            <button type="button" id="btnClearSearch" class="btn btn-outline-secondary">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <small class="text-muted">Menyaring baris task berdasarkan nama.</small>
                                </div>
                                <div class="col-md-6 text-md-right mt-3 mt-md-0">
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-outline-secondary btn-sm dropdown-toggle" data-toggle="dropdown">
                                            <i class="fas fa-columns"></i> Aksi per Kolom
                                        </button>
                                        <div class="dropdown-menu dropdown-menu-right">
                                            @foreach($actions as $act)
                                                <a class="dropdown-item column-select" href="javascript:void(0)"
                                                   data-action="{{ $act }}" data-mode="check">
                                                    <i class="fas fa-check-square text-success"></i> Centang kolom: {{ strtoupper($act) }}
                                                </a>
                                                <a class="dropdown-item column-select" href="javascript:void(0)"
                                                   data-action="{{ $act }}" data-mode="uncheck">
                                                    <i class="fas fa-square text-danger"></i> Hapus kolom: {{ strtoupper($act) }}
                                                </a>
                                                @if (!$loop->last) <div class="dropdown-divider"></div> @endif
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Tabel Permission (Task x Action) -->
                            <div class="table-responsive perm-table-wrap">
                                <table class="table table-bordered table-sm perm-table">
                                    <thead class="thead-light sticky-head">
                                        <tr>
                                            <th style="min-width:300px">
                                                <div class="d-flex align-items-center">
                                                    <span>Task</span>
                                                </div>
                                            </th>
                                            @foreach($actions as $act)
                                                @php $actId = \Illuminate\Support\Str::slug($act); @endphp
                                                <th class="text-center align-middle" data-action-col="{{ $act }}" style="min-width:120px">
                                                    <div class="d-flex flex-column align-items-center">
                                                        <span class="mb-1 font-weight-bold">{{ strtoupper($act) }}</span>
                                                        <div class="custom-control custom-checkbox">
                                                            <input type="checkbox" class="custom-control-input column-toggle" id="edit-col-{{ $actId }}" data-action="{{ $act }}">
                                                            <label class="custom-control-label" for="edit-col-{{ $actId }}"></label>
                                                        </div>
                                                    </div>
                                                </th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody id="permTbody">
                                        @forelse($tasks as $task)
                                            @php
                                                // map: action => permission_name untuk baris ini
                                                $map = [];
                                                foreach ($task->permissions as $perm) {
                                                    $nm = $perm->name;
                                                    $parts = explode('.', $nm);
                                                    $act = $nm;
                                                    if (count($parts) === 2) {
                                                        [$a,$b] = $parts;
                                                        if (in_array(strtolower($a), $known)) $act = strtolower($a);
                                                        elseif (in_array(strtolower($b), $known)) $act = strtolower($b);
                                                        elseif ($a === $task->name) $act = strtolower($b);
                                                        elseif ($b === $task->name) $act = strtolower($a);
                                                        else $act = strtolower($a);
                                                    } else {
                                                        $act = strtolower($nm);
                                                    }
                                                    $map[$act] = $nm;
                                                }
                                                $totalPerms = count($map);
                                            @endphp

                                            <tr class="perm-row" data-task="{{ $task->name }}">
                                                <td>
                                                    @php $rowId = 'edit-row-'.($loop->index); @endphp
                                                    <div class="d-flex align-items-center justify-content-between">
                                                        <div class="d-flex align-items-center">
                                                            <div class="custom-control custom-checkbox mr-2">
                                                                <input type="checkbox" class="custom-control-input row-toggle" id="{{ $rowId }}">
                                                                <label class="custom-control-label" for="{{ $rowId }}" title="Pilih baris"></label>
                                                            </div>
                                                            <div class="task-info">
                                                                <div class="task-name text-uppercase font-weight-bold text-truncate" title="{{ str_replace('_',' ', $task->name) }}">
                                                                    {{ str_replace('_',' ', $task->name) }}
                                                                </div>
                                                                <div class="small text-muted">
                                                                    <span class="badge badge-soft">{{ $totalPerms }} perms</span>
                                                                    <span class="badge badge-soft ml-1 selected-counter" data-total="{{ $totalPerms }}">0 terpilih</span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>

                                                @foreach($actions as $act)
                                                    <td class="text-center">
                                                        @if(isset($map[$act]))
                                                            <label class="mb-0 d-inline-flex align-items-center justify-content-center perm-cell" data-action="{{ $act }}" style="width: 100%">
                                                                <input type="checkbox"
                                                                       class="perm-checkbox"
                                                                       name="permissions[]"
                                                                       value="{{ $map[$act] }}"
                                                                       aria-label="{{ $map[$act] }}"
                                                                       title="{{ $map[$act] }}"
                                                                       {{ $selectedPermissions->contains($map[$act]) ? 'checked' : '' }}>
                                                            </label>
                                                        @else
                                                            <span class="text-muted">—</span>
                                                        @endif
                                                    </td>
                                                @endforeach
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="{{ $actions->count() + 1 }}" class="text-center text-muted">
                                                    <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                                                    <p>Belum ada Task. Seed Task & Permission terlebih dahulu.</p>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="card-footer bg-light">
                            <div class="row">
                                <div class="col-lg-6 col-12 mb-2 mb-lg-0">
                                    <button type="submit" class="btn btn-success btn-lg btn-block shadow-sm">
                                        <i class="fas fa-save"></i> Simpan Perubahan
                                    </button>
                                </div>
                                <div class="col-lg-3 col-6">
                                    <a href="{{ route('roles.edit', $role->id) }}" class="btn btn-warning btn-lg btn-block shadow-sm">
                                        <i class="fas fa-undo"></i> Reset
                                    </a>
                                </div>
                                <div class="col-lg-3 col-6">
                                    <a href="{{ route('roles.index') }}" class="btn btn-secondary btn-lg btn-block shadow-sm">
                                        <i class="fas fa-times"></i> Batal
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>
                </div><!-- /.card -->
            </div></div>
        </div>
    </section>
</div>
@endsection

@push('css')
<style>
    .card-primary.card-outline {
        border-top: 3px solid #007bff;
        box-shadow: 0 0 20px rgba(0, 0, 0, .06);
    }
    .card-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: #fff;
    }
    .card-header .card-title { font-weight:600; font-size: 1.15rem; }
    .form-label { font-weight: 600; font-size: 1rem; margin-bottom: .5rem; display: block; }
    .form-control { min-height: 48px; font-size: 1rem; }
    .btn-lg { font-weight: 600; letter-spacing: .2px; }

    /* Atur tinggi area tabel di sini */
    .perm-table-wrap { max-height: calc(100vh - 380px); overflow: auto; }

    .sticky-head th { position: sticky; top: 0; z-index: 2; background: #f8f9fa; }
    .perm-table { table-layout: fixed; }
    .perm-table td, .perm-table th { vertical-align: middle; overflow: hidden; text-overflow: ellipsis; }
    .perm-cell input { transform: scale(1.05); }

    .badge-soft { background:#f8f9fa; border:1px solid #e9ecef; color:#6c757d; font-weight:500; }
    .task-name { max-width: 260px; }

    /* Highlight baris */
    .perm-row.active { background: #fbfbfb; }
    .perm-row.all-checked { background: #f1fbf6; }
    .perm-row.partial { background: #fffaf1; }

    @media (max-width: 768px) {
        .card-body { padding: 1rem; }
        .btn-lg { padding: .5rem 1rem; font-size: 1rem; }
        .card-header .card-title { font-size: 1rem; }
    }
</style>
@endpush

@push('js')
<!-- jQuery Validation -->
<script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.19.5/dist/jquery.validate.min.js"></script>
<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(function(){
    // === Checkbox-based matrix controls ===
    $('#masterToggle').on('change', function(){
        const checked = $(this).is(':checked');
        $('.perm-checkbox:enabled').prop('checked', checked).trigger('change');
        updateAllRowStates();
        updateAllColumnStates();
        updateMasterState();
    });

    $(document).on('change', '.column-toggle', function(){
        const act = $(this).data('action');
        const checked = $(this).is(':checked');
        $(`td .perm-cell[data-action="${act}"] .perm-checkbox:enabled`).prop('checked', checked).trigger('change');
        updateAllRowStates();
        updateColumnState(act);
        updateMasterState();
    });

    $(document).on('click', '.column-select', function(){
        const act = $(this).data('action');
        const checked = $(this).data('mode') === 'check';
        $(`td .perm-cell[data-action="${act}"] .perm-checkbox:enabled`).prop('checked', checked).trigger('change');
        updateAllRowStates();
        updateColumnState(act);
        updateMasterState();
    });

    $(document).on('change', '.row-toggle', function(){
        const checked = $(this).is(':checked');
        const $row = $(this).closest('tr');
        $row.find('.perm-checkbox:enabled').prop('checked', checked).trigger('change');
        updateRowState($row);
        updateAllColumnStates();
        updateMasterState();
    });

    $(document).on('change', '.perm-checkbox', function(){
        const $row = $(this).closest('tr');
        const act = $(this).closest('.perm-cell').data('action');
        updateRowState($row);
        updateColumnState(act);
        updateMasterState();
    });

    function updateRowState($row){
        const $checks = $row.find('.perm-checkbox:enabled');
        const total = $checks.length;
        const checked = $checks.filter(':checked').length;

        // counter
        const $counter = $row.find('.selected-counter');
        $counter.text(checked + ' terpilih');

        const rowToggle = $row.find('.row-toggle').get(0);
        if (rowToggle) {
            if (checked === 0) { rowToggle.checked = false; rowToggle.indeterminate = false; }
            else if (checked === total) { rowToggle.checked = true; rowToggle.indeterminate = false; }
            else { rowToggle.checked = false; rowToggle.indeterminate = true; }
        }

        $row.removeClass('all-checked partial active');
        if (checked === 0) {
            // none
        } else if (checked === total) {
            $row.addClass('all-checked active');
        } else {
            $row.addClass('partial active');
        }
    }

    function updateAllRowStates(){ $('#permTbody tr.perm-row').each(function(){ updateRowState($(this)); }); }

    function updateColumnState(act){
        const $checks = $(`td .perm-cell[data-action="${act}"] .perm-checkbox:enabled`);
        const total = $checks.length;
        const checked = $checks.filter(':checked').length;
        const colToggle = $(`.column-toggle[data-action="${act}"]`).get(0);
        if (colToggle) {
            if (checked === 0) { colToggle.checked = false; colToggle.indeterminate = false; }
            else if (checked === total) { colToggle.checked = true; colToggle.indeterminate = false; }
            else { colToggle.checked = false; colToggle.indeterminate = true; }
        }
    }

    function updateAllColumnStates(){ $('.column-toggle').each(function(){ updateColumnState($(this).data('action')); }); }

    function updateMasterState(){
        const $all = $('.perm-checkbox:enabled');
        const total = $all.length;
        const checked = $all.filter(':checked').length;
        const master = $('#masterToggle').get(0);
        if (master) {
            if (checked === 0) { master.checked = false; master.indeterminate = false; }
            else if (checked === total) { master.checked = true; master.indeterminate = false; }
            else { master.checked = false; master.indeterminate = true; }
        }
    }

    updateAllRowStates();
    updateAllColumnStates();
    updateMasterState();

    // Search task
    $('#taskSearch').on('input', function(){
        const q = $(this).val().toLowerCase().trim();
        $('#permTbody tr.perm-row').each(function(){
            const task = ($(this).data('task') + '').toLowerCase();
            $(this).toggle(task.indexOf(q) !== -1);
        });
    });
    $('#btnClearSearch').on('click', function(){
        $('#taskSearch').val('').trigger('input');
    });

    // Validasi form
    $('#formRole').validate({
        rules: { name: { required: true, minlength: 3, maxlength: 100 } },
        messages: {
            name: {
                required: "Nama role wajib diisi",
                minlength: "Minimal 3 karakter",
                maxlength: "Maksimal 100 karakter"
            }
        },
        errorElement: 'span',
        errorPlacement: function(error, element){
            error.addClass('invalid-feedback');
            if (element.closest('.input-group').length) {
                error.insertAfter(element.closest('.input-group'));
            } else {
                error.insertAfter(element);
            }
        },
        highlight: el => $(el).addClass('is-invalid').removeClass('is-valid'),
        unhighlight: el => $(el).removeClass('is-invalid').addClass('is-valid')
    });

    // Flash
    @if(session('success'))
    Swal.fire({ icon:'success', title:'Berhasil!', text:'{{ session('success') }}', timer:3000, showConfirmButton:false, toast:true, position:'top-end' });
    @endif
    @if(session('error'))
    Swal.fire({ icon:'error', title:'Gagal!', text:'{{ session('error') }}' });
    @endif
});
</script>
@endpush
