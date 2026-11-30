@extends('layouts.app')

@section('title', 'Data Siswa')

@section('content')
    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0"><i class="fas fa-user-graduate text-primary"></i> Data Siswa</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                            <li class="breadcrumb-item active">Data Siswa</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <section class="content">
            <div class="container-fluid">
                <div class="card card-primary card-outline">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title">Daftar Siswa</h3>
                        <div class="d-flex align-items-center">
                            <a href="{{ route('siswas.template') }}" class="btn btn-outline-secondary btn-sm mr-2">
                                <i class="fas fa-file-download"></i> Template
                            </a>
                            <a href="{{ route('siswas.import') }}" class="btn btn-warning btn-sm mr-2">
                                <i class="fas fa-file-upload"></i> Import
                            </a>
                            <a href="{{ route('siswas.export', request()->query()) }}" class="btn btn-success btn-sm mr-2">
                                <i class="fas fa-file-excel"></i> Export Excel
                            </a>
                            @can('create.siswas')
                                <a href="{{ route('siswas.create') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Tambah Siswa</a>
                            @endcan
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Filter & Search Form -->
                        <form method="GET" action="{{ route('siswas.index') }}" class="mb-3">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>Pencarian</label>
                                        <input type="text" name="search" class="form-control" placeholder="Cari nama / NIS / NISN / no HP" value="{{ request('search') }}">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>Urutkan</label>
                                        <select name="sort_by" class="form-control">
                                            <option value="created_at" {{ request('sort_by') == 'created_at' ? 'selected' : '' }}>Tanggal</option>
                                            <option value="nama" {{ request('sort_by') == 'nama' ? 'selected' : '' }}>Nama</option>
                                            <option value="tingkat_kelas" {{ request('sort_by') == 'tingkat_kelas' ? 'selected' : '' }}>Kelas</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label>Order</label>
                                        <select name="sort_order" class="form-control">
                                            <option value="asc" {{ request('sort_order') == 'asc' ? 'selected' : '' }}>A-Z / Terlama</option>
                                            <option value="desc" {{ request('sort_order') == 'desc' ? 'selected' : '' }}>Z-A / Terbaru</option>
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
                                            <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>100</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Filter</button>
                            <a href="{{ route('siswas.index') }}" class="btn btn-secondary"><i class="fas fa-redo"></i> Reset</a>
                        </form>

                        <!-- Table -->
                        <div class="table-responsive" style="overflow: visible;">
                            <table class="table table-bordered table-striped table-hover">
                                <thead class="thead-light">
                                    <tr>
                                        <th width="5%" class="text-center">No</th>
                                        <th>NIS</th>
                                        <th>NISN</th>
                                        <th>Nama</th>
                                        <th>Kelas</th>
                                        <th>Jurusan</th>
                                        <th>Status</th>
                                        <th>No. HP</th>
                                        <th width="10%" class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($siswas as $idx => $siswa)
                                    <tr>
                                        <td class="text-center">{{ $siswas->firstItem() + $idx }}</td>
                                        <td>{{ $siswa->nis ?? '-' }}</td>
                                        <td>{{ $siswa->nisn ?? '-' }}</td>
                                        <td><strong>{{ $siswa->nama_lengkap ?? $siswa->nama }}</strong></td>
                                        <td>{{ $siswa->tingkat_kelas ?? '-' }}</td>
                                        <td>{{ $siswa->jurusan ?? '-' }}</td>
                                        <td>{{ $siswa->status_siswa ?? '-' }}</td>
                                        <td>{{ $siswa->no_hp_siswa ?? '-' }}</td>
                                        <td class="text-center">
                                            <div class="btn-group" role="group">
                                                <button type="button" class="btn btn-primary btn-sm dropdown-toggle" data-toggle="dropdown" aria-expanded="false">
                                                    <i class="fas fa-cog"></i> Aksi
                                                </button>
                                                <div class="dropdown-menu dropdown-menu-right">
                                                    @can('view.siswas')
                                                    <a class="dropdown-item" href="{{ route('siswas.show', $siswa->id) }}">
                                                        <i class="fas fa-eye text-info"></i> Detail
                                                    </a>
                                                    @endcan
                                                    @can('edit.siswas')
                                                    <a class="dropdown-item" href="{{ route('siswas.edit', $siswa->id) }}">
                                                        <i class="fas fa-edit text-warning"></i> Edit
                                                    </a>
                                                    @endcan
                                                    @can('delete.siswas')
                                                    <div class="dropdown-divider"></div>
                                                    <a class="dropdown-item" href="#" onclick="event.preventDefault(); document.getElementById('del-{{ $siswa->id }}').submit();">
                                                        <i class="fas fa-trash text-danger"></i> Hapus
                                                    </a>
                                                    <form id="del-{{ $siswa->id }}" action="{{ route('siswas.destroy', $siswa->id) }}" method="POST" style="display:none;">
                                                        @csrf
                                                        @method('DELETE')
                                                    </form>
                                                    @endcan
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="9" class="text-center text-muted">
                                            <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                                            <p>Tidak ada data siswa</p>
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
                                        Menampilkan {{ $siswas->firstItem() ?? 0 }} sampai {{ $siswas->lastItem() ?? 0 }} dari {{ $siswas->total() }} data
                                    </p>
                                </div>
                                <div class="col-md-6">
                                    {{ $siswas->appends(request()->query())->links() }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
