@extends('layouts.app')

@section('title', 'Ekstra Order')

@section('content')
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">
                            <i class="fas fa-box-open text-primary"></i> Ekstra Order
                        </h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item">
                                <a href="{{ route('dashboard') }}">
                                    <i class="fas fa-home"></i> Home
                                </a>
                            </li>
                            <li class="breadcrumb-item active">Ekstra Order</li>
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
                                    <i class="fas fa-list"></i> Daftar Ekstra Order
                                </h3>
                                <div class="card-tools">
                                    @can('create.ekstra_orders')
                                        <a href="{{ route('ekstra_orders.create') }}" class="btn btn-primary btn-sm">
                                            <i class="fas fa-plus"></i> Tambah Ekstra Order
                                        </a>
                                    @endcan
                                </div>
                            </div>

                            <div class="card-body">
                                <!-- Filter & Search Form -->
                                <form method="GET" action="{{ route('ekstra_orders.index') }}" class="mb-3">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>Pencarian</label>
                                                <input type="text" name="search" class="form-control"
                                                    placeholder="Cari kode atau nama barang..."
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
                                                    <option value="kode_barang" {{ $sb == 'kode_barang' ? 'selected' : '' }}>
                                                        Kode Barang</option>
                                                    <option value="nama_barang" {{ $sb == 'nama_barang' ? 'selected' : '' }}>
                                                        Nama Barang</option>
                                                    <option value="qty_order" {{ $sb == 'qty_order' ? 'selected' : '' }}>
                                                        Qty Order</option>
                                                    <option value="qty_po" {{ $sb == 'qty_po' ? 'selected' : '' }}>
                                                        Qty PO</option>
                                                    <option value="qty_ekstra" {{ $sb == 'qty_ekstra' ? 'selected' : '' }}>
                                                        Qty Ekstra</option>
                                                    <option value="qty_total" {{ $sb == 'qty_total' ? 'selected' : '' }}>
                                                        Qty Total</option>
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
                                    <a href="{{ route('ekstra_orders.index') }}" class="btn btn-secondary">
                                        <i class="fas fa-redo"></i> Reset
                                    </a>
                                </form>

                                <!-- Table -->
                                <div class="table-responsive" style="overflow: visible;">
                                    <table class="table table-bordered table-hover">
                                        <thead class="thead-light">
                                            <tr>
                                                <th width="5%" class="text-center">No</th>
                                                <th>Kode Barang</th>
                                                <th>Nama Barang</th>
                                                <th>Satuan</th>
                                                <th class="text-right">Qty Order</th>
                                                <th class="text-right">Qty Ekstra</th>
                                                <th class="text-right">Qty Total</th>
                                                <th class="text-right">Qty PO</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($ekstra_orders as $idx => $eo)
                                                <tr id="row-{{ $eo->id }}">
                                                    <td class="text-center">{{ $ekstra_orders->firstItem() + $idx }}</td>

                                                    <td>
                                                        <strong>{{ $eo->kode_barang }}</strong>
                                                    </td>

                                                    <td>{{ $eo->nama_barang }}</td>

                                                    <td>{{ $eo->satuan ?? '-' }}</td>

                                                    <td class="text-right">
                                                        {{ number_format((int) $eo->qty_order) }}
                                                    </td>

                                                    <td class="text-right qty-ekstra-cell" 
                                                        data-id="{{ $eo->id }}"
                                                        data-value="{{ $eo->qty_ekstra }}"
                                                        @can('edit.ekstra_orders') 
                                                            style="cursor: pointer;" 
                                                            title="Double click untuk edit"
                                                        @endcan>
                                                        <span class="qty-display">{{ number_format((int) $eo->qty_ekstra) }}</span>
                                                        @can('edit.ekstra_orders')
                                                            <div class="qty-edit" style="display: none;">
                                                                <input type="number"
                                                                    class="form-control form-control-sm qty-input"
                                                                    value="{{ $eo->qty_ekstra }}" 
                                                                    min="0"
                                                                    style="width: 100px; display: inline-block;">
                                                                <button class="btn btn-success btn-sm btn-save-qty"
                                                                    title="Simpan">
                                                                    <i class="fas fa-check"></i>
                                                                </button>
                                                                <button class="btn btn-secondary btn-sm btn-cancel-qty"
                                                                    title="Batal">
                                                                    <i class="fas fa-times"></i>
                                                                </button>
                                                            </div>
                                                        @endcan
                                                    </td>

                                                    <td class="text-right qty-total-cell" data-id="{{ $eo->id }}">
                                                        <strong>{{ number_format((int) $eo->total) }}</strong>
                                                    </td>

                                                    <td class="text-right">
                                                        {{ number_format((int) $eo->qty_po) }}
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="8" class="text-center text-muted">
                                                        <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                                                        <p>Tidak ada data Ekstra Order</p>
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
                                                Menampilkan {{ $ekstra_orders->firstItem() ?? 0 }}
                                                sampai {{ $ekstra_orders->lastItem() ?? 0 }}
                                                dari {{ $ekstra_orders->total() }} data
                                            </p>
                                        </div>
                                        <div class="col-md-6">
                                            {{ $ekstra_orders->appends(request()->query())->links() }}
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

        /* Inline Edit Styles */
        .qty-ekstra-cell {
            position: relative;
        }

        .qty-ekstra-cell.editing .qty-display {
            display: none;
        }

        .qty-ekstra-cell.editing .qty-edit {
            display: block !important;
        }

        .qty-edit {
            white-space: nowrap;
        }

        .qty-edit .btn {
            padding: 0.25rem 0.5rem;
            margin-left: 3px;
        }

        .qty-input {
            text-align: right;
        }

        .qty-ekstra-cell:not(.editing):hover {
            background-color: #f0f8ff !important;
        }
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

            // ========== INLINE EDIT QTY EKSTRA ==========
            
            // Double click untuk edit
            document.addEventListener('dblclick', function(e) {
                const cell = e.target.closest('.qty-ekstra-cell');
                if (!cell || cell.classList.contains('editing')) return;
                
                // Cek jika ada cell lain yang sedang diedit
                const editingCell = document.querySelector('.qty-ekstra-cell.editing');
                if (editingCell) {
                    cancelEdit(editingCell);
                }
                
                cell.classList.add('editing');
                const input = cell.querySelector('.qty-input');
                if (input) {
                    input.focus();
                    input.select();
                }
            });

            // Cancel edit
            document.addEventListener('click', function(e) {
                if (e.target.closest('.btn-cancel-qty')) {
                    const cell = e.target.closest('.qty-ekstra-cell');
                    if (cell) {
                        cancelEdit(cell);
                    }
                }
            });

            // Save edit
            document.addEventListener('click', async function(e) {
                if (!e.target.closest('.btn-save-qty')) return;
                
                const cell = e.target.closest('.qty-ekstra-cell');
                if (!cell) return;

                const id = cell.dataset.id;
                const oldValue = parseInt(cell.dataset.value);
                const input = cell.querySelector('.qty-input');
                const newValue = parseInt(input.value) || 0;

                // Jika nilai sama, cancel saja
                if (oldValue === newValue) {
                    cancelEdit(cell);
                    return;
                }

                // Konfirmasi perubahan
                const confirm = await Swal.fire({
                    title: 'Konfirmasi Perubahan',
                    html: `Ubah Qty Ekstra dari <strong>${oldValue.toLocaleString('id-ID')}</strong> menjadi <strong>${newValue.toLocaleString('id-ID')}</strong>?`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#28a745',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: '<i class="fas fa-check"></i> Ya, Ubah!',
                    cancelButtonText: '<i class="fas fa-times"></i> Batal',
                    reverseButtons: true
                });

                if (!confirm.isConfirmed) {
                    // Kembalikan nilai lama
                    input.value = oldValue;
                    cancelEdit(cell);
                    return;
                }

                // Proses update via AJAX
                Swal.fire({
                    title: 'Menyimpan...',
                    text: 'Mohon tunggu sebentar',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    didOpen: () => Swal.showLoading()
                });

                try {
                    const tokenMeta = document.querySelector('meta[name="csrf-token"]');
                    const token = tokenMeta ? tokenMeta.getAttribute('content') : '';

                    const res = await fetch(`{{ route('ekstra_orders.index') }}/${id}`, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': token,
                            'Accept': 'application/json',
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            _method: 'PUT',
                            qty_ekstra: newValue
                        })
                    });

                    const data = await res.json();

                    if (res.ok && data.success) {
                        // Update data attribute dengan nilai dari response
                        cell.dataset.value = data.qty_ekstra;
                        
                        // Update tampilan qty_ekstra
                        const displaySpan = cell.querySelector('.qty-display');
                        if (displaySpan) {
                            displaySpan.textContent = data.qty_ekstra.toLocaleString('id-ID');
                        }
                        
                        // Update input value
                        input.value = data.qty_ekstra;

                        // Update qty_total dengan selector yang lebih aman
                        const row = cell.closest('tr');
                        if (row) {
                            const totalCell = row.querySelector('.qty-total-cell strong');
                            if (totalCell) {
                                totalCell.textContent = data.qty_total.toLocaleString('id-ID');
                            }
                        }

                        // Kembali ke mode view
                        cancelEdit(cell);

                        // Tampilkan notifikasi sukses
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: data.message,
                            timer: 1500,
                            showConfirmButton: false
                        });
                    } else {
                        // Kembalikan nilai lama
                        input.value = oldValue;
                        cancelEdit(cell);

                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: data.message || 'Gagal mengupdate Qty Ekstra',
                            showConfirmButton: true
                        });
                    }
                } catch (error) {
                    // Kembalikan nilai lama
                    input.value = oldValue;
                    cancelEdit(cell);

                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: error.message || 'Terjadi kesalahan tak terduga',
                        showConfirmButton: true
                    });
                }
            });

            // Enter untuk save, Escape untuk cancel
            document.addEventListener('keydown', function(e) {
                const cell = e.target.closest('.qty-ekstra-cell');
                if (!cell || !cell.classList.contains('editing')) return;

                if (e.key === 'Enter') {
                    e.preventDefault();
                    const saveBtn = cell.querySelector('.btn-save-qty');
                    if (saveBtn) saveBtn.click();
                } else if (e.key === 'Escape') {
                    e.preventDefault();
                    cancelEdit(cell);
                }
            });

            function cancelEdit(cell) {
                const input = cell.querySelector('.qty-input');
                if (input) {
                    input.value = cell.dataset.value;
                }
                cell.classList.remove('editing');
            }

            // Flash message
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