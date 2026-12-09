@extends('layouts.app')

@section('title', 'Sorting Barang')

@section('content')
    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0"><i class="fas fa-dolly text-primary"></i> Sorting Barang</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i>
                                    Home</a></li>
                            <li class="breadcrumb-item active">Sorting Barang</li>
                        </ol>
                    </div>
                </div>
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show my-2">
                        {{ session('success') }}
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger alert-dismissible fade show my-2">
                        {{ session('error') }}
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif
            </div>
        </div>

        <section class="content">
            <div class="container-fluid">
                <div class="card card-primary card-outline">
                    <div class="card-header">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center">
                            <h3 class="card-title mb-2 mb-md-0"><i class="fas fa-list"></i> Daftar Sorting</h3>
                            <div class="d-flex align-items-center" style="gap:.5rem;">
                                @php
                                    $hasFilter = request()->filled('search') || request()->filled('date_from') || request()->filled('date_to') || (request()->has('is_verified') && request('is_verified') !== '');
                                @endphp
                                <button type="button" class="btn btn-outline-secondary btn-sm d-md-none" data-toggle="collapse" data-target="#filterCollapse" aria-expanded="false" aria-controls="filterCollapse">
                                    <i class="fas fa-filter"></i>
                                    <span class="ml-1">Filter</span>
                                    @if($hasFilter)
                                        <span class="badge badge-warning ml-1">●</span>
                                    @endif
                                </button>
                                @can('view.pengeluaran_barangs')
                                    <a href="{{ route('pengeluaran_barangs.export', request()->except(['page', 'per_page'])) }}" class="btn btn-success btn-sm">
                                        <i class="fas fa-file-excel"></i>
                                        <span class="d-none d-sm-inline">Export Excel</span>
                                    </a>
                                @endcan
                                @can('create.pengeluaran_barangs')
                                    <a href="{{ route('pengeluaran_barangs.create') }}" class="btn btn-primary btn-sm">
                                        <i class="fas fa-plus"></i> 
                                        <span class="d-none d-sm-inline">Tambah</span>
                                    </a>
                                @endcan
                            </div>
                        </div>
                    </div>

                    <div class="card-body">
                        <!-- Filter Form -->
                        <form method="GET" action="{{ route('pengeluaran_barangs.index') }}" class="mb-3" id="filter-form">
                            <div id="filterCollapse" class="collapse d-md-block">
                                <div class="card bg-light mb-3">
                                    <div class="card-body p-3">
                                        <div class="row g-2">
                                            <div class="col-12 col-md-6 col-lg-3 mb-2">
                                                <label class="mb-1 small font-weight-bold">Pencarian</label>
                                                <input type="text" name="search" class="form-control form-control-sm"
                                                    placeholder="Nomor / Customer" value="{{ request('search') }}">
                                            </div>
                                            <div class="col-6 col-md-6 col-lg-2 mb-2">
                                                <label class="mb-1 small font-weight-bold">Dari Tanggal</label>
                                                <input type="date" name="date_from" class="form-control form-control-sm" 
                                                    value="{{ request('date_from') }}">
                                            </div>
                                            <div class="col-6 col-md-6 col-lg-2 mb-2">
                                                <label class="mb-1 small font-weight-bold">Sampai Tanggal</label>
                                                <input type="date" name="date_to" class="form-control form-control-sm" 
                                                    value="{{ request('date_to') }}">
                                            </div>
                                            <div class="col-12 col-md-6 col-lg-2 mb-2">
                                                <label class="mb-1 small font-weight-bold">Status Verifikasi</label>
                                                <select name="is_verified" class="form-control form-control-sm">
                                                    <option value="" {{ request('is_verified', '') === '' ? 'selected' : '' }}>Semua</option>
                                                    <option value="1" {{ request('is_verified') === '1' ? 'selected' : '' }}>Sudah Diverifikasi</option>
                                                    <option value="0" {{ request('is_verified') === '0' ? 'selected' : '' }}>Belum Diverifikasi</option>
                                                </select>
                                            </div>
                                            <div>
                                                            <label class="mb-1 small">Jenis Sekolah</label>
                                                            <select name="jenis_sekolah" class="form-control form-control-sm">
                                                                <option value="" {{ request('jenis_sekolah','')===''?'selected':'' }}>Semua</option>
                                                                <option value="SD" {{ request('jenis_sekolah')==='SD'?'selected':'' }}>SD</option>
                                                                <option value="SMP" {{ request('jenis_sekolah')==='SMP'?'selected':'' }}>SMP</option>
                                                                <option value="SMA" {{ request('jenis_sekolah')==='SMA'?'selected':'' }}>SMA</option>

                                                            </select>
                                                            </div>
                                            
                                            <div class="col-6 col-md-3 col-lg-1 mb-2">
                                                <label class="mb-1 small font-weight-bold">Per Hal</label>
                                                <select name="per_page" class="form-control form-control-sm">
                                                    @foreach ([10, 25, 50, 100] as $pp)
                                                        <option value="{{ $pp }}" {{ (int) request('per_page', 10) === $pp ? 'selected' : '' }}>
                                                            {{ $pp }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-12 col-md-9 col-lg-2 mb-2 d-flex align-items-end">
                                                <button type="submit" class="btn btn-primary btn-sm mr-1">
                                                    <i class="fas fa-search"></i> Filter
                                                </button>
                                                <a href="{{ route('pengeluaran_barangs.index') }}" class="btn btn-secondary btn-sm">
                                                    <i class="fas fa-redo"></i> Reset
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>

                        <!-- Table Wrapper with proper responsive handling -->
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover table-sm">
                                <thead class="thead-light">
                                    <tr>
                                        <th class="text-center" style="width:50px">No</th>
                                        <th style="min-width:140px">Nomor</th>
                                        <th style="min-width:100px">Tanggal</th>
                                        <th style="min-width:150px">Sekolah</th>
                                        {{-- <th style="min-width:150px">Jenis Sekolah</th> --}}
                                        <th style="min-width:120px">Jumlah Koli</th>
                                        <th style="min-width:120px">Gudang</th>
                                        <th class="text-center" style="min-width:140px">Status</th>
                                        {{-- <th style="min-width:140px">Keterangan</th> --}}
                                        <th class="text-center" style="width:100px">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($pengeluaran_barangs as $idx => $out)
                                        <tr id="row-{{ $out->id }}">
                                            <td class="text-center">{{ $pengeluaran_barangs->firstItem() + $idx }}</td>
                                            <td><strong>{{ $out->nomor }}</strong></td>
                                            <td>{{ optional($out->tanggal)->format('d/m/Y') }}</td>
                                            <td>{{ $out->nama_customer ?? (optional($out->customer)->nama_customer ?? '-') }}</td>
                                            {{-- <td>{{ $out->jenis_sekolah ?? (optional($out->customer)->jenis_sekolah ?? '-') }}</td> --}}
                                            <td>{{ $out->jumlah_koli }}</td>


                                            
                                            <td>{{ optional($out->gudang)->nama_gudang ?? '-' }}</td>
                                            <td class="text-center">
                                                @if ($out->is_verified)
                                                    <span class="badge badge-success">
                                                        <i class="fas fa-check-circle"></i> Sorted
                                                    </span>
                                                @else
                                                    <span class="badge badge-warning">
                                                        <i class="fas fa-clock"></i> Pending
                                                    </span>
                                                @endif
                                            </td>
                                            {{-- <td>{{ $out->is_verified ? 'Sudah Diverifikasi' : 'Belum Diverifikasi' }}</td> --}}
                                            <td class="text-center">
                                                <div class="btn-group">
                                                    <button type="button" class="btn btn-sm btn-primary dropdown-toggle" data-toggle="dropdown" aria-expanded="false">
                                                        <i class="fas fa-cog"></i>
                                                    </button>
                                                    <div class="dropdown-menu dropdown-menu-right">
                                                        @can('view.pengeluaran_barangs')
                                                            <a class="dropdown-item" href="{{ route('pengeluaran_barangs.show', $out->id) }}">
                                                                <i class="fas fa-eye text-info"></i> Detail
                                                            </a>
                                                        @endcan
                                                        @can('edit.pengeluaran_barangs')
                                                            @if ($out->is_verified)
                                                                <a class="dropdown-item" href="{{ route('pengeluaran_barangs.edit', $out->id) }}">
                                                                    <i class="fas fa-edit text-warning"></i> Edit
                                                                </a>
                                                            @endif
                                                            <button type="button" class="dropdown-item btn-edit-koli"
                                                                data-toggle="modal"
                                                                data-target="#editKoliModal"
                                                                data-action="{{ route('pengeluaran_barangs.update_koli', $out->id) }}"
                                                                data-name="{{ $out->nomor }}"
                                                                data-koli="{{ (int) $out->jumlah_koli }}">
                                                                <i class="fas fa-box text-primary"></i> Edit Koli
                                                            </button>
                                                        @endcan
                                                        @can('delete.pengeluaran_barangs')
                                                            @if (!$out->is_verified)
                                                                <div class="dropdown-divider"></div>
                                                                <a class="dropdown-item btn-delete" href="javascript:void(0)"
                                                                    data-id="{{ $out->id }}"
                                                                    data-name="{{ $out->nomor }}"
                                                                    data-action="{{ route('pengeluaran_barangs.destroy', $out->id) }}">
                                                                    <i class="fas fa-trash text-danger"></i> Hapus
                                                                </a>
                                                            @endif
                                                        @endcan
                                                    </div>
                                                </div>
                                                @can('delete.pengeluaran_barangs')
                                                    <form id="delete-form-{{ $out->id }}"
                                                        action="{{ route('pengeluaran_barangs.destroy', $out->id) }}"
                                                        method="POST" style="display:none;">
                                                        @csrf 
                                                        @method('DELETE')
                                                    </form>
                                                @endcan
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="9" class="text-center text-muted py-5">
                                                <i class="fas fa-inbox fa-3x mb-3 d-block text-black-50"></i>
                                                <p class="mb-0">Tidak ada data pengeluaran</p>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                @if ($pengeluaran_barangs->total() > 0)
                                    @php
                                        $angkaKoli = fn ($nilai) => number_format((int) $nilai, 0, ',', '.');
                                        $lebihDariSatuHalaman = $pengeluaran_barangs->lastPage() > 1;
                                    @endphp
                                    <tfoot class="tfoot-koli">
                                        @if ($lebihDariSatuHalaman)
                                            <tr>
                                                <th colspan="4" class="text-right font-weight-normal">Total koli halaman ini</th>
                                                <th>{{ $angkaKoli($pengeluaran_barangs->getCollection()->sum('jumlah_koli')) }}</th>
                                                <td colspan="3"></td>
                                            </tr>
                                        @endif
                                        <tr>
                                            <th colspan="4" class="text-right">
                                                Total jumlah koli
                                                @if ($lebihDariSatuHalaman)
                                                    <span class="font-weight-normal">(semua {{ $angkaKoli($pengeluaran_barangs->total()) }} data)</span>
                                                @endif
                                            </th>
                                            <th>{{ $angkaKoli($totalKoli) }}</th>
                                            <td colspan="3"></td>
                                        </tr>
                                    </tfoot>
                                @endif
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div class="mt-3">
                            <div class="row align-items-center">
                                <div class="col-md-6 mb-2 mb-md-0">
                                    <p class="text-muted mb-0 small">
                                        Menampilkan {{ $pengeluaran_barangs->firstItem() ?? 0 }} sampai
                                        {{ $pengeluaran_barangs->lastItem() ?? 0 }} dari
                                        {{ $pengeluaran_barangs->total() }} data
                                    </p>
                                </div>
                                <div class="col-md-6">
                                    <div class="float-md-right">
                                        {{ $pengeluaran_barangs->appends(request()->query())->links() }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <div class="modal fade" id="editKoliModal" tabindex="-1" role="dialog" aria-labelledby="editKoliModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg" role="document">
                <form method="POST" id="edit-koli-form" action="">
                    @csrf
                    @method('PATCH')
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="editKoliModalLabel">
                                <i class="fas fa-box text-primary"></i> Edit Koli
                            </h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div class="form-group mb-2">
                                <label class="mb-1">Nomor</label>
                                <div class="font-weight-bold" id="edit-koli-nomor">-</div>
                            </div>
                            <div class="form-group mb-0">
                                <label for="edit-koli-jumlah" class="mb-1">Jumlah Koli</label>
                                <input type="number" name="jumlah_koli" id="edit-koli-jumlah"
                                    class="form-control" min="1" step="1" required>
                            </div>
                        </div>
                        <div class="modal-footer justify-content-between">
                            <button type="button" class="btn btn-danger" data-dismiss="modal">
                                <i class="fas fa-times"></i> Batal
                            </button>
                            <div>
                                <button type="button" class="btn btn-primary mr-1" id="edit-koli-print">
                                    <i class="fas fa-print"></i> Simpan dan Cetak Label
                                </button>
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-save"></i> Simpan
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('css')
    <style>
        /* Dropdown styling */
        .dropdown-menu {
            font-size: .875rem;
            min-width: 160px;
            z-index: 1060 !important;
        }

        .dropdown-item {
            padding: .5rem 1rem;
            cursor: pointer;
            transition: background-color .15s ease-in-out;
        }

        .dropdown-item:hover {
            background-color: #f8f9fa;
        }

        .dropdown-item i {
            width: 20px;
            margin-right: 8px;
            text-align: center;
        }

        /* Card outline */
        .card-primary.card-outline {
            border-top: 3px solid #007bff;
        }

        /* Table improvements - FIXED OVERFLOW */
        .table-responsive {
            overflow-x: auto;
            overflow-y: visible !important;
            -webkit-overflow-scrolling: touch;
        }

        .card-body {
            overflow: visible !important;
        }

        /* On desktop, never trap dropdowns inside the table scroll area */
        @media (min-width: 768px) {
            .table-responsive {
                overflow: visible !important;
            }
        }

        .table-sm td, .table-sm th {
            padding: .5rem;
            vertical-align: middle;
        }

        /* Fix for dropdown in table: let Bootstrap position it without forcing scrollbars */
        .table tbody tr { position: relative; }

        /* Badge improvements */
        .badge {
            font-weight: 500;
            padding: .35em .65em;
        }

        /* Filter collapse for desktop */
        @media (min-width: 768px) {
            #filterCollapse.collapse:not(.show) {
                display: block;
            }
        }

        /* Responsive adjustments */
        @media (max-width: 767.98px) {
            .table-responsive {
                border: 0;
            }
            
            .card-header {
                padding: .75rem;
            }
            
            .card-body {
                padding: .75rem;
            }
        }

        /* Loading animation for delete */
        @keyframes fadeOut {
            from { opacity: 1; }
            to { opacity: 0; }
        }

        .fade-out {
            animation: fadeOut 0.3s ease-out;
        }

        /* Button group fix */
        .btn-group {
            display: inline-flex;
        }

        /* Alert improvements */
        .alert {
            border-radius: .25rem;
            box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075);
        }

        #editKoliModal .modal-footer > div {
            display: flex;
            flex-wrap: wrap;
            gap: .25rem;
            justify-content: flex-end;
        }

        @media (max-width: 575.98px) {
            #editKoliModal .modal-footer {
                align-items: stretch;
                flex-direction: column;
            }

            #editKoliModal .modal-footer > div,
            #editKoliModal .modal-footer .btn {
                width: 100%;
            }

            #editKoliModal .modal-footer .mr-1 {
                margin-right: 0 !important;
            }
        }

        /* Baris total koli di bawah tabel, senada dengan judul tabel. */
        .tfoot-koli th,
        .tfoot-koli td {
            background: #f4f6f9;
        }

        .tfoot-koli tr:last-child th,
        .tfoot-koli tr:last-child td {
            border-top: 2px solid #dee2e6;
        }
    </style>
@endpush

@push('js')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize filter collapse state
            const filterCollapse = document.getElementById('filterCollapse');
            const isDesktop = window.matchMedia('(min-width: 768px)').matches;
            
            if (filterCollapse && !isDesktop) {
                // On mobile, only show if there are active filters
                const hasActiveFilters = {{ $hasFilter ? 'true' : 'false' }};
                if (hasActiveFilters) {
                    filterCollapse.classList.add('show');
                }
            }

            // Auto-submit on per_page change
            const perPageSelect = document.querySelector('select[name="per_page"]');
            if (perPageSelect) {
                perPageSelect.addEventListener('change', function() {
                    this.closest('form').submit();
                });
            }

            const editKoliForm = document.getElementById('edit-koli-form');
            const editKoliNomor = document.getElementById('edit-koli-nomor');
            const editKoliJumlah = document.getElementById('edit-koli-jumlah');
            const editKoliPrintBtn = document.getElementById('edit-koli-print');
            const editKoliSubmitBtn = editKoliForm?.querySelector('button[type="submit"]');
            const editKoliPrintDefaultHtml = editKoliPrintBtn?.innerHTML;
            const editKoliSubmitDefaultHtml = editKoliSubmitBtn?.innerHTML;
            const pengeluaranIndexUrl = @json(route('pengeluaran_barangs.index'));

            document.addEventListener('click', function(e) {
                const editKoliBtn = e.target.closest('.btn-edit-koli');
                if (!editKoliBtn || !editKoliForm) return;

                editKoliForm.action = editKoliBtn.dataset.action || '';
                editKoliNomor.textContent = editKoliBtn.dataset.name || '-';
                editKoliJumlah.value = editKoliBtn.dataset.koli || '';
            });

            async function saveKoliAndPrint(triggerButton) {
                if (!editKoliForm || !editKoliForm.reportValidity()) return;

                const printTab = window.open('', '_blank');
                if (!printTab) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Popup diblokir',
                        text: 'Izinkan popup untuk membuka halaman cetak label koli.',
                    });
                    return;
                }

                if (editKoliPrintBtn) editKoliPrintBtn.disabled = true;
                if (editKoliSubmitBtn) editKoliSubmitBtn.disabled = true;
                if (triggerButton) {
                    triggerButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';
                }

                try {
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
                        editKoliForm.querySelector('input[name="_token"]')?.value || '';
                    const formData = new FormData(editKoliForm);

                    const response = await fetch(editKoliForm.action, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                        },
                        body: formData,
                    });
                    const data = await response.json().catch(() => ({}));

                    if (!response.ok || !data.ok) {
                        throw new Error(data.message || 'Gagal mengubah jumlah koli.');
                    }

                    printTab.location.href = data.print_url;
                    window.location.href = pengeluaranIndexUrl;
                } catch (error) {
                    printTab.close();
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: error.message || 'Terjadi kesalahan tak terduga',
                        showConfirmButton: true,
                    });
                    if (editKoliPrintBtn) editKoliPrintBtn.disabled = false;
                    if (editKoliSubmitBtn) editKoliSubmitBtn.disabled = false;
                    if (editKoliPrintBtn) editKoliPrintBtn.innerHTML = editKoliPrintDefaultHtml;
                    if (editKoliSubmitBtn) editKoliSubmitBtn.innerHTML = editKoliSubmitDefaultHtml;
                }
            }

            if (editKoliPrintBtn) {
                editKoliPrintBtn.addEventListener('click', function() {
                    saveKoliAndPrint(editKoliPrintBtn);
                });
            }

            if (editKoliForm) {
                editKoliForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    saveKoliAndPrint(editKoliSubmitBtn);
                });
            }

            // Delete handler with SweetAlert2
            document.addEventListener('click', async function(e) {
                const deleteBtn = e.target.closest('.btn-delete');
                if (!deleteBtn) return;

                e.preventDefault();

                const id = deleteBtn.dataset.id;
                const name = deleteBtn.dataset.name;
                const action = deleteBtn.dataset.action;
                const row = document.getElementById('row-' + id);

                const result = await Swal.fire({
                    title: 'Konfirmasi Hapus',
                    html: `Apakah Anda yakin ingin menghapus pengeluaran:<br><strong>${name}</strong>?`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: '<i class="fas fa-trash"></i> Ya, Hapus!',
                    cancelButtonText: '<i class="fas fa-times"></i> Batal',
                    reverseButtons: true,
                    focusCancel: true
                });

                if (!result.isConfirmed) return;

                // Show loading
                Swal.fire({
                    title: 'Menghapus...',
                    text: 'Mohon tunggu sebentar',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    didOpen: () => Swal.showLoading()
                });

                try {
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || 
                                    document.querySelector('input[name="_token"]')?.value || '';

                    const response = await fetch(action, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: new URLSearchParams({ '_method': 'DELETE' })
                    });

                    const contentType = response.headers.get('Content-Type') || '';

                    if (response.ok) {
                        if (contentType.includes('application/json')) {
                            const data = await response.json().catch(() => ({}));
                            
                            if (data.success) {
                                // Animate row removal
                                if (row) {
                                    row.classList.add('fade-out');
                                    setTimeout(() => row.remove(), 300);
                                }

                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil!',
                                    text: data.message || 'Sorting berhasil dihapus',
                                    timer: 2000,
                                    showConfirmButton: false
                                });
                            } else {
                                throw new Error(data.message || 'Gagal menghapus pengeluaran');
                            }
                        } else {
                            // HTML response, reload page
                            Swal.close();
                            location.reload();
                        }
                    } else {
                        let errorMsg = 'Gagal menghapus pengeluaran';
                        
                        if (contentType.includes('application/json')) {
                            const data = await response.json().catch(() => ({}));
                            errorMsg = data.message || errorMsg;
                        }
                        
                        throw new Error(errorMsg);
                    }
                } catch (error) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: error.message || 'Terjadi kesalahan tak terduga',
                        showConfirmButton: true
                    });
                }
            });
        });
    </script>
@endpush
