@extends('layouts.app')

@section('title', 'Data User')

@section('content')
    <div class="content-wrapper">
        <!-- Header -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">
                            <i class="fas fa-users text-primary"></i> Data User
                        </h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i>
                                    Home</a></li>
                            <li class="breadcrumb-item active">Data User</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main -->
        <section class="content">
            <div class="container-fluid">
                <div class="card card-primary card-outline">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-list"></i> Daftar User
                        </h3>
                            <div class="card-tools d-flex align-items-center gap-1">
                                <a href="{{ route('users.export', request()->query()) }}" class="btn btn-success btn-sm mr-2">
                                    <i class="fas fa-file-excel"></i> Export Excel
                                </a>
                                @can('create.users')
                                <a href="{{ route('users.create') }}" class="btn btn-primary btn-sm">
                                    <i class="fas fa-plus"></i> Tambah User
                                </a>
                                @endcan
                            </div>
                    </div>

                    <div class="card-body">
                        <!-- Filter -->
                        <form method="GET" action="{{ route('users.index') }}" class="mb-3">
                            <div class="row">
                                <div class="col-md-4 col-lg-3 mb-2">
                                    <label>Pencarian</label>
                                    <input type="text" name="search" class="form-control"
                                        placeholder="Cari nama / email / username..." value="{{ request('search') }}">
                                </div>
                                <div class="col-md-4 col-lg-2 mb-2">
                                    <label>Role</label>
                                    <select name="role_id" class="form-control">
                                        <option value="">Semua Role</option>
                                        @foreach ($roles as $role)
                                            <option value="{{ $role->id }}" {{ (string) request('role_id') === (string) $role->id ? 'selected' : '' }}>
                                                {{ \Illuminate\Support\Str::startsWith($role->name, 'owner_penyedia_') ? 'Owner' : $role->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4 col-lg-2 mb-2">
                                    <label>Urutkan</label>
                                    <select name="sort_by" class="form-control">
                                        <option value="created_at"
                                            {{ request('sort_by') == 'created_at' ? 'selected' : '' }}>Tanggal</option>
                                        <option value="name" {{ request('sort_by') == 'name' ? 'selected' : '' }}>Nama
                                        </option>
                                        <option value="email" {{ request('sort_by') == 'email' ? 'selected' : '' }}>Email
                                        </option>
                                    </select>
                                </div>
                                <div class="col-md-4 col-lg-2 mb-2">
                                    <label>Order</label>
                                    <select name="sort_order" class="form-control">
                                        <option value="asc" {{ request('sort_order') == 'asc' ? 'selected' : '' }}>A-Z /
                                            Lama</option>
                                        <option value="desc" {{ request('sort_order') == 'desc' ? 'selected' : '' }}>Z-A /
                                            Baru</option>
                                    </select>
                                </div>
                                <div class="col-md-4 col-lg-1 mb-2">
                                    <label>Per Halaman</label>
                                    <select name="per_page" class="form-control">
                                        <option value="10" {{ request('per_page') == 10 ? 'selected' : '' }}>10</option>
                                        <option value="25" {{ request('per_page') == 25 ? 'selected' : '' }}>25
                                        </option>
                                        <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50
                                        </option>
                                        <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>100
                                        </option>
                                    </select>
                                </div>
                                <div class="col-md-4 col-lg-2 mb-2 d-flex align-items-end">
                                    <div class="d-flex w-100" style="gap:.25rem;">
                                        <button type="submit" class="btn btn-primary flex-fill">
                                            <i class="fas fa-search"></i> Filter
                                        </button>
                                        <a href="{{ route('users.index') }}" class="btn btn-secondary" title="Reset filter">
                                            <i class="fas fa-redo"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </form>

                        <!-- Table -->
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped table-hover">
                                <thead class="thead-light">
                                    <tr>
                                        <th width="5%" class="text-center">No</th>
                                        <th>Nama</th>
                                        <th>Username</th>
                                        <th>Email</th>
                                        <th>Role</th>
                                        <th class="text-center" width="12%">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php
                                        $authUser = Auth::user();
                                        $authIsSuperadmin =
                                            $authUser->hasRole('superadmin') || $authUser->hasRole('Super Admin');
                                    @endphp
                                    @forelse ($users as $idx => $user)
                                        @php
                                            $userIsSuperadmin =
                                                $user->hasRole('superadmin') || $user->hasRole('Super Admin');
                                        @endphp
                                        <tr id="row-{{ $user->id }}">
                                            <td class="text-center">{{ $users->firstItem() + $idx }}</td>
                                            <td><strong>{{ $user->name }}</strong></td>
                                            <td>{{ $user->username ?? '-' }}</td>
                                            <td><a href="mailto:{{ $user->email }}">{{ $user->email }}</a></td>
                                            <td>
                                                @forelse($user->roles as $role)
                                                @if($role->name == 'owner_penyedia_'.$user->penyedia_id)
                                                <span class="badge badge-info">Owner</span>
                                                @else
                                                    <span class="badge badge-info">{{ $role->name }}</span>
                                                    @endif
                                                @empty
                                                    <span class="text-muted">-</span>
                                                @endforelse
                                            </td>
                                            <td class="text-center">
                                                <div class="btn-group" role="group">
                                                    <button type="button" class="btn btn-primary btn-sm dropdown-toggle"
                                                        data-toggle="dropdown">
                                                        <i class="fas fa-cog"></i> Aksi
                                                    </button>
                                                    <div class="dropdown-menu dropdown-menu-right">
                                                        @can('view.users')
                                                            <a class="dropdown-item"
                                                                href="{{ route('users.show', $user->id) }}">
                                                                <i class="fas fa-eye text-info"></i> Detail
                                                            </a>
                                                        @endcan

                                                        @can('edit.users')
                                                            @if ($authIsSuperadmin || !$userIsSuperadmin)
                                                                <a class="dropdown-item"
                                                                    href="{{ route('users.edit', $user->id) }}">
                                                                    <i class="fas fa-edit text-warning"></i> Edit
                                                                </a>
                                                            @else
                                                                <a class="dropdown-item disabled text-muted"
                                                                    href="javascript:void(0)">
                                                                    <i class="fas fa-lock"></i> Tidak bisa edit superadmin
                                                                </a>
                                                            @endif
                                                        @endcan

                                                        @can('delete.users')
                                                            @if ($authIsSuperadmin || !$userIsSuperadmin)
                                                                <div class="dropdown-divider"></div>
                                                                <a class="dropdown-item btn-delete" href="javascript:void(0)"
                                                                    data-id="{{ $user->id }}"
                                                                    data-name="{{ $user->name }}"
                                                                    data-action="{{ route('users.destroy', $user->id) }}">
                                                                    <i class="fas fa-trash text-danger"></i> Hapus
                                                                </a>
                                                            @endif
                                                        @endcan
                                                    </div>
                                                </div>

                                                <!-- Fallback form -->
                                                <form id="delete-form-{{ $user->id }}"
                                                    action="{{ route('users.destroy', $user->id) }}" method="POST"
                                                    style="display:none;">
                                                    @csrf
                                                    @method('DELETE')
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center text-muted">
                                                <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                                                Tidak ada data user
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div class="mt-3">
                            <div class="row">
                                <div class="col-md-6 text-muted">
                                    Menampilkan {{ $users->firstItem() ?? 0 }} sampai {{ $users->lastItem() ?? 0 }} dari
                                    {{ $users->total() }} data
                                </div>
                                <div class="col-md-6">
                                    {{ $users->appends(request()->query())->links() }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection

@push('css')
    <style>
        .dropdown-menu {
            font-size: .9rem;
            z-index: 1050 !important;
        }

        .dropdown-item i {
            width: 20px;
            margin-right: 5px;
        }

        .table thead th {
            background: #f8f9fa;
            vertical-align: middle;
        }

        .badge {
            font-size: .85rem;
        }
    </style>
@endpush

@push('js')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        $(function() {
            $('select[name="per_page"]').on('change', function() {
                $(this).closest('form').submit();
            });

            function getCsrfToken() {
                const m = document.querySelector('meta[name="csrf-token"]');
                if (m && m.getAttribute('content')) return m.getAttribute('content');
                const i = document.querySelector('input[name="_token"]');
                if (i && i.value) return i.value;
                if (window.csrfToken) return window.csrfToken;
                return '';
            }

            // Delete confirm
            $(document).on('click', '.btn-delete', async function() {
                const id = $(this).data('id');
                const name = $(this).data('name');
                const action = $(this).data('action'); // route destroy
                const $row = $('#row-' + id);

                const confirm = await Swal.fire({
                    title: 'Konfirmasi Hapus',
                    html: `Apakah Anda yakin ingin menghapus user:<br><strong>${name}</strong>?`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: '<i class="fas fa-trash"></i> Ya, Hapus!',
                    cancelButtonText: '<i class="fas fa-times"></i> Batal',
                    reverseButtons: true,
                    focusCancel: true
                });

                if (!confirm.isConfirmed) return;

                // Tampilkan loading
                Swal.fire({
                    title: 'Menghapus...',
                    text: 'Mohon tunggu sebentar',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                try {
                    const token = getCsrfToken();
                    if (!token) throw new Error(
                        'CSRF token tidak ditemukan. Tambahkan <meta name="csrf-token" ...> di layout.'
                        );

                    const res = await fetch(action, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': token,
                            'Accept': 'application/json',
                            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                        },
                        body: new URLSearchParams({
                            '_method': 'DELETE'
                        })
                    });

                    const contentType = res.headers.get('Content-Type') || '';
                    let data = null;

                    if (contentType.includes('application/json')) {
                        data = await res.json().catch(() => ({}));
                    }

                    if (res.status === 419) throw new Error(
                        'Sesi kadaluarsa (419). Silakan refresh halaman.');
                    if (res.status === 403) throw new Error((data && data.message) ||
                        'Akses ditolak (403).');

                    if (res.ok) {
                        if (contentType.includes('application/json')) {
                            if (data && data.success) {
                                $row.fadeOut(200, function() {
                                    $(this).remove();
                                });
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil',
                                    text: data.message || 'User berhasil dihapus',
                                    timer: 1600,
                                    showConfirmButton: false
                                });
                                return;
                            }
                            // JSON tapi success false
                            throw new Error((data && data.message) || 'Gagal menghapus user.');
                        } else {
                            // Server balas HTML/redirect -> anggap sukses dan refresh
                            Swal.close();
                            window.location.reload();
                            return;
                        }
                    }

                    // Status tidak OK
                    throw new Error((data && data.message) ||
                        `Gagal menghapus user (HTTP ${res.status}).`);

                } catch (e) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: (e && e.message) ? e.message : 'Terjadi kesalahan tak terduga.',
                        showConfirmButton: true
                    });
                }
            });

            @if (session('success'))
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: '{{ session('success') }}',
                    timer: 3000,
                    showConfirmButton: false,
                    toast: true,
                    position: 'top-end'
                });
            @endif
        });
    </script>
@endpush
