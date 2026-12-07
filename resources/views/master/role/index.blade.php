@extends('layouts.app')

@section('title', 'Data Role')

@section('content')
<div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-user-shield text-primary"></i> Data Role
                    </h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> Home</a></li>
                        <li class="breadcrumb-item active">Data Role</li>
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
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-list"></i> Daftar Role
                            </h3>
                            <div class="card-tools d-flex align-items-center gap-1">
                                <a href="{{ route('roles.export', request()->query()) }}" class="btn btn-success btn-sm mr-2">
                                    <i class="fas fa-file-excel"></i> Export Excel
                                </a>
                                @can('create.roles')
                                <a href="{{ route('roles.create') }}" class="btn btn-primary btn-sm">
                                    <i class="fas fa-plus"></i> Tambah Role
                                </a>
                                @endcan
                            </div>
                        </div>

                        <div class="card-body">
                            <!-- Filter & Search Form -->
                            <form method="GET" action="{{ route('roles.index') }}" class="mb-3">
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>Pencarian</label>
                                            <input type="text" name="search" class="form-control"
                                                   placeholder="Cari nama role..."
                                                   value="{{ request('search') }}">
                                        </div>
                                    </div>

                                    @isset($allPermissions)
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>Permission</label>
                                            <select name="permission" class="form-control">
                                                <option value="">Semua Permission</option>
                                                @foreach($allPermissions as $perm)
                                                    <option value="{{ $perm->name }}" {{ request('permission') == $perm->name ? 'selected' : '' }}>
                                                        {{ $perm->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    @endisset

                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label>Urutkan</label>
                                            <select name="sort_by" class="form-control">
                                                <option value="created_at" {{ request('sort_by') == 'created_at' ? 'selected' : '' }}>Tanggal</option>
                                                <option value="name" {{ request('sort_by') == 'name' ? 'selected' : '' }}>Nama</option>
                                                <option value="users_count" {{ request('sort_by') == 'users_count' ? 'selected' : '' }}>Jumlah User</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label>Order</label>
                                            <select name="sort_order" class="form-control">
                                                <option value="asc" {{ request('sort_order') == 'asc' ? 'selected' : '' }}>Naik (A-Z / Tua)</option>
                                                <option value="desc" {{ request('sort_order') == 'desc' ? 'selected' : '' }}>Turun (Z-A / Baru)</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label>Per Halaman</label>
                                            <select name="per_page" class="form-control">
                                                <option value="10" {{ request('per_page') == 10 ? 'selected' : '' }}>10</option>
                                                <option value="25" {{ request('per_page') == 25 ? 'selected' : '' }}>25</option>
                                                <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50</option>
                                                <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>100</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-12">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-search"></i> Filter
                                        </button>
                                        <a href="{{ route('roles.index') }}" class="btn btn-secondary">
                                            <i class="fas fa-redo"></i> Reset
                                        </a>
                                    </div>
                                </div>
                            </form>

                            <!-- Table -->
                            <div class="table-responsive" style="overflow: visible;">
                                <table class="table table-bordered table-striped table-hover">
                                    <thead class="thead-light">
                                        <tr>
                                            <th width="5%" class="text-center">No</th>
                                            <th>Nama Role</th>
                                            <th width="12%" class="text-center">Jumlah User</th>
                                            <th width="10%" class="text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($roles as $key => $role)
                                        @php
                                            $bolehKelola = \App\Support\RoleProyek::bolehKelola($role, auth()->user());
                                            $bawaanSistem = in_array($role->name, \App\Support\RoleProyek::BAWAAN, true);
                                        @endphp
                                        <tr>
                                            <td class="text-center">{{ $roles->firstItem() + $key }}</td>
                                            <td>
                                                <strong>{{ $role->name }}</strong>
                                                @if ($role->proyek_id === null)
                                                    <span class="badge badge-secondary ml-1" title="Dipakai semua proyek. Hanya superadmin semua proyek yang bisa mengubahnya.">Bawaan semua proyek</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                <span class="badge badge-info">{{ $role->users_count ?? ($role->users->count() ?? 0) }}</span>
                                            </td>
                                            <td class="text-center">
                                                <div class="btn-group" role="group">
                                                    <button type="button" class="btn btn-primary btn-sm dropdown-toggle" data-toggle="dropdown" aria-expanded="false">
                                                        <i class="fas fa-cog"></i> Aksi
                                                    </button>
                                                    <div class="dropdown-menu dropdown-menu-right">
                                                        @can('view.roles')
                                                        <a class="dropdown-item" href="{{ route('roles.show', $role->id) }}">
                                                            <i class="fas fa-eye text-info"></i> Detail
                                                        </a>
                                                        @endcan

                                                        @if ($bolehKelola)
                                                        @can('edit.roles')
                                                        <a class="dropdown-item" href="{{ route('roles.edit', $role->id) }}">
                                                            <i class="fas fa-edit text-warning"></i> Edit
                                                        </a>
                                                        @endcan
                                                        @endif

                                                        @if ($bolehKelola && ! $bawaanSistem)
                                                        @can('delete.roles')
                                                        <div class="dropdown-divider"></div>
                                                        <a class="dropdown-item btn-delete"
                                                           href="javascript:void(0)"
                                                           data-id="{{ $role->id }}"
                                                           data-name="{{ $role->name }}"
                                                           data-url="{{ route('roles.destroy', $role->id) }}">
                                                            <i class="fas fa-trash text-danger"></i> Hapus
                                                        </a>
                                                        @endcan
                                                        @endif
                                                    </div>
                                                </div>

                                                @can('delete.roles')
                                                <!-- Fallback form (tidak dipakai oleh JS, hanya jaga-jaga) -->
                                                <form id="delete-form-{{ $role->id }}"
                                                      action="{{ route('roles.destroy', $role->id) }}"
                                                      method="POST"
                                                      style="display:none;">
                                                    @csrf
                                                    @method('DELETE')
                                                </form>
                                                @endcan
                                            </td>
                                        </tr>
                                        @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-muted">
                                                <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                                                <p>Tidak ada data role</p>
                                            </td>
                                        </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            <!-- Pagination -->
                            <div class="mt-3">
                                <div class="row">
                                    <div class="col-md-6">
                                        <p class="text-muted">
                                            Menampilkan {{ $roles->firstItem() ?? 0 }}
                                            sampai {{ $roles->lastItem() ?? 0 }}
                                            dari {{ $roles->total() }}
                                            data
                                        </p>
                                    </div>
                                    <div class="col-md-6">
                                        {{ $roles->appends(request()->query())->links() }}
                                    </div>
                                </div>
                            </div>
                        </div><!-- /.card-body -->
                    </div><!-- /.card -->
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@push('css')
<style>
    .dropdown-menu { font-size: .9rem; z-index: 1050 !important; }
    .dropdown-item { padding: .5rem 1rem; cursor: pointer; }
    .dropdown-item:hover { background-color: #f8f9fa; }
    .dropdown-item i { width: 20px; margin-right: 5px; }
    .card-primary.card-outline { border-top: 3px solid #007bff; }
    .table thead th { vertical-align: middle; background-color: #f8f9fa; }
    .btn-group .dropdown-toggle::after { margin-left: .5em; }

    /* Fix dropdown terpotong */
    .table-responsive { overflow: visible !important; }
    .card-body { overflow: visible !important; }
    .btn-group { position: static !important; }
    tbody tr, tbody td { position: relative; }
</style>
@endpush

@push('js')
<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
(function () {
    // Ambil CSRF dari meta (pastikan ada <meta name="csrf-token" content="{{ csrf_token() }}"> di layout)
    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '{{ csrf_token() }}';
    }

    // Auto submit when per_page changed
    document.querySelectorAll('select[name="per_page"]').forEach(function (el) {
        el.addEventListener('change', function () {
            this.closest('form').submit();
        });
    });

    // Handler Hapus (AJAX)
    document.querySelectorAll('.btn-delete').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id   = this.dataset.id;
            const name = this.dataset.name;
            const url  = this.dataset.url; // route destroy

            Swal.fire({
                title: 'Konfirmasi Hapus',
                html: `Apakah Anda yakin ingin menghapus role:<br><strong>${name}</strong>?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: '<i class="fas fa-trash"></i> Ya, Hapus!',
                cancelButtonText: '<i class="fas fa-times"></i> Batal',
                reverseButtons: true,
                focusCancel: true
            }).then((result) => {
                if (!result.isConfirmed) return;

                Swal.fire({
                    title: 'Menghapus...',
                    text: 'Mohon tunggu sebentar',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    didOpen: () => Swal.showLoading()
                });

                fetch(url, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': getCsrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                })
                .then(async (res) => {
                    const ct = res.headers.get('Content-Type') || '';
                    let payload = {};
                    try {
                        payload = ct.includes('application/json') ? await res.json() : { message: await res.text() };
                    } catch (_) {
                        payload = { message: 'Terjadi kesalahan pada server.' };
                    }

                    if (res.ok && (payload.success === true || res.status === 200 || res.status === 204)) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: payload.message || 'Role berhasil dihapus.',
                            timer: 1400,
                            showConfirmButton: false
                        });
                        // refresh setelah jeda singkat
                        setTimeout(() => window.location.reload(), 1200);
                    } else {
                        throw payload;
                    }
                })
                .catch((err) => {
                    const msg = (err && (err.message || err.error)) ? (err.message || err.error) : 'Gagal menghapus role.';
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal!',
                        text: msg,
                        showConfirmButton: true
                    });
                });
            });
        });
    });

    // Flash dari session
    @if(session('success'))
    Swal.fire({
        icon: 'success',
        title: 'Berhasil!',
        text: '{{ session('success') }}',
        timer: 3000,
        showConfirmButton: false,
        toast: true,
        position: 'top-end'
    });
    @endif

    @if(session('error'))
    Swal.fire({
        icon: 'error',
        title: 'Gagal!',
        text: '{{ session('error') }}',
        showConfirmButton: true
    });
    @endif
})();
</script>
@endpush
