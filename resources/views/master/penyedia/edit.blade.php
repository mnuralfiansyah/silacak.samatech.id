@extends('layouts.app')

@section('title', 'Edit Penyedia')

@section('content')
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">
                            <i class="fas fa-edit text-primary"></i> Edit Penyedia
                        </h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i>
                                    Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('penyedias.index') }}">Penyedia</a></li>
                            <li class="breadcrumb-item active">Edit</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-12">

                        <div class="card card-primary card-outline">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h3 class="card-title">
                                    <i class="fas fa-edit"></i> Form Edit Penyedia: <strong>{{ $penyedia->nama_penyedia }}</strong>
                                </h3>
                                <div class="card-tools">
                                    <div class="custom-control custom-checkbox d-inline-block">
                                        <input type="checkbox" class="custom-control-input" id="masterToggle">
                                        <label class="custom-control-label" for="masterToggle">Pilih Semua Permissions</label>
                                    </div>
                                </div>
                            </div>

                            <form action="{{ route('penyedias.update', $penyedia->id) }}" method="POST" id="formPenyedia">
                                @csrf
                                @method('PUT')

                                <div class="card-body">
                                    {{-- Nama Penyedia (Required) --}}
                                    <div class="form-group">
                                        <label for="nama_penyedia" class="form-label">Nama Penyedia <span
                                                class="text-danger">*</span></label>
                                        <div class="input-group input-group-lg">
                                            <input type="text" id="nama_penyedia" name="nama_penyedia"
                                                class="form-control @error('nama_penyedia') is-invalid @enderror"
                                                placeholder="Masukkan nama penyedia" 
                                                value="{{ old('nama_penyedia', $penyedia->nama_penyedia) }}"
                                                required>
                                            @error('nama_penyedia')
                                                <span class="invalid-feedback d-block">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>

                                    <!-- Jenis/Role untuk penyedia -->
                                    <div class="form-group">
                                        <label for="jenis" class="form-label">Jenis</label>
                                        <select id="jenis" name="jenis" class="form-control select2" data-placeholder="Pilih jenis">
                                            <option value="pengawas" {{ old('jenis', $penyedia->jenis) == 'pengawas' ? 'selected' : '' }}>Pengawas</option>
                                            <option value="penyedia" {{ old('jenis', $penyedia->jenis) == 'penyedia' ? 'selected' : '' }}>Penyedia</option>
                                        </select>
                                    </div>

                                    {{-- Alamat (Optional) --}}
                                    <div class="form-group">
                                        <label for="deskripsi" class="form-label">Alamat</label>
                                        <textarea id="deskripsi" name="deskripsi" class="form-control @error('deskripsi') is-invalid @enderror" rows="3"
                                            placeholder="Masukkan deskripsi lengkap (opsional)">{{ old('deskripsi', $penyedia->deskripsi) }}</textarea>
                                        @error('deskripsi')
                                            <span class="invalid-feedback d-block">{{ $message }}</span>
                                        @enderror
                                    </div>

                                    <hr>

                                    @php
                                        // Deteksi kolom aksi dari permissions
                                        $actions = collect();
                                        $known = ['view','create','edit','update','delete','destroy','export','import','approve','print','download','upload','archive','restore'];
                                        foreach (($tasks ?? []) as $t) {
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
                                        $priority = ['view','create','edit','update','delete','export','import','approve','print'];
                                        $actions = $actions->sortBy(function($x) use($priority){
                                            $i = array_search($x, $priority);
                                            return $i !== false ? $i : (100 + ord($x[0] ?? 'x'));
                                        })->values();

                                        // Ambil permissions yang sudah dipilih dari role owner penyedia
                                        $owner = $penyedia->owner;
                                        $ownerRole = $owner ? $owner->roles()->where('name', 'like', 'owner_penyedia_' . $penyedia->id)->first() : null;
                                        $selectedPermissions = $ownerRole ? $ownerRole->permissions->pluck('name')->toArray() : [];
                                    @endphp

                                    <div class="mb-2">
                                        <h5 class="mb-1">Pilih Permissions untuk Penyedia ini</h5>
                                        <small class="text-muted">Permissions yang dipilih akan diberikan ke role owner penyedia.</small>
                                    </div>

                                    <div class="table-responsive perm-table-wrap">
                                        <table class="table table-bordered table-sm perm-table">
                                            <thead class="sticky-head">
                                                <tr>
                                                    <th style="width:280px">Task</th>
                                                    @foreach($actions as $act)
                                                        @php $actId = \Illuminate\Support\Str::slug($act); @endphp
                                                        <th class="text-center align-middle" data-action-col="{{ $act }}" style="min-width:120px">
                                                            <div class="d-flex flex-column align-items-center">
                                                                <span class="mb-1 font-weight-bold">{{ strtoupper($act) }}</span>
                                                                <div class="custom-control custom-checkbox">
                                                                    <input type="checkbox" class="custom-control-input column-toggle" id="col-{{ $actId }}" data-action="{{ $act }}">
                                                                    <label class="custom-control-label" for="col-{{ $actId }}"></label>
                                                                </div>
                                                            </div>
                                                        </th>
                                                    @endforeach
                                                </tr>
                                            </thead>
                                            <tbody id="permTbody">
                                                @forelse(($tasks ?? []) as $task)
                                                    @php
                                                        $map = collect($task->permissions)->mapWithKeys(function($p) use($task){
                                                            // Peta action -> permission.name
                                                            $name = $p->name;
                                                            $parts = explode('.', $name);
                                                            $act = $name;
                                                            if (count($parts) === 2) {
                                                                [$a,$b] = $parts;
                                                                if ($a === $task->name) $act = strtolower($b);
                                                                elseif ($b === $task->name) $act = strtolower($a);
                                                                else $act = strtolower($a);
                                                            }
                                                            return [$act => $p->name];
                                                        });
                                                    @endphp
                                                    <tr class="perm-row" data-task="{{ $task->name }}">
                                                        <td>
                                                            @php $rowId = 'row-'.($loop->index); @endphp
                                                            <div class="d-flex align-items-center justify-content-between">
                                                                <div class="d-flex align-items-center">
                                                                    <div class="custom-control custom-checkbox mr-2">
                                                                        <input type="checkbox" class="custom-control-input row-toggle" id="{{ $rowId }}">
                                                                        <label class="custom-control-label" for="{{ $rowId }}" title="Pilih baris"></label>
                                                                    </div>
                                                                    <span class="font-weight-bold text-uppercase">{{ str_replace('_',' ', $task->name) }}</span>
                                                                </div>
                                                                <span class="badge badge-soft selected-counter d-none"></span>
                                                            </div>
                                                        </td>
                                                        @foreach($actions as $act)
                                                            <td class="text-center">
                                                                @if(isset($map[$act]))
                                                                    <label class="mb-0 d-inline-flex align-items-center perm-cell" data-action="{{ $act }}">
                                                                        <input type="checkbox" class="perm-checkbox mr-1" name="permissions[]" value="{{ $map[$act] }}" 
                                                                        {{ in_array($map[$act], (array)old('permissions', $selectedPermissions)) ? 'checked' : '' }}>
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
                                                            Belum ada Task. Seed Task & Permission terlebih dahulu.
                                                        </td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>

                                    <hr>

                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle"></i> <strong>Info:</strong> Data akun owner tidak dapat diubah di halaman ini. Untuk mengubah data owner, silakan akses menu Pengguna.
                                    </div>

                                    @if($penyedia->owner)
                                        @php $owner = $penyedia->owner; @endphp
                                        <div class="form-group">
                                            <label class="form-label d-block">Data Akun Owner Penyedia</label>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <label class="small mb-1">Nama Lengkap</label>
                                                    <input type="text" class="form-control" value="{{ $owner->name }}" disabled readonly>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="small mb-1">Username</label>
                                                    <input type="text" class="form-control" value="{{ $owner->username }}" disabled readonly>
                                                </div>
                                            </div>
                                            <div class="row mt-2">
                                                <div class="col-md-6">
                                                    <label class="small mb-1">Email</label>
                                                    <input type="email" class="form-control" value="{{ $owner->email }}" disabled readonly>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="small mb-1">Status</label>
                                                    <input type="text" class="form-control" value="{{ $owner->is_active ? 'Aktif' : 'Tidak Aktif' }}" disabled readonly>
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                </div>

                                <div class="card-footer bg-light">
                                    <div class="row">
                                        <div class="col-lg-6 col-12 mb-2 mb-lg-0">
                                            <button type="submit" class="btn btn-success btn-lg btn-block shadow-sm">
                                                <i class="fas fa-save"></i> Update Data Penyedia
                                            </button>
                                        </div>
                                        <div class="col-lg-3 col-6">
                                            <button type="reset" class="btn btn-warning btn-lg btn-block shadow-sm">
                                                <i class="fas fa-redo"></i> Reset
                                            </button>
                                        </div>
                                        <div class="col-lg-3 col-6">
                                            <a href="{{ route('penyedias.index') }}"
                                                class="btn btn-secondary btn-lg btn-block shadow-sm">
                                                <i class="fas fa-times"></i> Batal
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div> <!-- /.card -->

                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection

@push('css')
    <!-- Select2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@ttskch/select2-bootstrap4-theme@1.5.2/dist/select2-bootstrap4.min.css">

    <style>
        .card-primary.card-outline {
            border-top: 3px solid #007bff;
            box-shadow: 0 0 20px rgba(0, 0, 0, .06);
        }

        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
        }

        .card-header .card-title {
            font-weight: 600;
            font-size: 1.15rem;
        }

        .form-label {
            font-weight: 600;
            font-size: 1rem;
            margin-bottom: .5rem;
            display: block;
        }

        .form-control {
            min-height: 48px;
            font-size: 1rem;
        }

        .btn-lg {
            font-weight: 600;
            letter-spacing: .2px;
        }

        .shadow-sm {
            box-shadow: 0 .125rem .25rem rgba(0, 0, 0, .075) !important;
        }

        /* Permission matrix visuals */
        .perm-table { table-layout: fixed; }
        .perm-table th, .perm-table td { overflow: hidden; text-overflow: ellipsis; }
        .perm-row.all-checked { background: #f1fbf6; }
        .perm-row.partial { background: #fffaf1; }

        @media (max-width: 768px) {
            .card-body {
                padding: 1rem;
            }

            .btn-lg {
                padding: .5rem 1rem;
                font-size: 1rem;
            }

            .card-header .card-title {
                font-size: 1rem;
            }
        }
    </style>
@endpush

@push('js')
    <!-- Select2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <!-- jQuery Validation -->
    <script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.19.5/dist/jquery.validate.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        $(function() {
            // Init Select2
            $('.select2').select2({ theme: 'bootstrap4', width: '100%' });

            // jQuery Validate
            $('#formPenyedia').validate({
                rules: {
                    nama_penyedia: {
                        required: true,
                        minlength: 3,
                        maxlength: 255
                    },
                    deskripsi: {
                        maxlength: 1000
                    }
                },
                messages: {
                    nama_penyedia: {
                        required: "Nama penyedia wajib diisi",
                        minlength: "Nama penyedia minimal 3 karakter",
                        maxlength: "Nama penyedia maksimal 255 karakter"
                    },
                    deskripsi: {
                        maxlength: "Alamat maksimal 1000 karakter"
                    }
                },
                errorElement: 'span',
                errorPlacement: function(error, element) {
                    error.addClass('invalid-feedback');
                    if (element.closest('.input-group').length) {
                        error.insertAfter(element.closest('.input-group'));
                    } else {
                        error.insertAfter(element);
                    }
                },
                highlight: function(el) {
                    $(el).addClass('is-invalid').removeClass('is-valid');
                },
                unhighlight: function(el) {
                    $(el).removeClass('is-invalid').addClass('is-valid');
                },
                submitHandler: function(form) {
                    form.submit();
                }
            });
        });
    </script>

    <script>
        // Permission matrix controls
        $(function(){
            function updateRowState($row){
                const $checks = $row.find('.perm-checkbox:enabled');
                const total = $checks.length;
                const checked = $checks.filter(':checked').length;

                const $counter = $row.find('.selected-counter');
                if ($counter.length) $counter.removeClass('d-none').text(checked + ' terpilih');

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

            // Bind checkbox controls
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

            // Initial
            updateAllRowStates();
            updateAllColumnStates();
            updateMasterState();
        });
    </script>

    @if (session('success'))
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil',
                text: @json(session('success')),
                timer: 3000,
                showConfirmButton: false
            });
        </script>
    @endif

    @if (session('error'))
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Gagal',
                text: @json(session('error')),
                showConfirmButton: true
            });
        </script>
    @endif
@endpush