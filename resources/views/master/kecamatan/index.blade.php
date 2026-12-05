@extends('layouts.app')

@section('title', 'Data Kecamatan')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0"><i class="fas fa-city text-primary"></i> Data Kecamatan</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> Home</a></li>
                        <li class="breadcrumb-item active">Data Kecamatan</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">
                    <div class="card card-primary card-outline">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-list"></i> Daftar Kecamatan</h3>
                            <div class="card-tools d-flex align-items-center gap-1">
                                @include('master._tombol_import', ['rute' => 'kecamatans'])
                                <a href="{{ route('kecamatans.export', request()->query()) }}" class="btn btn-success btn-sm mr-2">
                                    <i class="fas fa-file-excel"></i> Export Excel
                                </a>
                                @can('create.kecamatans')
                                <a href="{{ route('kecamatans.create') }}" class="btn btn-primary btn-sm">
                                    <i class="fas fa-plus"></i> Tambah Kecamatan
                                </a>
                                @endcan
                            </div>
                        </div>

                        <div class="card-body">
                            <form method="GET" action="{{ route('kecamatans.index') }}" class="mb-3">
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>Pencarian</label>
                                            <input type="text" name="search" class="form-control" placeholder="Cari nama/kode kecamatan..." value="{{ request('search') }}">
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>Urutkan</label>
                                            <select name="sort_by" class="form-control">
                                                <option value="created_at" {{ request('sort_by') == 'created_at' ? 'selected' : '' }}>Tanggal</option>
                                                <option value="nama_kecamatan" {{ request('sort_by') == 'nama_kecamatan' ? 'selected' : '' }}>Nama</option>
                                                <option value="kode_kecamatan" {{ request('sort_by') == 'kode_kecamatan' ? 'selected' : '' }}>Kode</option>
                                                <option value="nama_kota" {{ request('sort_by') == 'nama_kota' ? 'selected' : '' }}>Kota</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label>Order</label>
                                            <select name="sort_order" class="form-control">
                                                <option value="asc" {{ request('sort_order') == 'asc' ? 'selected' : '' }}>Asc</option>
                                                <option value="desc" {{ request('sort_order') == 'desc' ? 'selected' : '' }}>Desc</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>Per Halaman</label>
                                            <select name="per_page" class="form-control">
                                                <option value="10" {{ request('per_page') == 10 ? 'selected' : '' }}>10</option>
                                                <option value="25" {{ request('per_page') == 25 ? 'selected' : '' }}>25</option>
                                                <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label>Kode Kota</label>
                                            <input type="text" name="kode_kota" class="form-control" placeholder="cth: 64 atau 64.02" value="{{ request('kode_kota') }}">
                                        </div>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-search"></i> Terapkan</button>
                            </form>

                            <div class="table-responsive">
                                <table class="table table-bordered table-striped">
                                    <thead>
                                        <tr>
                                            <th style="width: 60px">#</th>
                                            <th>Kode</th>
                                            <th>Nama Kecamatan</th>
                                            <th>Kota</th>
                                            <th>Dibuat</th>
                                            <th style="width: 140px">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($kecamatans as $i => $kecamatan)
                                            <tr id="row-{{ $kecamatan->id }}">
                                                <td>{{ $kecamatans->firstItem() + $i }}</td>
                                                <td>{{ $kecamatan->kode_kecamatan ?? '-' }}</td>
                                                <td>{{ $kecamatan->nama_kecamatan ?? '-' }}</td>
                                                <td>{{ $kecamatan->nama_kota ?? '-' }}</td>
                                                <td>{{ optional($kecamatan->created_at)->format('d/m/Y H:i') }}</td>
                                                <td class="text-center">
                                                    <div class="btn-group" role="group">
                                                        <button type="button" class="btn btn-primary btn-sm dropdown-toggle" data-toggle="dropdown" aria-expanded="false">
                                                            <i class="fas fa-cog"></i> Aksi
                                                        </button>
                                                        <div class="dropdown-menu dropdown-menu-right">
                                                            @can('view.kecamatans')
                                                            <a class="dropdown-item" href="{{ route('kecamatans.show', $kecamatan->id) }}">
                                                                <i class="fas fa-eye text-info"></i> Detail
                                                            </a>
                                                            @endcan
                                                            @can('edit.kecamatans')
                                                            <a class="dropdown-item" href="{{ route('kecamatans.edit', $kecamatan->id) }}">
                                                                <i class="fas fa-edit text-warning"></i> Edit
                                                            </a>
                                                            @endcan
                                                            @can('delete.kecamatans')
                                                            <div class="dropdown-divider"></div>
                                                            <a class="dropdown-item btn-delete" href="javascript:void(0)" data-id="{{ $kecamatan->id }}" data-name="{{ $kecamatan->nama_kecamatan }}" data-action="{{ route('kecamatans.destroy', $kecamatan->id) }}">
                                                                <i class="fas fa-trash text-danger"></i> Hapus
                                                            </a>
                                                            @endcan
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="text-center">Belum ada data</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            {{ $kecamatans->appends(request()->query())->links('pagination::bootstrap-4') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<form id="delete-form" method="POST" style="display:none;">
    @csrf
    @method('DELETE')
</form>

@push('css')
<link rel="stylesheet" href="{{ \URL::to('/') }}/plugins/sweetalert2-theme-bootstrap-4/bootstrap-4.min.css">
@endpush

@push('js')
<script src="{{ \URL::to('/') }}/plugins/sweetalert2/sweetalert2.min.js"></script>
<script>
function deleteKecamatan(id) {
    Swal.fire({
        title: 'Konfirmasi Hapus',
        text: 'Yakin ingin menghapus kecamatan ini?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Hapus',
        cancelButtonText: 'Batal',
        reverseButtons: true,
        focusCancel: true
    }).then((result) => {
        if (result.isConfirmed) {
            const form = document.getElementById('delete-form');
            form.action = '/master/kecamatans/' + id;
            form.submit();
        }
    });
}
</script>
@endpush

@push('js')
<script src="{{ \URL::to('/') }}/plugins/sweetalert2/sweetalert2.min.js"></script>
<script>
$(function () {
    $(document).on('click', '.btn-delete', async function (e) {
        e.preventDefault();
        const id = $(this).data('id');
        const name = $(this).data('name');
        const action = $(this).data('action');
        const $row = $('#row-' + id);

        const confirmRes = await Swal.fire({
            title: 'Konfirmasi Hapus',
            html: 'Apakah Anda yakin ingin menghapus kecamatan:<br><strong>' + (name || '-') + '</strong>?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Hapus',
            cancelButtonText: 'Batal',
            reverseButtons: true,
            focusCancel: true
        });

        if (!confirmRes.isConfirmed) return;

        Swal.fire({
            title: 'Menghapus...',
            text: 'Mohon tunggu sebentar',
            allowOutsideClick: false,
            allowEscapeKey: false,
            didOpen: () => { Swal.showLoading(); }
        });

        try {
            const token = document.querySelector('meta[name=\"csrf-token\"]').getAttribute('content');
            const res = await fetch(action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': token,
                    'Accept': 'application/json'
                },
                body: new URLSearchParams({ '_method': 'DELETE' })
            });

        	if (res.ok) {
                Swal.fire({ icon: 'success', title: 'Berhasil', text: 'Kecamatan telah dihapus', timer: 800, showConfirmButton: false })
                    .then(() => { window.location.reload(); });
            } else {
                Swal.fire({ icon: 'error', title: 'Gagal', text: 'Gagal menghapus kecamatan' });
            }
        } catch (e) {
            Swal.fire({ icon: 'error', title: 'Error', text: e.message });
        }
    });
});
</script>
@endpush
@endsection
