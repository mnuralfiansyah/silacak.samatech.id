@extends('layouts.app')
@section('title', 'Satuan Barang')
@section('content')
<div class="content-wrapper">
    <div class="content-header"><div class="container-fluid"><h1><i class="fas fa-balance-scale text-primary"></i> Satuan Barang</h1></div></div>
    <section class="content"><div class="container-fluid">
        @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
        <div class="card card-primary card-outline">
            <div class="card-header">
                @can('create.satuan_barangs')
                    <a href="{{ route('satuan_barangs.create') }}" class="btn btn-primary"><i class="fas fa-plus"></i> Tambah Satuan</a>
                @endcan
            </div>
            <div class="card-body">
                <p class="text-muted">Satuan digunakan bersama oleh seluruh proyek dan penyedia.</p>
                <form method="GET" action="{{ route('satuan_barangs.index') }}" class="mb-3">
                    <div class="input-group">
                        <input type="search" name="search" class="form-control" placeholder="Cari satuan..." value="{{ request('search') }}">
                        <div class="input-group-append"><button class="btn btn-primary" type="submit">Cari</button></div>
                    </div>
                </form>
                <div class="table-responsive"><table class="table table-bordered table-striped">
                    <thead><tr><th>No.</th><th>Nama Satuan</th><th>Deskripsi</th><th>Aksi</th></tr></thead>
                    <tbody>
                    @forelse($satuan_barangs as $satuan_barang)
                        <tr>
                            <td>{{ $satuan_barangs->firstItem() + $loop->index }}</td>
                            <td>{{ $satuan_barang->nama_satuan }}</td>
                            <td>{{ $satuan_barang->deskripsi ?: '-' }}</td>
                            <td>
                                @can('edit.satuan_barangs')<a href="{{ route('satuan_barangs.edit', $satuan_barang) }}" class="btn btn-warning btn-sm"><i class="fas fa-edit"></i> Edit</a>@endcan
                                @can('delete.satuan_barangs')
                                    <form class="d-inline" method="POST" action="{{ route('satuan_barangs.destroy', $satuan_barang) }}" onsubmit="return confirm('Hapus satuan ini?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-danger btn-sm" type="submit"><i class="fas fa-trash"></i> Hapus</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center">Belum ada satuan barang.</td></tr>
                    @endforelse
                    </tbody>
                </table></div>
                {{ $satuan_barangs->links() }}
            </div>
        </div>
    </div></section>
</div>
@endsection
