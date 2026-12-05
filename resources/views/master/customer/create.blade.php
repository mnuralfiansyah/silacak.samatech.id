@extends('layouts.app')

@section('title', 'Tambah Sekolah')

@section('content')
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">
                            <i class="fas fa-plus-circle text-primary"></i> Tambah Sekolah
                        </h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i>
                                    Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('customers.index') }}">Sekolah</a></li>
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
                                    <i class="fas fa-edit"></i> Form Tambah Sekolah Baru
                                </h3>
                            </div>

                            <form action="{{ route('customers.store') }}" method="POST" id="formSekolah">
                                @csrf

                                <div class="card-body">
                                    {{-- Kode Sekolah (Optional) --}}
                                    

                                    {{-- Nama Sekolah (Required) --}}
                                    <div class="form-group">
                                        <label for="nama_customer" class="form-label">Nama Sekolah <span
                                                class="text-danger">*</span></label>
                                        <div class="input-group input-group-lg">
                                            <input type="text" id="nama_customer" name="nama_customer"
                                                class="form-control @error('nama_customer') is-invalid @enderror"
                                                placeholder="Masukkan nama customer" value="{{ old('nama_customer') }}"
                                                required>
                                            @error('nama_customer')
                                                <span class="invalid-feedback d-block">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label for="no_wa" class="form-label">No. WhatsApp Sekolah <span
                                                class="text-danger">*</span></label>
                                        <div class="input-group input-group-lg">
                                            <input type="text" id="no_wa" name="no_wa"
                                                class="form-control @error('no_wa') is-invalid @enderror"
                                                placeholder="Contoh: 6281234567890"
                                                value="{{ old('no_wa') }}" required>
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
                                            Nomor ini akan menjadi username dan password awal akun sekolah. Sistem akan otomatis mengonversi ke format 62.
                                        </small>
                                    </div>



                                    <div class="form-group">
                                        <label for="npsn" class="form-label">NPSN <span
                                                class="text-danger">*</span></label>
                                        <div class="input-group input-group-lg">
                                            <input type="text" id="npsn" name="npsn"
                                                class="form-control @error('npsn') is-invalid @enderror"
                                                placeholder="Masukkan NPSN" value="{{ old('npsn') }}"
                                                required>
                                            @error('npsn')
                                                <span class="invalid-feedback d-block">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label for="nama_kepala_sekolah" class="form-label">Nama Kepala Sekolah <span
                                                class="text-danger">*</span></label>
                                        <div class="input-group input-group-lg">
                                            <input type="text" id="nama_kepala_sekolah" name="nama_kepala_sekolah"
                                                class="form-control @error('nama_kepala_sekolah') is-invalid @enderror"
                                                placeholder="Masukkan nama kepala sekolah" value="{{ old('nama_kepala_sekolah') }}"
                                                required>
                                            @error('nama_kepala_sekolah')
                                                <span class="invalid-feedback d-block">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>



                                    {{-- No. WhatsApp (Optional) --}}
                                    <div class="form-group">
                                        <label for="no_wa_kepala_sekolah" class="form-label">No. WhatsApp Kepala Sekolah</label>
                                        <div class="input-group input-group-lg">
                                            <input type="text" id="no_wa_kepala_sekolah" name="no_wa_kepala_sekolah"
                                                class="form-control @error('no_wa_kepala_sekolah') is-invalid @enderror"
                                                placeholder="Contoh: 6281234567890"
                                                value="{{ old('no_wa_kepala_sekolah') }}">
                                            <div class="input-group-append">
                                                <a id="btnCekWAKepalaSekolah" href="#" target="_blank" class="btn btn-success"
                                                    title="Cek di WhatsApp">
                                                    <i class="fab fa-whatsapp"></i>
                                                </a>
                                            </div>
                                            @error('no_wa_kepala_sekolah')
                                                <span class="invalid-feedback d-block">{{ $message }}</span>
                                            @enderror
                                        </div>
                                        <small class="form-text text-muted">
                                            Akan otomatis dikonversi ke format internasional (62) saat klik tombol cek.
                                        </small>
                                    </div>

                                    {{-- Alamat (Optional) --}}
                                    <div class="form-group">
                                        <label for="alamat" class="form-label">Alamat</label>
                                        <textarea id="alamat" name="alamat" class="form-control @error('alamat') is-invalid @enderror" rows="3"
                                            placeholder="Masukkan alamat lengkap (opsional)">{{ old('alamat') }}</textarea>
                                        @error('alamat')
                                            <span class="invalid-feedback d-block">{{ $message }}</span>
                                        @enderror
                                    </div>

                                    {{-- Provinsi (Relasi, Optional) --}}
                                    <div class="form-group">
                                        <label for="provinsi_id" class="form-label">Provinsi</label>
                                        <div class="input-group input-group-lg">
                                            <select id="provinsi_id" name="provinsi_id"
                                                class="form-control @error('provinsi_id') is-invalid @enderror">
                                                <option value="">-- Pilih Provinsi --</option>
                                                @foreach ($provinsis as $p)
                                                    <option value="{{ $p->id }}"
                                                        {{ old('provinsi_id') == $p->id ? 'selected' : '' }}>
                                                        {{ $p->nama_provinsi }}</option>
                                                @endforeach
                                            </select>
                                            @error('provinsi_id')
                                                <span class="invalid-feedback d-block">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>

                                    {{-- Kota (Relasi, Optional) --}}
                                    <div class="form-group">
                                        <label for="kota_id" class="form-label">Kota</label>
                                        <div class="input-group input-group-lg">
                                            <select id="kota_id" name="kota_id"
                                                class="form-control @error('kota_id') is-invalid @enderror">
                                                <option value="">-- Pilih Provinsi dulu --</option>
                                            </select>
                                            @error('kota_id')
                                                <span class="invalid-feedback d-block">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>

                                    {{-- Kecamatan (Relasi, Optional) --}}
                                    <div class="form-group">
                                        <label for="kecamatan_id" class="form-label">Kecamatan</label>
                                        <div class="input-group input-group-lg">
                                            <select id="kecamatan_id" name="kecamatan_id"
                                                class="form-control @error('kecamatan_id') is-invalid @enderror">
                                                <option value="">-- Pilih Kecamatan --</option>
                                            </select>
                                            @error('kecamatan_id')
                                                <span class="invalid-feedback d-block">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>

                                    @include('master.customer._data_pengiriman')
                                </div>

                                <div class="card-footer bg-light">
                                    <div class="row">
                                        <div class="col-lg-6 col-12 mb-2 mb-lg-0">
                                            <button type="submit" class="btn btn-success btn-lg btn-block shadow-sm">
                                                <i class="fas fa-save"></i> Simpan Data Sekolah
                                            </button>
                                        </div>
                                        <div class="col-lg-3 col-6">
                                            <button type="reset" class="btn btn-warning btn-lg btn-block shadow-sm">
                                                <i class="fas fa-redo"></i> Reset
                                            </button>
                                        </div>
                                        <div class="col-lg-3 col-6">
                                            <a href="{{ route('customers.index') }}"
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
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/@ttskch/select2-bootstrap4-theme@1.5.2/dist/select2-bootstrap4.min.css"
        rel="stylesheet" />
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
    <!-- Select2 -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <!-- jQuery Validation -->
    <script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.19.5/dist/jquery.validate.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        $(function() {
            const $provinsi = $('#provinsi_id');
            const $kota = $('#kota_id');
            const $kecamatan = $('#kecamatan_id');

            // Initialize Select2
            $provinsi.select2({
                theme: 'bootstrap4',
                width: '100%',
                placeholder: 'Pilih Provinsi',
                allowClear: true
            });
            $kota.select2({
                theme: 'bootstrap4',
                width: '100%',
                placeholder: 'Pilih Kota',
                allowClear: true
            });
            $kecamatan.select2({
                theme: 'bootstrap4',
                width: '100%',
                placeholder: 'Pilih Kecamatan',
                allowClear: true
            });

            function loadKotasByProvinsiId(provinsiId, selectedId = null, selectedKecamatanId = null) {
                $kota.prop('disabled', true).html('<option value="">Memuat…</option>').trigger('change.select2');
                $kecamatan.prop('disabled', true).html('<option value="">-- Pilih Kota dulu --</option>').trigger('change.select2');

                if (!provinsiId) {
                    $kota.html('<option value="">-- Pilih Provinsi dulu --</option>').prop('disabled', true).trigger('change.select2');
                    $kecamatan.html('<option value="">-- Pilih Kota dulu --</option>').prop('disabled', true).trigger('change.select2');
                    return;
                }

                $.get("{{ route('ajax.kotas.by_provinsi') }}", {
                        provinsi_id: provinsiId
                    })
                    .done(function(resp) {
                        const items = (resp && resp.data) ? resp.data : [];
                        let opts = '<option value="">-- Pilih Kota --</option>';
                        items.forEach(function(it) {
                            const sel = selectedId && String(selectedId) === String(it.id) ? ' selected' : '';
                            opts += `<option value="${it.id}"${sel}>${it.nama_kota}</option>`;
                        });
                        $kota.html(opts).prop('disabled', false).trigger('change.select2');

                        if (selectedId) {
                            loadKecamatansByKotaId(selectedId, selectedKecamatanId);
                        }
                    })
                    .fail(function() {
                        $kota.html('<option value="">Gagal memuat</option>').prop('disabled', false).trigger('change.select2');
                    });
            }

            function loadKecamatansByKotaId(kotaId, selectedId = null) {
                $kecamatan.prop('disabled', true).html('<option value="">Memuat…</option>').trigger('change.select2');
                if (!kotaId) {
                    $kecamatan.html('<option value="">-- Pilih Kota dulu --</option>').prop('disabled', true).trigger('change.select2');
                    return;
                }
                $.get("{{ route('ajax.kecamatans.by_kota') }}", {
                        kota_id: kotaId
                    })
                    .done(function(resp) {
                        const items = (resp && resp.data) ? resp.data : [];
                        let opts = '<option value="">-- Pilih Kecamatan --</option>';
                        items.forEach(function(it) {
                            const sel = selectedId && String(selectedId) === String(it.id) ?
                                ' selected' : '';
                            opts += `<option value="${it.id}"${sel}>${it.nama_kecamatan}</option>`;
                        });
                        $kecamatan.html(opts).prop('disabled', false).trigger('change.select2');
                    })
                    .fail(function() {
                        $kecamatan.html('<option value="">Gagal memuat</option>').prop('disabled', false)
                            .trigger('change.select2');
                    });
            }

            // Initial load (if provinsi/kota already selected via old input)
            const initialProvinsiId = $provinsi.val();
            const initialKotaId = `{{ old('kota_id') }}`;
            const initialKecId = `{{ old('kecamatan_id') }}`;
            loadKotasByProvinsiId(initialProvinsiId, initialKotaId, initialKecId);

            $provinsi.on('change', function() {
                loadKotasByProvinsiId($(this).val(), null, null);
            });

            $kota.on('change', function() {
                const kotaId = $(this).val();
                // reset selected kecamatan
                $kecamatan.val('').trigger('change.select2');
                loadKecamatansByKotaId(kotaId, null);
            });

            // Uppercase hanya untuk kode (kalau kamu mau)
            $('#kode_customer').on('input', function() {
                this.value = this.value.toUpperCase();
            });

            // Generator kode customer
            $('#btnGenerateKode').on('click', function() {
                const pad = (n, w = 4) => ('' + n).padStart(w, '0');
                const now = new Date();
                const y = now.getFullYear();
                const m = (now.getMonth() + 1 + '').padStart(2, '0');
                const d = (now.getDate() + '').padStart(2, '0');
                const r = Math.floor(Math.random() * 9999);
                const kode = `VND-${y}${m}${d}-${pad(r)}`;
                $('#kode_customer').val(kode).trigger('change');

                const $btn = $(this);
                $btn.html('<i class="fas fa-check text-success"></i>');
                setTimeout(() => $btn.html('<i class="fas fa-magic"></i>'), 900);
            });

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
                e.preventDefault();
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
                
            });

            $('#btnCekWAKepalaSekolah').on('click', function(e) {
                e.preventDefault();
                const raw = $('#no_wa_kepala_sekolah').val().trim();
                if (!raw) {
                    
                    Swal.fire({
                        icon: 'info',
                        title: 'Nomor kosong',
                        text: 'Isi nomor terlebih dahulu.'
                    });
                    return;
                }
                const n = normalizeWA(raw);
                $('#no_wa_kepala_sekolah').val(n);
                
            });

            // jQuery Validate
            $('#formSekolah').validate({
                rules: {
                    kode_customer: {
                        maxlength: 255
                    },
                    nama_customer: {
                        required: true,
                        minlength: 3,
                        maxlength: 255
                    },
                    no_wa: {
                        required: true,
                        maxlength: 20,
                        // angka/+ saja
                        pattern: /^[0-9+]+$/
                    },
                    alamat: {
                        maxlength: 1000
                    }
                },
                messages: {
                    kode_customer: {
                        maxlength: "Kode customer maksimal 255 karakter"
                    },
                    nama_customer: {
                        required: "Nama Sekolah wajib diisi",
                        minlength: "Nama Sekolah minimal 3 karakter",
                        maxlength: "Nama Sekolah maksimal 255 karakter"
                    },
                    no_wa: {
                        required: "Nomor WA sekolah wajib diisi untuk membuat akun sekolah",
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
