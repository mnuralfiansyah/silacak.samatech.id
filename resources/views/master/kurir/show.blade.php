@extends('layouts.app')

@section('title', 'Detail Kurir')

@section('content')
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">
                            <i class="fas fa-eye text-primary"></i> Detail Kurir
                        </h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i>
                                    Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('kurirs.index') }}">Kurir</a></li>
                            <li class="breadcrumb-item active">Detail</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                <div class="row">
                    <!-- Detail Kurir -->
                    <div class="col-lg-8">
                        <div class="card card-primary card-outline">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-info-circle"></i> Informasi Kurir
                                </h3>
                                <div class="card-tools">
                                    @can('edit.kurirs')
                                        <a href="{{ route('kurirs.edit', $kurir->id) }}" class="btn btn-warning btn-sm">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                    @endcan
                                    <a href="{{ route('kurirs.index') }}" class="btn btn-secondary btn-sm">
                                        <i class="fas fa-arrow-left"></i> Kembali
                                    </a>
                                </div>
                            </div>
                            <div class="card-body">
                                

                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <strong><i class="fas fa-id-card text-success"></i> Nama Kurir</strong>
                                    </div>
                                    <div class="col-md-8">
                                        <h5 class="text-bold mb-0">{{ $kurir->nama_kurir }}</h5>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <strong><i class="fas fa-truck text-primary"></i> Ekspedisi</strong>
                                    </div>
                                    <div class="col-md-8">
                                        @if($kurir->ekspedisi)
                                            <span class="badge badge-info">{{ $kurir->ekspedisi->nama_ekspedisi }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <strong><i class="fab fa-whatsapp text-success"></i> No. WhatsApp</strong>
                                    </div>
                                    <div class="col-md-8 d-flex align-items-center">
                                        @if ($kurir->no_wa)
                                            <code class="text-primary mr-2" id="no-wa-text" style="font-size:1.05rem;">
                                                {{ $kurir->no_wa }}
                                            </code>
                                            <a href="https://wa.me/{{ preg_replace('/^\+?/', '', $kurir->no_wa) }}"
                                                target="_blank" class="btn btn-success btn-sm mr-2">
                                                <i class="fab fa-whatsapp"></i> Chat
                                            </a>
                                            <button type="button" class="btn btn-outline-secondary btn-sm" id="btnCopyWA">
                                                <i class="fas fa-copy"></i> Copy
                                            </button>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <strong><i class="fas fa-map-marker-alt text-danger"></i> Alamat</strong>
                                    </div>
                                    <div class="col-md-8">
                                        @if ($kurir->alamat)
                                            <p class="mb-0 text-justify">{{ $kurir->alamat }}</p>
                                        @else
                                            <span class="text-muted">Tidak ada alamat</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Informasi Audit -->
                        <div class="card card-secondary card-outline">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-history"></i> Informasi Audit Trail
                                </h3>
                            </div>
                            <div class="card-body">
                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <strong><i class="fas fa-user-plus text-success"></i> Dibuat Oleh</strong>
                                    </div>
                                    <div class="col-md-8">
                                        @if (method_exists($kurir, 'creator') && $kurir->creator)
                                            <span class="badge badge-success">
                                                <i class="fas fa-user"></i> {{ $kurir->creator->name }}
                                            </span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <strong><i class="fas fa-clock text-success"></i> Tanggal Dibuat</strong>
                                    </div>
                                    <div class="col-md-8">
                                        <span class="text-muted">
                                            <i class="far fa-calendar-alt"></i>
                                            {{ optional($kurir->created_at)->format('d F Y') }}
                                            <i class="far fa-clock ml-2"></i>
                                            {{ optional($kurir->created_at)->format('H:i') }} WIB
                                        </span>
                                        @if ($kurir->created_at)
                                            <br>
                                            <small class="text-muted">
                                                <i class="fas fa-history"></i>
                                                {{ $kurir->created_at->diffForHumans() }}
                                            </small>
                                        @endif
                                    </div>
                                </div>

                                @if ($kurir->updated_at && $kurir->updated_at != $kurir->created_at)
                                    <hr>
                                    <div class="row mb-3">
                                        <div class="col-md-4">
                                            <strong><i class="fas fa-user-edit text-warning"></i> Diubah Oleh</strong>
                                        </div>
                                        <div class="col-md-8">
                                            @if (method_exists($kurir, 'updater') && $kurir->updater)
                                                <span class="badge badge-warning">
                                                    <i class="fas fa-user"></i> {{ $kurir->updater->name }}
                                                </span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="row mb-3">
                                        <div class="col-md-4">
                                            <strong><i class="fas fa-clock text-warning"></i> Tanggal Diubah</strong>
                                        </div>
                                        <div class="col-md-8">
                                            <span class="text-muted">
                                                <i class="far fa-calendar-alt"></i>
                                                {{ optional($kurir->updated_at)->format('d F Y') }}
                                                <i class="far fa-clock ml-2"></i>
                                                {{ optional($kurir->updated_at)->format('H:i') }} WIB
                                            </span>
                                            <br>
                                            <small class="text-muted">
                                                <i class="fas fa-history"></i>
                                                {{ $kurir->updated_at->diffForHumans() }}
                                            </small>
                                        </div>
                                    </div>
                                @endif

                                @if ($kurir->deleted_at)
                                    <hr>
                                    <div class="row mb-3">
                                        <div class="col-md-4">
                                            <strong><i class="fas fa-user-times text-danger"></i> Dihapus Oleh</strong>
                                        </div>
                                        <div class="col-md-8">
                                            @if (method_exists($kurir, 'deleter') && $kurir->deleter)
                                                <span class="badge badge-danger">
                                                    <i class="fas fa-user"></i> {{ $kurir->deleter->name }}
                                                </span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="row mb-3">
                                        <div class="col-md-4">
                                            <strong><i class="fas fa-clock text-danger"></i> Tanggal Dihapus</strong>
                                        </div>
                                        <div class="col-md-8">
                                            <span class="text-muted">
                                                <i class="far fa-calendar-alt"></i>
                                                {{ optional($kurir->deleted_at)->format('d F Y') }}
                                                <i class="far fa-clock ml-2"></i>
                                                {{ optional($kurir->deleted_at)->format('H:i') }} WIB
                                            </span>
                                            <br>
                                            <small class="text-muted">
                                                <i class="fas fa-history"></i>
                                                {{ optional($kurir->deleted_at)->diffForHumans() }}
                                            </small>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Sidebar Actions -->
                    <div class="col-lg-4">
                        <!-- Aksi Cepat -->
                        <div class="card card-info card-outline">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-bolt"></i> Aksi Cepat
                                </h3>
                            </div>
                            <div class="card-body">
                                @can('edit.kurirs')
                                    <a href="{{ route('kurirs.edit', $kurir->id) }}"
                                        class="btn btn-warning btn-block mb-2">
                                        <i class="fas fa-edit"></i> Edit Kurir
                                    </a>
                                @endcan

                                @can('delete.kurirs')
                                    <button type="button" class="btn btn-danger btn-block mb-2 btn-delete"
                                        data-id="{{ $kurir->id }}" data-name="{{ $kurir->nama_kurir }}">
                                        <i class="fas fa-trash"></i> Hapus Kurir
                                    </button>
                                    <form id="delete-form-{{ $kurir->id }}"
                                        action="{{ route('kurirs.destroy', $kurir->id) }}" method="POST"
                                        style="display:none;">
                                        @csrf
                                        @method('DELETE')
                                    </form>
                                @endcan

                                <a href="{{ route('kurirs.index') }}" class="btn btn-secondary btn-block">
                                    <i class="fas fa-arrow-left"></i> Kembali ke Daftar
                                </a>
                            </div>
                        </div>

                        <!-- Kontak -->
                        <div class="card card-success card-outline">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-phone"></i> Kontak
                                </h3>
                            </div>
                            <div class="card-body">
                                <p class="mb-1"><strong>Nama:</strong> {{ $kurir->nama_kurir }}</p>
                                <p class="mb-3">
                                    <strong>No. WA:</strong>
                                    @if ($kurir->no_wa)
                                        <span id="no-wa-text-2">{{ $kurir->no_wa }}</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </p>
                                @if ($kurir->no_wa)
                                    <a href="https://wa.me/{{ preg_replace('/^\+?/', '', $kurir->no_wa) }}"
                                        target="_blank" class="btn btn-success btn-sm mr-2 mb-2">
                                        <i class="fab fa-whatsapp"></i> Chat Sekarang
                                    </a>
                                    <button class="btn btn-outline-secondary btn-sm mb-2" id="btnCopyWA2">
                                        <i class="fas fa-copy"></i> Copy Nomor
                                    </button>
                                @endif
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
        .card-primary.card-outline {
            border-top: 3px solid #007bff;
        }

        .card-secondary.card-outline {
            border-top: 3px solid #6c757d;
        }

        .card-info.card-outline {
            border-top: 3px solid #17a2b8;
        }

        .card-success.card-outline {
            border-top: 3px solid #28a745;
        }

        .badge-lg {
            font-size: 1rem;
            padding: 0.5rem 0.75rem;
        }

        .text-bold {
            font-weight: 700;
        }

        .info-box {
            min-height: 80px;
            margin-bottom: 15px;
        }

        .info-box-icon {
            width: 70px;
        }
    </style>
@endpush

@push('js')
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        $(function() {
            // Copy nomor WA (dua lokasi)
            function copyText(elSelector) {
                const el = document.querySelector(elSelector);
                if (!el) return;
                const text = el.textContent.trim();
                navigator.clipboard.writeText(text).then(() => {
                    Swal.fire({
                        icon: 'success',
                        title: 'Disalin',
                        text: 'Nomor WhatsApp disalin ke clipboard',
                        timer: 1600,
                        showConfirmButton: false
                    });
                });
            }
            $('#btnCopyWA').on('click', function() {
                copyText('#no-wa-text');
            });
            $('#btnCopyWA2').on('click', function() {
                copyText('#no-wa-text-2');
            });

            // Konfirmasi hapus
            $('.btn-delete').on('click', function() {
                const id = $(this).data('id');
                const name = $(this).data('name');

                Swal.fire({
                    title: 'Konfirmasi Hapus',
                    html: `Apakah Anda yakin ingin menghapus kurir:<br><strong>${name}</strong>?`,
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
                        Swal.fire({
                            title: 'Menghapus...',
                            text: 'Mohon tunggu sebentar',
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                            didOpen: () => {
                                Swal.showLoading();
                            }
                        });
                        document.getElementById(`delete-form-${id}`).submit();
                    }
                });
            });
        });
    </script>

    @if (session('success'))
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: '{{ session('success') }}',
                timer: 3000,
                showConfirmButton: false,
                toast: true,
                position: 'top-end'
            });
        </script>
    @endif

    @if (session('error'))
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Gagal!',
                text: '{{ session('error') }}',
                showConfirmButton: true
            });
        </script>
    @endif
@endpush
