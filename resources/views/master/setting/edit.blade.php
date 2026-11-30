@extends('layouts.app')

@section('title', 'Edit Setting')

@section('content')
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">
                            <i class="fas fa-edit text-primary"></i> Edit Setting
                        </h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i>
                                    Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('settings.index') }}">Setting</a></li>
                            <li class="breadcrumb-item active">Edit</li>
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
                                    <i class="fas fa-id-card"></i> Form Edit Setting
                                </h3>
                            </div>

                            <form action="{{ route('settings.update', $setting->id) }}" method="POST" id="formSetting">
                                @csrf
                                @method('PUT')

                                <div class="card-body">
                                    {{-- Kode Setting (Optional) --}}
                                    

                                    {{-- Nama Setting (Required) --}}
                                    <div class="form-group">
                                        <label for="nama_setting" class="form-label">Nama Setting <span
                                                class="text-danger">*</span></label>
                                        <div class="input-group input-group-lg">
                                            <input type="text" id="nama_setting" name="nama_setting"
                                                class="form-control @error('nama_setting') is-invalid @enderror"
                                                placeholder="Masukkan nama setting"
                                                value="{{ old('nama_setting', $setting->nama_setting) }}" required>
                                            @error('nama_setting')
                                                <span class="invalid-feedback d-block">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>

                                    {{-- No. WhatsApp (Optional) --}}
                                    

                                    {{-- Deskripsi (Optional) --}}
                                    <div class="form-group">
                                        <label for="deskripsi" class="form-label">Deskripsi</label>
                                        <textarea id="deskripsi" name="deskripsi" class="form-control @error('deskripsi') is-invalid @enderror" rows="3"
                                            placeholder="Masukkan deskripsi lengkap (opsional)">{{ old('deskripsi', $setting->deskripsi) }}</textarea>
                                        @error('deskripsi')
                                            <span class="invalid-feedback d-block">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                                <div class="card-footer bg-light">
                                    <div class="row">
                                        <div class="col-lg-6 col-12 mb-2 mb-lg-0">
                                            <button type="submit" class="btn btn-primary btn-lg btn-block shadow-sm">
                                                <i class="fas fa-save"></i> Perbarui Data Setting
                                            </button>
                                        </div>
                                        <div class="col-lg-3 col-6">
                                            <a href="{{ route('settings.index') }}"
                                                class="btn btn-secondary btn-lg btn-block shadow-sm">
                                                <i class="fas fa-arrow-left"></i> Kembali
                                            </a>
                                        </div>
                                        <div class="col-lg-3 col-6">
                                            <button type="reset" class="btn btn-warning btn-lg btn-block shadow-sm">
                                                <i class="fas fa-redo"></i> Reset
                                            </button>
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
            


            // jQuery Validate
            $('#formSetting').validate({
                rules: {
       
                    nama_setting: {
                        required: true,
                        minlength: 3,
                        maxlength: 255
                    },

                    deskripsi: {
                        maxlength: 1000
                    }
                },
                messages: {

                    nama_setting: {
                        required: "Nama setting wajib diisi",
                        minlength: "Nama setting minimal 3 karakter",
                        maxlength: "Nama setting maksimal 255 karakter"
                    },

                    deskripsi: {
                        maxlength: "Deskripsi maksimal 1000 karakter"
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
