@extends('layouts.app')

@section('title', 'Edit Kurir')

@section('content')
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">
                            <i class="fas fa-edit text-primary"></i> Edit Kurir
                        </h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i>
                                    Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('kurirs.index') }}">Kurir</a></li>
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
                                    <i class="fas fa-id-card"></i> Form Edit Kurir
                                </h3>
                            </div>

                            <form action="{{ route('kurirs.update', $kurir->id) }}" method="POST" id="formKurir">
                                @csrf
                                @method('PUT')

                                <div class="card-body">
                                    {{-- Ekspedisi (Required) --}}
                                    <div class="form-group">
                                        <label for="ekspedisi_id" class="form-label">Ekspedisi <span class="text-danger">*</span></label>
                                        <select id="ekspedisi_id" name="ekspedisi_id" class="form-control @error('ekspedisi_id') is-invalid @enderror" required>
                                            <option value="" disabled {{ old('ekspedisi_id', $kurir->ekspedisi_id) ? '' : 'selected' }}>-- Pilih Ekspedisi --</option>
                                            @foreach($ekspedisis as $e)
                                                <option value="{{ $e->id }}" {{ (string) old('ekspedisi_id', $kurir->ekspedisi_id) === (string) $e->id ? 'selected' : '' }}>
                                                    {{ $e->nama_ekspedisi }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('ekspedisi_id')
                                            <span class="invalid-feedback d-block">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    {{-- Kode Kurir (Optional) --}}
                                    

                                    {{-- Nama Kurir (Required) --}}
                                    <div class="form-group">
                                        <label for="nama_kurir" class="form-label">Nama Kurir <span
                                                class="text-danger">*</span></label>
                                        <div class="input-group input-group-lg">
                                            <input type="text" id="nama_kurir" name="nama_kurir"
                                                class="form-control @error('nama_kurir') is-invalid @enderror"
                                                placeholder="Masukkan nama kurir"
                                                value="{{ old('nama_kurir', $kurir->nama_kurir) }}" required>
                                            @error('nama_kurir')
                                                <span class="invalid-feedback d-block">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>

                                    {{-- No. WhatsApp (Optional) --}}
                                    <div class="form-group">
                                        <label for="no_wa" class="form-label">No. WhatsApp</label>
                                        <div class="input-group input-group-lg">
                                            <input type="text" id="no_wa" name="no_wa"
                                                class="form-control @error('no_wa') is-invalid @enderror"
                                                placeholder="Contoh: 6281234567890 atau 081234567890"
                                                value="{{ old('no_wa', $kurir->no_wa) }}">
                                            <div class="input-group-append">
                                                <a id="btnCekWA" href="#" target="_blank" class="btn btn-success"
                                                    title="Cek di WhatsApp">
                                                    <i class="fab fa-whatsapp"></i>
                                                </a>
                                            </div>
                                            @error('no_wa')
                                                <span class="invalid-feedback d-block">{{ $message }}</span>
                                            @enderror
                                        </div>
                                        <small class="form-text text-muted">
                                            Otomatis dikonversi ke format 62 saat klik tombol cek atau submit.
                                        </small>
                                    </div>

                                    {{-- Alamat (Optional) --}}
                                    <div class="form-group">
                                        <label for="alamat" class="form-label">Alamat</label>
                                        <textarea id="alamat" name="alamat" class="form-control @error('alamat') is-invalid @enderror" rows="3"
                                            placeholder="Masukkan alamat lengkap (opsional)">{{ old('alamat', $kurir->alamat) }}</textarea>
                                        @error('alamat')
                                            <span class="invalid-feedback d-block">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                                <div class="card-footer bg-light">
                                    <div class="row">
                                        <div class="col-lg-6 col-12 mb-2 mb-lg-0">
                                            <button type="submit" class="btn btn-primary btn-lg btn-block shadow-sm">
                                                <i class="fas fa-save"></i> Perbarui Data Kurir
                                            </button>
                                        </div>
                                        <div class="col-lg-3 col-6">
                                            <a href="{{ route('kurirs.index') }}"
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
            $('#kode_kurir').on('input', function() {
                this.value = this.value.toUpperCase();
            });

            // Generator kode kurir
            $('#btnGenerateKode').on('click', function() {
                const pad = (n, w = 4) => ('' + n).padStart(w, '0');
                const now = new Date();
                const y = now.getFullYear();
                const m = (now.getMonth() + 1 + '').padStart(2, '0');
                const d = (now.getDate() + '').padStart(2, '0');
                const r = Math.floor(Math.random() * 9999);
                const kode = `VND-${y}${m}${d}-${pad(r)}`;
                $('#kode_kurir').val(kode).trigger('change');

                const $btn = $(this);
                $btn.html('<i class="fas fa-check text-success"></i>');
                setTimeout(() => $btn.html('<i class="fas fa-magic"></i>'), 900);
            });

            // Normalisasi nomor WA ke format 62
            function normalizeWA(input) {
                if (!input) return '';
                let s = ('' + input).replace(/[^\d+]/g, '');
                if (s.startsWith('+')) s = s.substring(1);
                if (s.startsWith('0')) s = '62' + s.substring(1);
                if (!s.startsWith('62')) s = '62' + s;
                return s;
            }

            // Tombol cek WA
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
            $('#formKurir').validate({
                rules: {
                    ekspedisi_id: {
                        required: true
                    },
                    kode_kurir: {
                        maxlength: 255
                    },
                    nama_kurir: {
                        required: true,
                        minlength: 3,
                        maxlength: 255
                    },
                    no_wa: {
                        maxlength: 20,
                        pattern: /^[0-9+]+$/
                    },
                    alamat: {
                        maxlength: 1000
                    }
                },
                messages: {
                    ekspedisi_id: {
                        required: "Ekspedisi wajib dipilih"
                    },
                    kode_kurir: {
                        maxlength: "Kode kurir maksimal 255 karakter"
                    },
                    nama_kurir: {
                        required: "Nama kurir wajib diisi",
                        minlength: "Nama kurir minimal 3 karakter",
                        maxlength: "Nama kurir maksimal 255 karakter"
                    },
                    no_wa: {
                        maxlength: "Nomor WA maksimal 20 karakter",
                        pattern: "Hanya boleh angka atau tanda +"
                    },
                    alamat: {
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
                    const raw = $('#no_wa').val().trim();
                    if (raw) $('#no_wa').val(normalizeWA(raw));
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
