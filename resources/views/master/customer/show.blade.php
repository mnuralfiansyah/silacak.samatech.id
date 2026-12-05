@extends('layouts.app')

@section('title', 'Detail Sekolah')

@section('content')
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">
                            <i class="fas fa-eye text-primary"></i> Detail Sekolah
                        </h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i>
                                    Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('customers.index') }}">Sekolah</a></li>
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
                    <!-- Detail Sekolah -->
                    <div class="col-lg-8">
                        <div class="card card-primary card-outline">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-info-circle"></i> Informasi Sekolah
                                </h3>
                                <div class="card-tools">
                                    @can('edit.customers')
                                        <a href="{{ route('customers.edit', $customer->id) }}" class="btn btn-warning btn-sm">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                    @endcan
                                    <a href="{{ route('customers.index') }}" class="btn btn-secondary btn-sm">
                                        <i class="fas fa-arrow-left"></i> Kembali
                                    </a>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <strong><i class="fas fa-qrcode text-info"></i> Kode Sekolah</strong>
                                    </div>
                                    <div class="col-md-8">
                                        @if ($customer->kode_customer)
                                            <span class="badge badge-info badge-lg">{{ $customer->kode_customer }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <strong><i class="fas fa-id-card text-success"></i> Nama Sekolah</strong>
                                    </div>
                                    <div class="col-md-8">
                                        <h5 class="text-bold mb-0">{{ $customer->nama_customer }}</h5>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <strong><i class="fab fa-whatsapp text-success"></i> No. WhatsApp</strong>
                                    </div>
                                    <div class="col-md-8 d-flex align-items-center">
                                        @if ($customer->no_wa)
                                            <code class="text-primary mr-2" id="no-wa-text" style="font-size:1.05rem;">
                                                {{ $customer->no_wa }}
                                            </code>
                                            <a href="https://wa.me/{{ preg_replace('/^\+?/', '', $customer->no_wa) }}"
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
                                        <strong><i class="fas fa-id-card text-success"></i> Nama Kepala Sekolah</strong>
                                    </div>
                                    <div class="col-md-8">
                                        <h5 class="text-bold mb-0">{{ $customer->nama_kepala_sekolah }}</h5>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <strong><i class="fab fa-whatsapp text-success"></i> No. WhatsApp Kepala Sekolah</strong>
                                    </div>
                                    <div class="col-md-8 d-flex align-items-center">
                                        @if ($customer->no_wa_kepala_sekolah)
                                            <code class="text-primary mr-2" id="no-wa-text" style="font-size:1.05rem;">
                                                {{ $customer->no_wa_kepala_sekolah }}
                                            </code>
                                            <a href="https://wa.me/{{ preg_replace('/^\+?/', '', $customer->no_wa_kepala_sekolah) }}"
                                                target="_blank" class="btn btn-success btn-sm mr-2">
                                                <i class="fab fa-whatsapp"></i> Chat
                                            </a>
                                 
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </div>
                                </div>





                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <strong><i class="fas fa-city text-primary"></i> Kota</strong>
                                    </div>
                                    <div class="col-md-8">
                                        @if ($customer->kota)
                                            <span>{{ $customer->kota->nama_kota }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <strong><i class="fas fa-map text-info"></i> Kecamatan</strong>
                                    </div>
                                    <div class="col-md-8">
                                        @if ($customer->kecamatan)
                                            <span>{{ $customer->kecamatan->nama_kecamatan }}</span>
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
                                        @if ($customer->alamat)
                                            <p class="mb-0 text-justify">{{ $customer->alamat }}</p>
                                        @else
                                            <span class="text-muted">Tidak ada alamat</span>
                                        @endif
                                    </div>
                                </div>

                                <hr>
                                <h6 class="text-muted mb-3"><i class="fas fa-truck"></i> Data Pengiriman</h6>

                                @foreach ([
                                    ['fas fa-layer-group text-primary', 'Kode Zona', $customer->kode_zona],
                                    ['fas fa-object-group text-info', 'Klaster Area', $customer->klaster_area],
                                    ['fas fa-users text-success', 'Jumlah Siswa / Paket', $customer->jumlah_siswa],
                                    ['fas fa-user-tie text-secondary', 'Guru / Operator', $customer->nama_operator],
                                    ['fab fa-whatsapp text-success', 'HP Guru / Operator', $customer->no_wa_operator],
                                ] as [$ikon, $label, $nilai])
                                    <div class="row mb-3">
                                        <div class="col-md-4">
                                            <strong><i class="{{ $ikon }}"></i> {{ $label }}</strong>
                                        </div>
                                        <div class="col-md-8">
                                            @if (filled($nilai))
                                                <span>{{ $nilai }}</span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach

                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <strong><i class="fas fa-map-marked-alt text-danger"></i> Google Maps</strong>
                                    </div>
                                    <div class="col-md-8">
                                        @if ($customer->link_google_maps && preg_match('#^https?://#i', $customer->link_google_maps))
                                            <a href="{{ $customer->link_google_maps }}" target="_blank" rel="noopener noreferrer"
                                                class="btn btn-sm btn-outline-danger">
                                                <i class="fas fa-external-link-alt"></i> Buka di Google Maps
                                            </a>
                                        @elseif ($customer->link_google_maps)
                                            <span>{{ $customer->link_google_maps }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <strong><i class="fas fa-sticky-note text-warning"></i> Catatan</strong>
                                    </div>
                                    <div class="col-md-8">
                                        @if ($customer->catatan)
                                            <p class="mb-0" style="white-space: pre-line">{{ $customer->catatan }}</p>
                                        @else
                                            <span class="text-muted">-</span>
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
                                        @if (method_exists($customer, 'creator') && $customer->creator)
                                            <span class="badge badge-success">
                                                <i class="fas fa-user"></i> {{ $customer->creator->name }}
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
                                            {{ optional($customer->created_at)->format('d F Y') }}
                                            <i class="far fa-clock ml-2"></i>
                                            {{ optional($customer->created_at)->format('H:i') }} WIB
                                        </span>
                                        @if ($customer->created_at)
                                            <br>
                                            <small class="text-muted">
                                                <i class="fas fa-history"></i>
                                                {{ $customer->created_at->diffForHumans() }}
                                            </small>
                                        @endif
                                    </div>
                                </div>

                                @if ($customer->updated_at && $customer->updated_at != $customer->created_at)
                                    <hr>
                                    <div class="row mb-3">
                                        <div class="col-md-4">
                                            <strong><i class="fas fa-user-edit text-warning"></i> Diubah Oleh</strong>
                                        </div>
                                        <div class="col-md-8">
                                            @if (method_exists($customer, 'updater') && $customer->updater)
                                                <span class="badge badge-warning">
                                                    <i class="fas fa-user"></i> {{ $customer->updater->name }}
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
                                                {{ optional($customer->updated_at)->format('d F Y') }}
                                                <i class="far fa-clock ml-2"></i>
                                                {{ optional($customer->updated_at)->format('H:i') }} WIB
                                            </span>
                                            <br>
                                            <small class="text-muted">
                                                <i class="fas fa-history"></i>
                                                {{ $customer->updated_at->diffForHumans() }}
                                            </small>
                                        </div>
                                    </div>
                                @endif

                                @if ($customer->deleted_at)
                                    <hr>
                                    <div class="row mb-3">
                                        <div class="col-md-4">
                                            <strong><i class="fas fa-user-times text-danger"></i> Dihapus Oleh</strong>
                                        </div>
                                        <div class="col-md-8">
                                            @if (method_exists($customer, 'deleter') && $customer->deleter)
                                                <span class="badge badge-danger">
                                                    <i class="fas fa-user"></i> {{ $customer->deleter->name }}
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
                                                {{ optional($customer->deleted_at)->format('d F Y') }}
                                                <i class="far fa-clock ml-2"></i>
                                                {{ optional($customer->deleted_at)->format('H:i') }} WIB
                                            </span>
                                            <br>
                                            <small class="text-muted">
                                                <i class="fas fa-history"></i>
                                                {{ optional($customer->deleted_at)->diffForHumans() }}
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
                                @can('edit.customers')
                                    <a href="{{ route('customers.edit', $customer->id) }}"
                                        class="btn btn-warning btn-block mb-2">
                                        <i class="fas fa-edit"></i> Edit Sekolah
                                    </a>
                                @endcan

                                @can('delete.customers')
                                    <button type="button" class="btn btn-danger btn-block mb-2 btn-delete"
                                        data-id="{{ $customer->id }}" data-name="{{ $customer->nama_customer }}">
                                        <i class="fas fa-trash"></i> Hapus Sekolah
                                    </button>
                                    <form id="delete-form-{{ $customer->id }}"
                                        action="{{ route('customers.destroy', $customer->id) }}" method="POST"
                                        style="display:none;">
                                        @csrf
                                        @method('DELETE')
                                    </form>
                                @endcan

                                <a href="{{ route('customers.index') }}" class="btn btn-secondary btn-block">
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
                                <p class="mb-1"><strong>Nama:</strong> {{ $customer->nama_customer }}</p>
                                <p class="mb-3">
                                    <strong>No. WA:</strong>
                                    @if ($customer->no_wa)
                                        <span id="no-wa-text-2">{{ $customer->no_wa }}</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </p>
                                @if ($customer->no_wa)
                                    <a href="https://wa.me/{{ preg_replace('/^\+?/', '', $customer->no_wa) }}"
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
                    html: `Apakah Anda yakin ingin menghapus customer:<br><strong>${name}</strong>?`,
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
