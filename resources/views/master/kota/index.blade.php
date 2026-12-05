@extends('layouts.app')

@section('title', 'Data Kota')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0"><i class="fas fa-city text-primary"></i> Data Kota</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> Home</a></li>
                        <li class="breadcrumb-item active">Data Kota</li>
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
                            <h3 class="card-title"><i class="fas fa-list"></i> Daftar Kota</h3>
                            <div class="card-tools d-flex align-items-center gap-1">
                                @include('master._tombol_import', ['rute' => 'kotas'])
                                <a href="{{ route('kotas.export', request()->query()) }}" class="btn btn-success btn-sm mr-2">
                                    <i class="fas fa-file-excel"></i> Export Excel
                                </a>
                                @can('create.kotas')
                                <a href="{{ route('kotas.create') }}" class="btn btn-primary btn-sm">
                                    <i class="fas fa-plus"></i> Tambah Kota
                                </a>
                                @endcan
                            </div>
                        </div>

                        <div class="card-body">
                            <form method="GET" action="{{ route('kotas.index') }}" class="mb-3">
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>Pencarian</label>
                                            <input type="text" name="search" class="form-control" placeholder="Cari nama/kode kota..." value="{{ request('search') }}">
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>Urutkan</label>
                                            <select name="sort_by" class="form-control">
                                                <option value="created_at" {{ request('sort_by') == 'created_at' ? 'selected' : '' }}>Tanggal</option>
                                                <option value="nama_kota" {{ request('sort_by') == 'nama_kota' ? 'selected' : '' }}>Nama</option>
                                                <option value="kode_kota" {{ request('sort_by') == 'kode_kota' ? 'selected' : '' }}>Kode</option>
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
                                </div>
                                <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-search"></i> Terapkan</button>
                            </form>

                            <div class="table-responsive">
                                <table class="table table-bordered table-striped">
                                    <thead>
                                        <tr>
                                            <th style="width: 60px">#</th>
                                            <th>Kode</th>
                                            <th>Nama Kota</th>
                                            <th>Dibuat</th>
                                            <th style="width: 140px">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($kotas as $i => $kota)
                                            <tr id="row-{{ $kota->id }}">
                                                <td>{{ $kotas->firstItem() + $i }}</td>
                                                <td>{{ $kota->kode_kota ?? '-' }}</td>
                                                <td>{{ $kota->nama_kota ?? '-' }}</td>
                                                <td>{{ optional($kota->created_at)->format('d/m/Y H:i') }}</td>
                                                <td class="text-center">
                                                    <div class="btn-group" role="group">
                                                        <button type="button" class="btn btn-primary btn-sm dropdown-toggle" data-toggle="dropdown" aria-expanded="false">
                                                            <i class="fas fa-cog"></i> Aksi
                                                        </button>
                                                        <div class="dropdown-menu dropdown-menu-right">
                                                            @can('view.kotas')
                                                            <a class="dropdown-item" href="{{ route('kotas.show', $kota->id) }}">
                                                                <i class="fas fa-eye text-info"></i> Detail
                                                            </a>
                                                            @endcan
                                                            @can('edit.kotas')
                                                            <a class="dropdown-item" href="{{ route('kotas.edit', $kota->id) }}">
                                                                <i class="fas fa-edit text-warning"></i> Edit
                                                            </a>
                                                            @endcan
                                                            @can('delete.kotas')
                                                            <div class="dropdown-divider"></div>
                                                            <a class="dropdown-item btn-delete" href="javascript:void(0)" data-id="{{ $kota->id }}" data-name="{{ $kota->nama_kota }}" data-action="{{ route('kotas.destroy', $kota->id) }}">
                                                                <i class="fas fa-trash text-danger"></i> Hapus
                                                            </a>
                                                            @endcan
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="text-center">Belum ada data</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            {{ $kotas->appends(request()->query())->links() }}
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
function deleteKota(id) {
    Swal.fire({
        title: 'Konfirmasi Hapus',
        text: 'Yakin ingin menghapus kota ini?',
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
            form.action = '/master/kotas/' + id;
            form.submit();
        }
    });
}
</script>
@endpush

@push('js')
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
            html: 'Apakah Anda yakin ingin menghapus kota:<br><strong>' + (name || '-') + '</strong>?',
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
            const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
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
                Swal.fire({ icon: 'success', title: 'Berhasil', text: 'Kota telah dihapus', timer: 800, showConfirmButton: false })
                    .then(() => { window.location.reload(); });
            } else {
                Swal.fire({ icon: 'error', title: 'Gagal', text: 'Gagal menghapus kota' });
            }
        } catch (e) {
            Swal.fire({ icon: 'error', title: 'Error', text: e.message });
        }
    });
});
</script>
@endpush
@endsection
