@extends('layouts.app')

@section('title', 'Terima Barang')

@section('content')
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">
                            <i class="fas fa-dolly text-primary"></i> Terima Barang
                        </h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item">
                                <a href="{{ route('dashboard') }}">
                                    <i class="fas fa-home"></i> Home
                                </a>
                            </li>
                            <li class="breadcrumb-item active">Terima Barang</li>
                        </ol>
                    </div>
                </div>

                @if (session('success'))
                    <div class="alert alert-success my-2">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger my-2">{{ session('error') }}</div>
                @endif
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
                                    <i class="fas fa-list"></i> Daftar Terima Barang
                                </h3>
                                <div class="card-tools">
                                    @can('create.receiving_barangs')
                                        <a href="{{ route('receiving_barangs.create') }}" class="btn btn-primary btn-sm">
                                            <i class="fas fa-plus"></i> Tambah Terima Barang
                                        </a>
                                    @endcan
                                </div>
                            </div>

                            <div class="card-body">
                                <!-- Filter & Search Form -->
                                <form method="GET" action="{{ route('receiving_barangs.index') }}" class="mb-3">
                                    <div class="bg-light rounded p-2">
                                        <div class="d-flex flex-wrap align-items-end" style="gap:.75rem;">
                                            <div style="min-width:240px;">
                                                <label class="mb-1 small">Pencarian</label>
                                                <input type="text" name="search" class="form-control form-control-sm" placeholder="Nomor / Vendor / Ekspedisi" value="{{ request('search') }}">
                                            </div>
                                            <div>
                                                <label class="mb-1 small">Dari</label>
                                                <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}">
                                            </div>
                                            <div>
                                                <label class="mb-1 small">Sampai</label>
                                                <input type="date" name="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}">
                                            </div>
                                            <div>
                                                <label class="mb-1 small">Status Verifikasi</label>
                                                <select name="is_verified" class="form-control form-control-sm">
                                                    <option value="" {{ request('is_verified', '')==='' ? 'selected' : '' }}>Semua</option>
                                                    <option value="1" {{ request('is_verified')==='1' ? 'selected' : '' }}>Sudah Diverifikasi</option>
                                                    <option value="0" {{ request('is_verified')==='0' ? 'selected' : '' }}>Belum Diverifikasi</option>
                                                </select>
                                            </div>
                                            <div class="ml-auto">
                                                <label class="mb-1 small">Per Halaman</label>
                                                <select name="per_page" class="form-control form-control-sm">
                                                    @foreach ([10, 25, 50, 100] as $pp)
                                                        <option value="{{ $pp }}" {{ (int) request('per_page', 10) === $pp ? 'selected' : '' }}>{{ $pp }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div>
                                                <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i> Tampilkan</button>
                                                <a href="{{ route('receiving_barangs.index') }}" class="btn btn-secondary btn-sm"><i class="fas fa-redo"></i> Reset</a>
                                            </div>
                                        </div>
                                    </div>
                                </form>

                                <!-- Table -->
                                <div class="table-responsive" style="overflow: visible;">
                                    <table class="table table-bordered table-hover">
                                        <thead class="thead-light">
                                            <tr>
                                                <th width="5%" class="text-center">No</th>
                                                <th>Nomor</th>
                                                <th>Tanggal</th>
                                                <th>Vendor</th>
                                                <th>Ekspedisi</th>
                                                <th class="text-right">Biaya Ekspedisi</th>
                                                <th>Status Verifikasi</th>
                                     
                                                <th width="10%" class="text-center">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($receiving_barangs as $idx => $rcv)
                                                <tr id="row-{{ $rcv->id }}">
                                                    <td class="text-center">{{ $receiving_barangs->firstItem() + $idx }}</td>
                                                    <td><strong>{{ $rcv->nomor }}</strong></td>
                                                    <td>{{ optional($rcv->tanggal)->format('d/m/Y') }}</td>
                                                    <td>{{ $rcv->nama_vendor ?? optional($rcv->vendor)->nama_vendor ?? '-' }}</td>
                                                    <td>{{ $rcv->nama_ekspedisi ?? optional($rcv->ekspedisi)->nama_ekspedisi ?? '-' }}</td>
                                                    <td class="text-right">{{ number_format((int) $rcv->biaya_ekspedisi) }}</td>
                                                    <td>
                                                        @if($rcv->is_verified)
                                                            <span class="badge badge-success"><i class="fas fa-check-circle"></i> Sudah Diverifikasi</span>
                                                        @else
                                                            <span class="badge badge-warning"><i class="fas fa-clock"></i> Belum Diverifikasi</span>
                                                        @endif
                                                    </td>

                                                    <td class="text-center">
                                                        <div class="btn-group" role="group">
                                                            <button type="button"
                                                                    class="btn btn-primary btn-sm dropdown-toggle"
                                                                    data-toggle="dropdown" aria-expanded="false">
                                                                <i class="fas fa-cog"></i> Aksi
                                                            </button>
                                                            <div class="dropdown-menu dropdown-menu-right">
                                                                @can('view.receiving_barangs')
                                                                    <a class="dropdown-item"
                                                                       href="{{ route('receiving_barangs.show', $rcv->id) }}">
                                                                        <i class="fas fa-eye text-info"></i> Detail
                                                                    </a>
                                                                @endcan

                                                                @can('edit.receiving_barangs')
                                                                    @if(!$rcv->is_verified)
                                                                        <a class="dropdown-item" href="{{ route('receiving_barangs.edit', $rcv->id) }}">
                                                                            <i class="fas fa-edit text-warning"></i> Edit
                                                                        </a>
                                                                    @endif
                                                                @endcan

                                                                @can('delete.receiving_barangs')
                                                                    @if(!$rcv->is_verified)
                                                                        <div class="dropdown-divider"></div>
                                                                        <a class="dropdown-item btn-delete" href="javascript:void(0)"
                                                                           data-id="{{ $rcv->id }}" data-name="{{ $rcv->nomor }}"
                                                                           data-action="{{ route('receiving_barangs.destroy', $rcv->id) }}">
                                                                            <i class="fas fa-trash text-danger"></i> Hapus
                                                                        </a>
                                                                    @endif
                                                                @endcan
                                                            </div>
                                                        </div>

                                                        @can('delete.receiving_barangs')
                                                            <!-- Hidden form fallback (non-JS) -->
                                                            <form id="delete-form-{{ $rcv->id }}"
                                                                  action="{{ route('receiving_barangs.destroy', $rcv->id) }}"
                                                                  method="POST" style="display:none;">
                                                                @csrf
                                                                @method('DELETE')
                                                            </form>
                                                        @endcan
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="8" class="text-center text-muted">
                                                        <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                                                        <p>Tidak ada data receiving</p>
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
                                                Menampilkan {{ $receiving_barangs->firstItem() ?? 0 }}
                                                sampai {{ $receiving_barangs->lastItem() ?? 0 }}
                                                dari {{ $receiving_barangs->total() }} data
                                            </p>
                                        </div>
                                        <div class="col-md-6">
                                            {{ $receiving_barangs->appends(request()->query())->links() }}
                                        </div>
                                    </div>
                                </div>
                            </div> <!-- /.card-body -->
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection

@push('css')
    <style>
        .dropdown-menu { font-size: 0.9rem; z-index: 1050 !important; }
        .dropdown-item { padding: 0.5rem 1rem; cursor: pointer; }
        .dropdown-item:hover { background-color: #f8f9fa; }
        .dropdown-item i { width: 20px; margin-right: 5px; }
        .card-primary.card-outline { border-top: 3px solid #007bff; }
        .table thead th { vertical-align: middle; background-color: #f8f9fa; }
        .btn-group .dropdown-toggle::after { margin-left: 0.5em; }
        .table-responsive, .card-body { overflow: visible !important; }
        .btn-group, tbody tr, tbody td { position: relative; }

        /* Badge konsisten di dark/light */
        .badge-warning { color: #000; }
    </style>
@endpush

@push('js')
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Auto submit per_page
            const perPage = document.querySelector('select[name="per_page"]');
            if (perPage) {
                perPage.addEventListener('change', function() {
                    this.closest('form').submit();
                });
            }

            // Delete via AJAX
            document.addEventListener('click', async function(e) {
                const btn = e.target.closest('.btn-delete');
                if (!btn) return;

                const id = btn.dataset.id;
                const name = btn.dataset.name;
                const action = btn.dataset.action;
                const row = document.getElementById('row-' + id);

                const confirm = await Swal.fire({
                    title: 'Konfirmasi Hapus',
                    html: `Hapus Receiving:<br><strong>${name}</strong>?`,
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

                Swal.fire({
                    title: 'Menghapus...',
                    text: 'Mohon tunggu sebentar',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    didOpen: () => Swal.showLoading()
                });

                try {
                    const tokenMeta = document.querySelector('meta[name="csrf-token"]');
                    const tokenInput = document.querySelector('input[name="_token"]');
                    const token = tokenMeta ? tokenMeta.getAttribute('content') : (tokenInput ? tokenInput.value : '');

                    const res = await fetch(action, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': token,
                            'Accept': 'application/json'
                        },
                        body: new URLSearchParams({ '_method': 'DELETE' })
                    });

                    const contentType = res.headers.get('Content-Type') || '';

                    if (res.ok) {
                        if (contentType.includes('application/json')) {
                            const data = await res.json().catch(() => ({}));
                            if (data && data.success) {
                                if (row) {
                                    row.style.transition = 'opacity .2s ease';
                                    row.style.opacity = '0';
                                    setTimeout(() => row.remove(), 220);
                                }
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil',
                                    text: data.message || 'Receiving berhasil dihapus',
                                    timer: 1600,
                                    showConfirmButton: false
                                });
                                return;
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Gagal',
                                    text: (data && data.message) ? data.message : 'Gagal menghapus Receiving.',
                                    showConfirmButton: true
                                });
                                return;
                            }
                        } else {
                            Swal.close();
                            window.location.reload();
                            return;
                        }
                    } else {
                        let errMsg = 'Gagal menghapus Receiving.';
                        if (contentType.includes('application/json')) {
                            const data = await res.json().catch(() => ({}));
                            if (data && data.message) errMsg = data.message;
                        }
                        Swal.fire({ icon: 'error', title: 'Gagal', text: errMsg, showConfirmButton: true });
                    }
                } catch (e) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: (e && e.message) ? e.message : 'Terjadi kesalahan tak terduga.',
                        showConfirmButton: true
                    });
                }
            });

            // Flash message (opsional)
            @if (session('success'))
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

            @if (session('error'))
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
