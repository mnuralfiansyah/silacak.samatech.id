@extends('layouts.app')

@section('title', 'Tambah Gudang')

@section('content')
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">
                            <i class="fas fa-plus-circle text-primary"></i> Tambah Gudang
                        </h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i>
                                    Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('gudangs.index') }}">Gudang</a></li>
                            <li class="breadcrumb-item active">Tambah</li>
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
                                    <i class="fas fa-edit"></i> Form Tambah Gudang Baru
                                </h3>
                            </div>

                            <form action="{{ route('gudangs.store') }}" method="POST" id="formGudang">
                                @csrf

                                <div class="card-body">
                                    {{-- Kode Gudang (Optional) --}}
                                    

                                    {{-- Nama Gudang (Required) --}}
                                    <div class="form-group">
                                        <label for="nama_gudang" class="form-label">Nama Gudang <span
                                                class="text-danger">*</span></label>
                                        <div class="input-group input-group-lg">
                                            <input type="text" id="nama_gudang" name="nama_gudang"
                                                class="form-control @error('nama_gudang') is-invalid @enderror"
                                                placeholder="Masukkan nama gudang" value="{{ old('nama_gudang') }}"
                                                required>
                                            @error('nama_gudang')
                                                <span class="invalid-feedback d-block">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>

                                    

                                    {{-- Alamat (Optional) --}}
                                    <div class="form-group">
                                        <label for="deskripsi" class="form-label">Alamat</label>
                                        <textarea id="deskripsi" name="deskripsi" class="form-control @error('deskripsi') is-invalid @enderror" rows="3"
                                            placeholder="Masukkan deskripsi lengkap (opsional)">{{ old('deskripsi') }}</textarea>
                                        @error('deskripsi')
                                            <span class="invalid-feedback d-block">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                                <div class="card-footer bg-light">
                                    <div class="row">
                                        <div class="col-lg-6 col-12 mb-2 mb-lg-0">
                                            <button type="submit" class="btn btn-success btn-lg btn-block shadow-sm">
                                                <i class="fas fa-save"></i> Simpan Data Gudang
                                            </button>
                                        </div>
                                        <div class="col-lg-3 col-6">
                                            <button type="reset" class="btn btn-warning btn-lg btn-block shadow-sm">
                                                <i class="fas fa-redo"></i> Reset
                                            </button>
                                        </div>
                                        <div class="col-lg-3 col-6">
                                            <a href="{{ route('gudangs.index') }}"
                                                class="btn btn-secondary btn-lg btn-block shadow-sm">
                                                <i class="fas fa-times"></i> Batal
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div> <!-- /.card -->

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
            box-shadow: 0 0 20px rgba(0, 0, 0, .06);
        }

        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
        }

        .card-header .card-title {
            font-weight: 600;
            font-size: 1.15rem;
        }

        .form-label {
            font-weight: 600;
            font-size: 1rem;
            margin-bottom: .5rem;
            display: block;
        }

        .form-control {
            min-height: 48px;
            font-size: 1rem;
        }

        .btn-lg {
            font-weight: 600;
            letter-spacing: .2px;
        }

        .shadow-sm {
            box-shadow: 0 .125rem .25rem rgba(0, 0, 0, .075) !important;
        }

        @media (max-width: 768px) {
            .card-body {
                padding: 1rem;
            }

            .btn-lg {
                padding: .5rem 1rem;
                font-size: 1rem;
            }

            .card-header .card-title {
                font-size: 1rem;
            }
        }
    </style>
@endpush

@push('js')
    <!-- jQuery Validation -->
    <script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.19.5/dist/jquery.validate.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        $(function() {
            

            // Normalisasi nomor WA ke format 62
            function normalizeWA(input) {
                if (!input) return '';
                let s = ('' + input).replace(/[^\d+]/g, ''); // keep digits and +
                if (s.startsWith('+')) s = s.substring(1);
                if (s.startsWith('0')) s = '62' + s.substring(1);
                if (!s.startsWith('62')) s = '62' + s; // fallback, treat as local
                return s;
            }

            // Tombol cek WA: buka wa.me
            $('#btnCekWA').on('click', function(e) {
                const raw = $('#no_wa').val().trim();
                if (!raw) {
                    e.preventDefault();
                    Swal.fire({
                        icon: 'info',
                        title: 'Nomor kosong',
                        text: 'Isi nomor terlebih dahulu.'
                    });
                    return;
                }
                const n = normalizeWA(raw);
                $('#no_wa').val(n);
                const url = `https://wa.me/${n}`;
                $(this).attr('href', url);
            });

            // jQuery Validate
            $('#formGudang').validate({
                rules: {

                    nama_gudang: {
                        required: true,
                        minlength: 3,
                        maxlength: 255
                    },
                    deskripsi: {
                        maxlength: 1000
                    }
                },
                messages: {
                    nama_gudang: {
                        required: "Nama gudang wajib diisi",
                        minlength: "Nama gudang minimal 3 karakter",
                        maxlength: "Nama gudang maksimal 255 karakter"
                    },
                    deskripsi: {
                        maxlength: "Alamat maksimal 1000 karakter"
                    }
                },
                errorElement: 'span',
                errorPlacement: function(error, element) {
                    error.addClass('invalid-feedback');
                    if (element.closest('.input-group').length) {
                        error.insertAfter(element.closest('.input-group'));
                    } else {
                        error.insertAfter(element);
                    }
                },
                highlight: function(el) {
                    $(el).addClass('is-invalid').removeClass('is-valid');
                },
                unhighlight: function(el) {
                    $(el).removeClass('is-invalid').addClass('is-valid');
                },
                submitHandler: function(form) {
                    // pastikan normalisasi WA sebelum submit
                    const raw = $('#no_wa').val().trim();
                    if (raw) {
                        $('#no_wa').val(normalizeWA(raw));
                    }
                    form.submit();
                }
            });
        });
    </script>

    @if (session('success'))
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil',
                text: @json(session('success')),
                timer: 3000,
                showConfirmButton: false
            });
        </script>
    @endif

    @if (session('error'))
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Gagal',
                text: @json(session('error')),
                showConfirmButton: true
            });
        </script>
    @endif
@endpush
