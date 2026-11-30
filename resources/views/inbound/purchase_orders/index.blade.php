@extends('layouts.app')

@section('title', 'PO Vendor')

@section('content')
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">
                            <i class="fas fa-file-invoice text-primary"></i> PO Vendor
                        </h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item">
                                <a href="{{ route('dashboard') }}">
                                    <i class="fas fa-home"></i> Home
                                </a>
                            </li>
                            <li class="breadcrumb-item active">PO Vendor</li>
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
                                    <i class="fas fa-list"></i> Daftar PO Vendor
                                </h3>
                                <div class="card-tools">
                                    @can('create.purchase_orders')
                                        <a href="{{ route('purchase_orders.create') }}" class="btn btn-primary btn-sm">
                                            <i class="fas fa-plus"></i> Tambah PO
                                        </a>
                                    @endcan
                                </div>
                            </div>

                            <div class="card-body">
                                <!-- Filter & Search Form -->
                                <form method="GET" action="{{ route('purchase_orders.index') }}" class="mb-3">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>Pencarian</label>
                                                <input type="text" name="search" class="form-control"
                                                    placeholder="Cari nomor atau nama vendor..."
                                                    value="{{ request('search') }}">
                                            </div>
                                        </div>

                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Urutkan</label>
                                                <select name="sort_by" class="form-control">
                                                    @php $sb = request('sort_by','created_at'); @endphp
                                                    <option value="created_at" {{ $sb == 'created_at' ? 'selected' : '' }}>
                                                        Tanggal Dibuat</option>
                                                    <option value="nomor" {{ $sb == 'nomor' ? 'selected' : '' }}>Nomor
                                                    </option>
                                                    <option value="tanggal" {{ $sb == 'tanggal' ? 'selected' : '' }}>Tanggal
                                                    </option>
                                                    <option value="tanggal_deadline"
                                                        {{ $sb == 'tanggal_deadline' ? 'selected' : '' }}>Deadline</option>
                                                </select>
                                            </div>
                                        </div>

                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <label>Order</label>
                                                <select name="sort_order" class="form-control">
                                                    @php $so = request('sort_order','desc'); @endphp
                                                    <option value="asc" {{ $so == 'asc' ? 'selected' : '' }}>Asc
                                                    </option>
                                                    <option value="desc" {{ $so == 'desc' ? 'selected' : '' }}>Desc
                                                    </option>
                                                </select>
                                            </div>
                                        </div>

                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Per Halaman</label>
                                                <select name="per_page" class="form-control">
                                                    @foreach ([10, 25, 50, 100] as $pp)
                                                        <option value="{{ $pp }}"
                                                            {{ (int) request('per_page', 10) === $pp ? 'selected' : '' }}>
                                                            {{ $pp }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search"></i> Filter
                                    </button>
                                    <a href="{{ route('purchase_orders.index') }}" class="btn btn-secondary">
                                        <i class="fas fa-redo"></i> Reset
                                    </a>
                                </form>

                                <!-- Table -->
                                <div class="table-responsive" style="overflow: visible;">
                                    <table class="table table-bordered table-hover">
                                        <thead class="thead-light">
                                            <tr>
                                                <th width="5%" class="text-center">No</th>
                                                <th>Nomor</th>
                                                <th>Tanggal</th>
                                                <th>Deadline</th>
                                                <th>Vendor</th>
                                                <th class="text-right">Jumlah Qty</th>
                                                <th>Status</th>
                                                <th width="10%" class="text-center">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($purchase_orders as $idx => $po)
                                                <tr id="row-{{ $po->id }}" class="{{ $po->warna }}">
                                                    <td class="text-center">{{ $purchase_orders->firstItem() + $idx }}</td>

                                                    <td>
                                                        <strong>{{ $po->nomor }}</strong>
                                                    </td>

                                                    <td>{{ optional($po->tanggal)->format('d/m/Y') }}</td>
                                                    <td>{{ optional($po->tanggal_deadline)->format('d/m/Y') }}</td>

                                                    <td>{{ $po->vendor->nama_vendor ?? '-' }}</td>

                                                    <td class="text-right">

                                                        {{ number_format((int) $po->jumlah_qty) }}
                                                    </td>

                                                    <td>{{ $po->status_keterangan ?? 'Belum Verifikasi' }}</td>

                                                    <td class="text-center">
                                                        <div class="btn-group" role="group">
                                                            <button type="button"
                                                                class="btn btn-primary btn-sm dropdown-toggle"
                                                                data-toggle="dropdown" aria-expanded="false">
                                                                <i class="fas fa-cog"></i> Aksi
                                                            </button>
                                                            <div class="dropdown-menu dropdown-menu-right">
                                                                @can('view.purchase_orders')
                                                                    <a class="dropdown-item"
                                                                        href="{{ route('purchase_orders.show', $po->id) }}">
                                                                        <i class="fas fa-eye text-info"></i> Detail
                                                                    </a>

                                                                    <a class="dropdown-item" target="_blank"
                                                                        href="{{ route('purchase_orders.barcode', $po->id) }}">
                                                                        <i class="fas fa-qrcode text-primary"></i> Cetak Label
                                                                    </a>
                                                                @endcan

                                                                @if (!$po->is_verified)
                                                                    @can('edit.purchase_orders')
                                                                        <a class="dropdown-item"
                                                                            href="{{ route('purchase_orders.edit', $po->id) }}">
                                                                            <i class="fas fa-edit text-warning"></i> Edit
                                                                        </a>
                                                                    @endcan
                                                                @endif

                                                                @if (!$po->is_verified)
                                                                    @can('delete.purchase_orders')
                                                                        <div class="dropdown-divider"></div>
                                                                        <a class="dropdown-item btn-delete"
                                                                            href="javascript:void(0)"
                                                                            data-id="{{ $po->id }}"
                                                                            data-name="{{ $po->nomor }}"
                                                                            data-action="{{ route('purchase_orders.destroy', $po->id) }}">
                                                                            <i class="fas fa-trash text-danger"></i> Hapus
                                                                        </a>
                                                                    @endcan
                                                                @endif
                                                            </div>
                                                        </div>

                                                        @if (!$po->is_verified)
                                                            @can('delete.purchase_orders')
                                                                <!-- Hidden form fallback (non-JS) -->
                                                                <form id="delete-form-{{ $po->id }}"
                                                                    action="{{ route('purchase_orders.destroy', $po->id) }}"
                                                                    method="POST" style="display:none;">
                                                                    @csrf
                                                                    @method('DELETE')
                                                                </form>
                                                            @endcan
                                                        @endif
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="8" class="text-center text-muted">
                                                        <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                                                        <p>Tidak ada data PO Vendor</p>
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
                                                Menampilkan {{ $purchase_orders->firstItem() ?? 0 }}
                                                sampai {{ $purchase_orders->lastItem() ?? 0 }}
                                                dari {{ $purchase_orders->total() }} data
                                            </p>
                                        </div>
                                        <div class="col-md-6">
                                            {{ $purchase_orders->appends(request()->query())->links() }}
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

        .table-responsive,
        .card-body {
            overflow: visible !important;
        }

        .btn-group,
        tbody tr,
        tbody td {
            position: relative;
        }



        /* Gunakan warna lembut agar tetap nyaman di mode terang/gelap */
        tr.row-warning>td {
            background-color: #fff9db !important;
            /* kuning muda */
            color: #000 !important;
        }

        tr.row-pink>td {
            background-color: #ffe3ed !important;
            /* pink lembut */
            color: #000 !important;
        }

        tr.row-white>td {
            background-color: #ffffff !important;
            /* putih biasa */
            color: #000 !important;
        }

        /* Saat hover, jangan ubah warna */
        tr.row-warning:hover>td,
        tr.row-pink:hover>td,
        tr.row-white:hover>td {
            background-color: inherit !important;
        }

        /* Pastikan border tetap halus */
        .table-hover tbody tr.row-warning td,
        .table-hover tbody tr.row-pink td {
            border-color: #dee2e6;
        }
    </style>



    </style>
@endpush

@push('js')
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Auto submit form when changing per_page
            const perPage = document.querySelector('select[name="per_page"]');
            if (perPage) {
                perPage.addEventListener('change', function() {
                    this.closest('form').submit();
                });
            }

            // Delete via AJAX (tanpa redirect). Refresh/row remove hanya jika sukses.
            document.addEventListener('click', async function(e) {
                const btn = e.target.closest('.btn-delete');
                if (!btn) return;

                const id = btn.dataset.id;
                const name = btn.dataset.name;
                const action = btn.dataset.action;
                const row = document.getElementById('row-' + id);

                const confirm = await Swal.fire({
                    title: 'Konfirmasi Hapus',
                    html: `Hapus PO Vendor:<br><strong>${name}</strong>?`,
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
                    const token = tokenMeta ? tokenMeta.getAttribute('content') : (tokenInput ?
                        tokenInput.value : '');

                    const res = await fetch(action, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': token,
                            'Accept': 'application/json'
                        },
                        body: new URLSearchParams({
                            '_method': 'DELETE'
                        })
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
                                    text: data.message || 'PO Vendor berhasil dihapus',
                                    timer: 1600,
                                    showConfirmButton: false
                                });
                                return;
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Gagal',
                                    text: (data && data.message) ? data.message :
                                        'Gagal menghapus PO Vendor.',
                                    showConfirmButton: true
                                });
                                return;
                            }
                        } else {
                            // HTML/redirect -> anggap sukses dan refresh
                            Swal.close();
                            window.location.reload();
                            return;
                        }
                    } else {
                        let errMsg = 'Gagal menghapus PO Vendor.';
                        if (contentType.includes('application/json')) {
                            const data = await res.json().catch(() => ({}));
                            if (data && data.message) errMsg = data.message;
                        }
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: errMsg,
                            showConfirmButton: true
                        });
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
