@extends('layouts.app')

@section('title', 'Data Setting')

@section('content')
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">
                            <i class="fas fa-boxes text-primary"></i> Data Setting
                        </h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i>
                                    Home</a></li>
                            <li class="breadcrumb-item active">Data Setting</li>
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
                                    <i class="fas fa-list"></i> Daftar Setting
                                </h3>
                            <div class="card-tools d-flex align-items-center gap-1">
                                <a href="{{ route('settings.export', request()->query()) }}" class="btn btn-success btn-sm mr-2">
                                    <i class="fas fa-file-excel"></i> Export Excel
                                </a>
                                @can('create.settings')
                                <a href="{{ route('settings.create') }}" class="btn btn-primary btn-sm">
                                    <i class="fas fa-plus"></i> Tambah Setting
                                </a>
                                @endcan
                            </div>
                            </div>

                            <div class="card-body">
                                <!-- Filter & Search Form -->
                                <form method="GET" action="{{ route('settings.index') }}" class="mb-3">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>Pencarian</label>
                                                <input type="text" name="search" class="form-control"
                                                    placeholder="Cari nama setting atau deskripsi..."
                                                    value="{{ request('search') }}">
                                            </div>
                                        </div>

                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Urutkan</label>
                                                <select name="sort_by" class="form-control">
                                                    <option value="created_at"
                                                        {{ request('sort_by') == 'created_at' ? 'selected' : '' }}>Tanggal
                                                    </option>
                                                    <option value="nama_setting"
                                                        {{ request('sort_by') == 'nama_setting' ? 'selected' : '' }}>Nama
                                                    </option>
                                                    <option value="deskripsi"
                                                        {{ request('sort_by') == 'deskripsi' ? 'selected' : '' }}>Deskripsi
                                                    </option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <label>Order</label>
                                                <select name="sort_order" class="form-control">
                                                    <option value="asc"
                                                        {{ request('sort_order') == 'asc' ? 'selected' : '' }}>A-Z / Terlama
                                                    </option>
                                                    <option value="desc"
                                                        {{ request('sort_order') == 'desc' ? 'selected' : '' }}>Z-A /
                                                        Terbaru</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Per Halaman</label>
                                                <select name="per_page" class="form-control">
                                                    <option value="10"
                                                        {{ request('per_page') == 10 ? 'selected' : '' }}>10</option>
                                                    <option value="25"
                                                        {{ request('per_page') == 25 ? 'selected' : '' }}>25</option>
                                                    <option value="50"
                                                        {{ request('per_page') == 50 ? 'selected' : '' }}>50</option>
                                                    <option value="100"
                                                        {{ request('per_page') == 100 ? 'selected' : '' }}>100</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search"></i> Filter
                                    </button>
                                    <a href="{{ route('settings.index') }}" class="btn btn-secondary">
                                        <i class="fas fa-redo"></i> Reset
                                    </a>
                                </form>

                                <!-- Table -->
                                <div class="table-responsive" style="overflow: visible;">
                                    <table class="table table-bordered table-striped table-hover">
                                        <thead class="thead-light">
                                            <tr>
                                                <th width="5%" class="text-center">No</th>
    
                                                <th>Nama Setting</th>
                                                <th>Deskripsi</th>
                                                <th width="10%" class="text-center">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($settings as $idx => $setting)
                                                @php $settingSistem = \App\Models\Setting::isSystemKey($setting->nama_setting); @endphp
                                                <tr id="row-{{ $setting->id }}">
                                                    <td class="text-center">{{ $settings->firstItem() + $idx }}</td>

                                           

                                                    <td>
                                                        <strong>{{ $setting->nama_setting }}</strong>
                                                        @if ($settingSistem)
                                                            <span class="badge badge-info ml-1"
                                                                title="Diubah lewat menu Setting Perusahaan">Sistem</span>
                                                        @endif
                                                    </td>



                                                    <td>
                                                        @if ($setting->deskripsi)
                                                            {{ \Illuminate\Support\Str::limit($setting->deskripsi, 70) }}
                                                        @else
                                                            <span class="text-muted">-</span>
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
                                                                @can('view.settings')
                                                                    <a class="dropdown-item"
                                                                        href="{{ route('settings.show', $setting->id) }}">
                                                                        <i class="fas fa-eye text-info"></i> Detail
                                                                    </a>
                                                                @endcan

                                                                @can('edit.settings')
                                                                    <a class="dropdown-item"
                                                                        href="{{ $settingSistem ? route('perusahaan.edit') : route('settings.edit', $setting->id) }}">
                                                                        <i class="fas fa-edit text-warning"></i> Edit
                                                                    </a>
                                                                @endcan

                                                                @if (! $settingSistem)
                                                                @can('delete.settings')
                                                                    <div class="dropdown-divider"></div>
                                                                    <a class="dropdown-item btn-delete"
                                                                        href="javascript:void(0)" data-id="{{ $setting->id }}"
                                                                        data-name="{{ $setting->nama_setting }}"
                                                                        data-action="{{ route('settings.destroy', $setting->id) }}">
                                                                        <i class="fas fa-trash text-danger"></i> Hapus
                                                                    </a>
                                                                @endcan
                                                                @endif
                                                            </div>
                                                        </div>

                                                        @can('delete.settings')
                                                            <!-- Hidden form as fallback (non-JS) -->
                                                            <form id="delete-form-{{ $setting->id }}"
                                                                action="{{ route('settings.destroy', $setting->id) }}"
                                                                method="POST" style="display:none;">
                                                                @csrf
                                                                @method('DELETE')
                                                            </form>
                                                        @endcan
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="6" class="text-center text-muted">
                                                        <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                                                        <p>Tidak ada data setting</p>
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
                                                Menampilkan {{ $settings->firstItem() ?? 0 }}
                                                sampai {{ $settings->lastItem() ?? 0 }}
                                                dari {{ $settings->total() }} data
                                            </p>
                                        </div>
                                        <div class="col-md-6">
                                            {{ $settings->appends(request()->query())->links() }}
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

        /* Mask WA */
        .wa-mask {
            user-select: none;
            background: #f1f3f5;
            border: 1px dashed #ced4da;
            border-radius: .25rem;
            padding: .125rem .5rem;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
            transition: all .15s ease;
        }

        .wa-mask:hover {
            background: #e9ecef;
        }

        .wa-revealed {
            background: #e6ffed;
            border-color: #95de64;
        }
    </style>
@endpush

@push('js')
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        $(function() {
            // Auto submit form when changing per_page
            $('select[name="per_page"]').on('change', function() {
                $(this).closest('form').submit();
            });

            // === Masking WA: klik sekali untuk reveal, klik lagi toggle (opsional) ===
            $(document).on('click', '.wa-mask', function() {
                const $el = $(this);
                const wa = ($el.data('wa') || '').toString().trim();
                if (!wa) return;

                const $text = $el.find('.wa-mask-text');
                const isRevealed = $el.data('revealed') === true;

                if (!isRevealed) {
                    // Reveal
                    $text.text(wa);
                    $el.addClass('wa-revealed').data('revealed', true);
                    $el.attr('title', 'Klik untuk sembunyikan');
                } else {
                    // Hide kembali
                    $text.text('••••••');
                    $el.removeClass('wa-revealed').data('revealed', false);
                    $el.attr('title', 'Klik untuk melihat');
                }
            });

            // === Delete via AJAX (tanpa redirect). Refresh hanya jika sukses. ===
            $(document).on('click', '.btn-delete', async function() {
                const id = $(this).data('id');
                const name = $(this).data('name');
                const action = $(this).data('action'); // route destroy
                const $row = $('#row-' + id);

                const confirm = await Swal.fire({
                    title: 'Konfirmasi Hapus',
                    html: `Apakah Anda yakin ingin menghapus setting:<br><strong>${name}</strong>?`,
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

                // Siapkan payload DELETE (Laravel)
                try {
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute(
                            'content') ||
                        document.querySelector('input[name="_token"]')?.value;

                    // Pakai fetch AJAX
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
                    // Sukses bisa 200/204. Kalau server balas redirect/HTML, kita anggap sukses dan refresh.
                    if (res.ok) {
                        if (contentType.includes('application/json')) {
                            // Expect: { success: true, message: "..." }
                            const data = await res.json().catch(() => ({}));
                            if (data && data.success) {
                                // Hapus baris tanpa reload
                                $row.fadeOut(200, function() {
                                    $(this).remove();
                                });
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil',
                                    text: data.message || 'Setting berhasil dihapus',
                                    timer: 1600,
                                    showConfirmButton: false
                                });
                                return;
                            } else {
                                // JSON tapi tidak success -> tampilkan pesan error (tanpa refresh)
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Gagal',
                                    text: (data && data.message) ? data.message :
                                        'Gagal menghapus setting.',
                                    showConfirmButton: true
                                });
                                return;
                            }
                        } else {
                            // Kemungkinan server mengembalikan HTML/redirect -> anggap sukses dan refresh
                            Swal.close();
                            window.location.reload();
                            return;
                        }
                    } else {
                        // Status tidak OK
                        let errMsg = 'Gagal menghapus setting.';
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

            // Flash message (jika ada dari server)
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
