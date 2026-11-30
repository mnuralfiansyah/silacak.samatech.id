@extends('layouts.app')

@section('title', 'Setting Perusahaan')

@section('content')
    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">
                            <i class="fas fa-building text-primary"></i> Setting Perusahaan
                        </h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item">
                                <a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> Home</a>
                            </li>
                            <li class="breadcrumb-item active">Perusahaan</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <section class="content">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-12">
                        <div class="card card-primary card-outline">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-id-card"></i> Form Setting Perusahaan
                                </h3>
                            </div>

                            <form action="{{ route('perusahaan.update') }}" method="POST" id="formPerusahaan"
                                enctype="multipart/form-data">
                                @csrf
                                @method('PUT')

                                <div class="card-body">
                                    <p class="text-muted mb-4">
                                        Nama aplikasi, nama perusahaan, dan kop surat di seluruh aplikasi dan dokumen cetak
                                        diambil dari halaman ini.
                                    </p>

                                    <h5 class="section-title"><i class="fas fa-desktop"></i> Aplikasi</h5>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="app_name" class="form-label">
                                                    Nama Aplikasi <span class="text-danger">*</span>
                                                </label>
                                                <input type="text" id="app_name" name="app_name"
                                                    class="form-control @error('app_name') is-invalid @enderror"
                                                    placeholder="Masukkan nama aplikasi"
                                                    value="{{ old('app_name', $setting->app_name) }}" required>
                                                <small class="form-text text-muted">Tampil di judul tab, menu samping, dan halaman login.</small>
                                                @error('app_name')
                                                    <span class="invalid-feedback d-block">{{ $message }}</span>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="app_tagline" class="form-label">Keterangan Aplikasi</label>
                                                <input type="text" id="app_tagline" name="app_tagline"
                                                    class="form-control @error('app_tagline') is-invalid @enderror"
                                                    placeholder="Contoh: Distribution Network System"
                                                    value="{{ old('app_tagline', $setting->app_tagline) }}">
                                                <small class="form-text text-muted">Tampil di bawah nama aplikasi pada halaman login. Kosongkan bila tidak perlu.</small>
                                                @error('app_tagline')
                                                    <span class="invalid-feedback d-block">{{ $message }}</span>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>

                                    <h5 class="section-title"><i class="fas fa-building"></i> Perusahaan</h5>
                                    <div class="form-group">
                                        <label for="nama_perusahaan" class="form-label">
                                            Nama Perusahaan <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" id="nama_perusahaan" name="nama_perusahaan"
                                            class="form-control @error('nama_perusahaan') is-invalid @enderror"
                                            placeholder="Masukkan nama perusahaan"
                                            value="{{ old('nama_perusahaan', $setting->nama_perusahaan) }}" required>
                                        <small class="form-text text-muted">Tampil di kepala dokumen cetak, footer, dan tanda tangan berita acara.</small>
                                        @error('nama_perusahaan')
                                            <span class="invalid-feedback d-block">{{ $message }}</span>
                                        @enderror
                                    </div>

                                    <div class="row">
                                        <div class="col-md-8">
                                            <div class="form-group">
                                                <label for="alamat" class="form-label">Alamat</label>
                                                <textarea id="alamat" name="alamat" class="form-control @error('alamat') is-invalid @enderror" rows="3"
                                                    placeholder="Masukkan alamat perusahaan">{{ old('alamat', $setting->alamat) }}</textarea>
                                                @error('alamat')
                                                    <span class="invalid-feedback d-block">{{ $message }}</span>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="telepon" class="form-label">Telepon</label>
                                                <input type="text" id="telepon" name="telepon"
                                                    class="form-control @error('telepon') is-invalid @enderror"
                                                    placeholder="Contoh: 022 - 2056 5008"
                                                    value="{{ old('telepon', $setting->telepon) }}">
                                                @error('telepon')
                                                    <span class="invalid-feedback d-block">{{ $message }}</span>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>

                                    <h5 class="section-title"><i class="fas fa-signature"></i> Berita Acara Serah Terima Barang</h5>
                                    <p class="text-muted small mb-3">Penanda tangan dipakai sebagai PIHAK KESATU pada Berita Acara Serah Terima Barang.</p>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="penanda_tangan" class="form-label">Nama</label>
                                                <input type="text" id="penanda_tangan" name="penanda_tangan"
                                                    class="form-control @error('penanda_tangan') is-invalid @enderror"
                                                    placeholder="Nama direktur / penanggung jawab"
                                                    value="{{ old('penanda_tangan', $setting->penanda_tangan) }}">
                                                @error('penanda_tangan')
                                                    <span class="invalid-feedback d-block">{{ $message }}</span>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="jabatan_penanda_tangan" class="form-label">Jabatan</label>
                                                <input type="text" id="jabatan_penanda_tangan" name="jabatan_penanda_tangan"
                                                    class="form-control @error('jabatan_penanda_tangan') is-invalid @enderror"
                                                    placeholder="Contoh: Direktur"
                                                    value="{{ old('jabatan_penanda_tangan', $setting->jabatan_penanda_tangan) }}">
                                                @error('jabatan_penanda_tangan')
                                                    <span class="invalid-feedback d-block">{{ $message }}</span>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label for="nomor_kontrak" class="form-label">Nomor Kontrak</label>
                                        <input type="text" id="nomor_kontrak" name="nomor_kontrak"
                                            class="form-control @error('nomor_kontrak') is-invalid @enderror"
                                            placeholder="Contoh: 000.3.2/033/SPK/SRGM/DISDIKBUD.IV/2026"
                                            value="{{ old('nomor_kontrak', $setting->nomor_kontrak) }}">
                                        <small class="form-text text-muted">Tampil di Pasal 1 berita acara ("berdasarkan Kontrak nomor ...").</small>
                                        @error('nomor_kontrak')
                                            <span class="invalid-feedback d-block">{{ $message }}</span>
                                        @enderror
                                    </div>

                                    <h5 class="section-title"><i class="fas fa-image"></i> Kop Surat</h5>
                                    <div class="form-group">
                                        <label class="form-label">Kop Surat Saat Ini</label>
                                        <div class="kop-preview">
                                            @if ($setting->kop_surat)
                                                <img src="{{ $setting->kop_surat }}" alt="Kop surat">
                                            @else
                                                <div class="kop-teks">
                                                    <div class="kop-teks-nama">{{ $setting->nama_perusahaan }}</div>
                                                    @if ($setting->alamat)
                                                        <div>{{ $setting->alamat }}</div>
                                                    @endif
                                                    @if ($setting->telepon)
                                                        <div>Telp. {{ $setting->telepon }}</div>
                                                    @endif
                                                </div>
                                                <small class="text-muted d-block mt-2">
                                                    Belum ada gambar kop surat. Dokumen memakai kop teks dari nama, alamat, dan telepon perusahaan.
                                                </small>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label for="kop_surat" class="form-label">
                                            {{ $setting->kop_surat ? 'Ganti Gambar Kop Surat' : 'Unggah Gambar Kop Surat' }}
                                        </label>
                                        <input type="file" id="kop_surat" name="kop_surat" accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                                            class="form-control-file @error('kop_surat') is-invalid @enderror">
                                        <small class="form-text text-muted">JPG atau PNG, maksimal 2 MB. Dipakai di kepala Berita Acara Serah Terima Barang.</small>
                                        @error('kop_surat')
                                            <span class="invalid-feedback d-block">{{ $message }}</span>
                                        @enderror
                                    </div>

                                    @if ($setting->kop_surat)
                                        <div class="form-group">
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox" class="custom-control-input" id="hapus_kop_surat"
                                                    name="hapus_kop_surat" value="1" @checked(old('hapus_kop_surat'))>
                                                <label class="custom-control-label" for="hapus_kop_surat">
                                                    Hapus gambar kop surat (kembali memakai kop teks)
                                                </label>
                                            </div>
                                        </div>
                                    @endif
                                </div>

                                <div class="card-footer bg-light">
                                    <div class="row">
                                        <div class="col-lg-6 col-12 mb-2 mb-lg-0">
                                            <button type="submit" class="btn btn-primary btn-lg btn-block shadow-sm">
                                                <i class="fas fa-save"></i> Simpan Setting Perusahaan
                                            </button>
                                        </div>
                                        <div class="col-lg-3 col-6">
                                            <a href="{{ route('dashboard') }}" class="btn btn-secondary btn-lg btn-block shadow-sm">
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

        .section-title {
            font-weight: 700;
            font-size: 1.05rem;
            color: #4a4a8a;
            border-bottom: 1px solid #e3e6f0;
            padding-bottom: .4rem;
            margin: 1.5rem 0 1rem;
        }

        .section-title:first-of-type {
            margin-top: 0;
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

        .kop-preview {
            border: 1px dashed #ced4da;
            border-radius: .35rem;
            padding: .75rem;
            background: #fff;
        }

        .kop-preview img {
            display: block;
            max-width: 100%;
            height: auto;
        }

        .kop-teks {
            font-family: 'Times New Roman', Times, serif;
            font-size: .9rem;
            line-height: 1.35;
            border-bottom: 2px solid #333;
            padding-bottom: .4rem;
        }

        .kop-teks-nama {
            font-size: 1.3rem;
            font-weight: bold;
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
    <script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.19.5/dist/jquery.validate.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        $(function() {
            $('#formPerusahaan').validate({
                rules: {
                    app_name: {
                        required: true,
                        maxlength: 255
                    },
                    app_tagline: {
                        maxlength: 255
                    },
                    nama_perusahaan: {
                        required: true,
                        minlength: 3,
                        maxlength: 255
                    },
                    alamat: {
                        maxlength: 1000
                    },
                    telepon: {
                        maxlength: 100
                    },
                    penanda_tangan: {
                        maxlength: 255
                    },
                    jabatan_penanda_tangan: {
                        maxlength: 255
                    },
                    nomor_kontrak: {
                        maxlength: 255
                    }
                },
                messages: {
                    app_name: {
                        required: "Nama aplikasi wajib diisi",
                        maxlength: "Nama aplikasi maksimal 255 karakter"
                    },
                    app_tagline: {
                        maxlength: "Keterangan aplikasi maksimal 255 karakter"
                    },
                    nama_perusahaan: {
                        required: "Nama perusahaan wajib diisi",
                        minlength: "Nama perusahaan minimal 3 karakter",
                        maxlength: "Nama perusahaan maksimal 255 karakter"
                    },
                    alamat: {
                        maxlength: "Alamat maksimal 1000 karakter"
                    },
                    telepon: {
                        maxlength: "Telepon maksimal 100 karakter"
                    },
                    penanda_tangan: {
                        maxlength: "Nama penanda tangan maksimal 255 karakter"
                    },
                    jabatan_penanda_tangan: {
                        maxlength: "Jabatan penanda tangan maksimal 255 karakter"
                    },
                    nomor_kontrak: {
                        maxlength: "Nomor kontrak maksimal 255 karakter"
                    }
                },
                errorElement: 'span',
                errorPlacement: function(error, element) {
                    error.addClass('invalid-feedback');
                    error.insertAfter(element);
                },
                highlight: function(el) {
                    $(el).addClass('is-invalid').removeClass('is-valid');
                },
                unhighlight: function(el) {
                    $(el).removeClass('is-invalid').addClass('is-valid');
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

    @if (session('info'))
        <script>
            Swal.fire({
                icon: 'info',
                title: 'Informasi',
                text: @json(session('info')),
                showConfirmButton: true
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
