@extends('layouts.app')

@section('title', 'Data Barang')

@section('content')
<div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-boxes text-primary"></i> Data Barang
                    </h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> Home</a></li>
                        <li class="breadcrumb-item active">Data Barang</li>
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
                                <i class="fas fa-list"></i> Daftar Barang
                            </h3>
                            <div class="card-tools d-flex align-items-center gap-1">
                                <a href="{{ route('barangs.template') }}" class="btn btn-outline-secondary btn-sm mr-2">
                                    <i class="fas fa-file-download"></i> Template
                                </a>
                                @can('create.barangs')
                                <a href="{{ route('barangs.import') }}" class="btn btn-warning btn-sm mr-2">
                                    <i class="fas fa-file-upload"></i> Import
                                </a>
                                @endcan
                                <a href="{{ route('barangs.export', request()->query()) }}" class="btn btn-success btn-sm mr-2">
                                    <i class="fas fa-file-excel"></i> Export Excel
                                </a>
                                @can('create.barangs')
                                <a href="{{ route('barangs.create') }}" class="btn btn-primary btn-sm">
                                    <i class="fas fa-plus"></i> Tambah Barang
                                </a>
                                @endcan
                            </div>
                        </div>
                        <div class="card-body">
                            <!-- Filter & Search Form -->
                            <form method="GET" action="{{ route('barangs.index') }}" class="mb-3">
                                <div class="row">
                                    <div class="col-md-4 col-xl-2">
                                        <div class="form-group">
                                            <label>Pencarian</label>
                                            <input type="text" name="search" class="form-control" 
                                                placeholder="Cari nama atau kode barang..." 
                                                value="{{ request('search') }}">
                                        </div>
                                    </div>
                                    <div class="col-md-4 col-xl-2">
                                        <div class="form-group">
                                            <label for="kategori_barang_id">Kategori Barang</label>
                                            <select name="kategori_barang_id" id="kategori_barang_id" class="form-control">
                                                <option value="">Semua Kategori</option>
                                                @foreach($kategoriBarangs as $kategori)
                                                <option value="{{ $kategori->id }}" {{ request('kategori_barang_id') == $kategori->id ? 'selected' : '' }}>
                                                    {{ $kategori->nama_kategori_barang }}
                                                </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-4 col-xl-2">
                                        <div class="form-group">
                                            <label>Satuan</label>
                                            <select name="satuan" class="form-control">
                                                <option value="">Semua Satuan</option>
                                                @foreach($satuan as $s)
                                                <option value="{{ $s }}" {{ request('satuan') == $s ? 'selected' : '' }}>
                                                    {{ strtoupper($s) }}
                                                </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-4 col-xl-2">
                                        <div class="form-group">
                                            <label>Urutkan</label>
                                            <select name="sort_by" class="form-control">
                                                <option value="created_at" {{ request('sort_by') == 'created_at' ? 'selected' : '' }}>Tanggal</option>
                                                <option value="nama_barang" {{ request('sort_by') == 'nama_barang' ? 'selected' : '' }}>Nama</option>
                                                <option value="kode_barang" {{ request('sort_by') == 'kode_barang' ? 'selected' : '' }}>Kode</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-4 col-xl-2">
                                        <div class="form-group">
                                            <label>Order</label>
                                            <select name="sort_order" class="form-control">
                                                <option value="asc" {{ request('sort_order') == 'asc' ? 'selected' : '' }}>A-Z / Terlama</option>
                                                <option value="desc" {{ request('sort_order') == 'desc' ? 'selected' : '' }}>Z-A / Terbaru</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-4 col-xl-2">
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
                                        <a href="{{ route('barangs.index') }}" class="btn btn-secondary">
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
                                            <th>Barcode</th>
                                            <th>Kode Barang</th>
                                            <th>Nama Barang</th>
                                            <th class="text-right">Stok</th>
                                            <th class="text-center">Satuan</th>
                                            @can('harga.barangs')
                                            <th class="text-right">Harga</th>
                                            @endcan
                                            <th>Deskripsi</th>
                                            <th width="10%" class="text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($barangs as $key => $barang)
                                        <tr>
                                            <td class="text-center">{{ $barangs->firstItem() + $key }}</td>
                                            <td>
                                                @if($barang->barcode_barang)
                                                    <code class="text-primary">{{ $barang->barcode_barang }}</code>
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($barang->kode_barang)
                                                    <strong>{{ $barang->kode_barang }}</strong>
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                            <td>
                                                <strong>{{ $barang->nama_barang }}</strong>
                                                @php($namaKategori = $barang->kategori_barang_id ? $kategoriBarangs->firstWhere('id', $barang->kategori_barang_id)?->nama_kategori_barang : null)
                                                <div class="small {{ $namaKategori ? 'text-muted' : 'text-warning' }}">
                                                    <i class="fas fa-tags"></i> {{ $namaKategori ?? 'Tanpa kategori' }}
                                                </div>
                                            </td>
                                            <td class="text-right">
                                                {{ number_format((int) ($barang->stok_ready ?? 0), 0, ',', '.') }}
                                            </td>
                                            <td class="text-center">
                                                @if($barang->satuan)
                                                    <span class="badge badge-info">{{ strtoupper($barang->satuan) }}</span>
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                            @can('harga.barangs')
                                            <td class="text-right">
                                                @if(!is_null($barang->harga))
                                                    Rp {{ number_format($barang->harga, 0, ',', '.') }}
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                            @endcan
                                            <td>
                                                @if($barang->deskripsi)
                                                    {{ Str::limit($barang->deskripsi, 50) }}
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                <div class="btn-group" role="group">
                                                    <button type="button" class="btn btn-primary btn-sm dropdown-toggle" data-toggle="dropdown" aria-expanded="false">
                                                        <i class="fas fa-cog"></i> Aksi
                                                    </button>
                                                    <div class="dropdown-menu dropdown-menu-right">
                                                        @can('view.barangs')

                                                        <a class="dropdown-item" href="{{ route('barangs.kartu_stok', $barang->id) }}">
                                                            <i class="fas fa-stock text-info"></i> Kartu Stok
                                                        </a>


                                                        <a class="dropdown-item" href="{{ route('barangs.show', $barang->id) }}">
                                                            <i class="fas fa-eye text-info"></i> Detail
                                                        </a>
                                                        <a class="dropdown-item" href="{{ route('barangs.label', $barang->id) }}">
                                                            <i class="fas fa-qrcode text-primary"></i> Cetak Label
                                                        </a>
                                                        @endcan

                                                        @can('edit.barangs')
                                                        <a class="dropdown-item" href="{{ route('barangs.edit', $barang->id) }}">
                                                            <i class="fas fa-edit text-warning"></i> Edit
                                                        </a>
                                                        @endcan

                                                        @can('delete.barangs')
                                                        <div class="dropdown-divider"></div>
                                                        <a class="dropdown-item btn-delete" 
                                                           href="javascript:void(0)"
                                                           data-id="{{ $barang->id }}"
                                                           data-name="{{ $barang->nama_barang }}">
                                                            <i class="fas fa-trash text-danger"></i> Hapus
                                                        </a>
                                                        @endcan
                                                    </div>
                                                </div>

                                                <!-- Hidden form for delete -->
                                                @can('delete.barangs')
                                                <form id="delete-form-{{ $barang->id }}" 
                                                      action="{{ route('barangs.destroy', $barang->id) }}" 
                                                      method="POST" 
                                                      style="display: none;">
                                                    @csrf
                                                    @method('DELETE')
                                                </form>
                                                @endcan
                                            </td>
                                        </tr>
                                        @empty
                                        <tr>
                                            <td colspan="{{ auth()->user() && auth()->user()->can('harga.barangs') ? 9 : 8 }}" class="text-center text-muted">
                                                <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                                                <p>Tidak ada data barang</p>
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
                                            Menampilkan {{ $barangs->firstItem() ?? 0 }} 
                                            sampai {{ $barangs->lastItem() ?? 0 }} 
                                            dari {{ $barangs->total() }} data
                                        </p>
                                    </div>
                                    <div class="col-md-6">
                                        {{ $barangs->appends(request()->query())->links() }}
                                    </div>
                                </div>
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
        font-size: 0.9rem;
        z-index: 1050 !important;
    }
    .dropdown-item {
        padding: 0.5rem 1rem;
        cursor: pointer;
    }
    .dropdown-item:hover {
        background-color: #f8f9fa;
    }
    .dropdown-item i {
        width: 20px;
        margin-right: 5px;
    }
    .card-primary.card-outline {
        border-top: 3px solid #007bff;
    }
    .table thead th {
        vertical-align: middle;
        background-color: #f8f9fa;
    }
    .btn-group .dropdown-toggle::after {
        margin-left: 0.5em;
    }
    
    /* Fix untuk dropdown yang terpotong */
    .table-responsive {
        overflow: visible !important;
    }
    
    .card-body {
        overflow: visible !important;
    }
    
    /* Pastikan dropdown muncul di atas elemen lain */
    .btn-group {
        position: static !important;
    }
    
    tbody tr {
        position: relative;
    }
    
    /* Alternatif: gunakan position relative pada td */
    tbody td {
        position: relative;
    }
</style>
@endpush

@push('js')
<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    $(document).ready(function() {
        // Auto submit form when changing per_page
        $('select[name="per_page"]').on('change', function() {
            $(this).closest('form').submit();
        });

        // Delete confirmation with SweetAlert2
        $('.btn-delete').on('click', function(e) {
            e.preventDefault();

            const id = $(this).data('id');
            const name = $(this).data('name');
            const $form = $(`#delete-form-${id}`);

            Swal.fire({
                title: 'Konfirmasi Hapus',
                html: `Apakah Anda yakin ingin menghapus barang:<br><strong>${name}</strong>?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: '<i class="fas fa-trash"></i> Ya, Hapus!',
                cancelButtonText: '<i class="fas fa-times"></i> Batal',
                reverseButtons: true,
                focusCancel: true
            }).then((result) => {
                if (result.isConfirmed) {
                    // Show loading
                    Swal.fire({
                        title: 'Menghapus...',
                        text: 'Mohon tunggu sebentar',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    $.ajax({
                        url: $form.attr('action'),
                        type: 'POST',
                        data: $form.serialize(),
                        dataType: 'json',
                        success: function(response) {
                            if (!response.success) {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Gagal!',
                                    text: response.message || 'Gagal menghapus barang'
                                });
                                return;
                            }

                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil!',
                                text: response.message || 'Barang berhasil dihapus',
                                timer: 1200,
                                showConfirmButton: false
                            }).then(() => {
                                window.location.reload();
                            });
                        },
                        error: function(xhr) {
                            const response = xhr.responseJSON || {};
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal!',
                                text: response.message || response.error || 'Gagal menghapus barang'
                            });
                        }
                    });
                }
            });
        });

        // Success message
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

        // Error message
        @if(session('error'))
            Swal.fire({
                icon: 'error',
                title: 'Gagal!',
                text: '{{ session('error') }}',
                showConfirmButton: true
            });
        @endif
    });
</script>
@endpush
