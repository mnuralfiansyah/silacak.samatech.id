@extends('layouts.app')

@section('title', 'Tambah Barang')

@section('content')
    <div class="content-wrapper">
        <!-- Content Header -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">
                            <i class="fas fa-plus-circle text-primary"></i> Tambah Barang
                        </h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i>
                                    Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('barangs.index') }}">Barang</a></li>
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
                        <div class="card card-primary card-outline elevation-3">
                            <div class="card-header bg-gradient-primary">
                                <h3 class="card-title">
                                    <i class="fas fa-edit"></i> Form Tambah Barang Baru
                                </h3>
                            </div>

                            <form action="{{ route('barangs.store') }}" method="POST" id="formBarang"
                                enctype="multipart/form-data">
                                @csrf

                                <div class="card-body">
                                    <!-- Kode Barang -->
                                    <div class="form-group">
                                        <label for="kode_barang"><i class="fas fa-barcode text-primary"></i> Kode
                                            Barang</label>
                                        <div class="input-group input-group-lg">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text"><i class="fas fa-tag"></i></span>
                                            </div>
                                            <input type="text"
                                                class="form-control @error('kode_barang') is-invalid @enderror"
                                                id="kode_barang" name="kode_barang"
                                                placeholder="Masukkan kode barang (Optional)"
                                                value="{{ old('kode_barang') }}">
                                            <div class="input-group-append">
                                                <button class="btn btn-primary" type="button" id="btnGenerateKode"
                                                    title="Generate Kode Otomatis">
                                                    <i class="fas fa-magic"></i> Generate
                                                </button>
                                            </div>
                                            @error('kode_barang')
                                                <span class="invalid-feedback d-block">{{ $message }}</span>
                                            @enderror
                                        </div>
                                        <small class="form-text text-muted">
                                            <i class="fas fa-info-circle"></i> Klik tombol Generate untuk membuat kode
                                            otomatis
                                        </small>
                                    </div>

                                    <!-- Nama Barang -->
                                    <div class="form-group">
                                        <label for="nama_barang">
                                            <i class="fas fa-box text-success"></i> Nama Barang <span
                                                class="text-danger">*</span>
                                        </label>
                                        <div class="input-group input-group-lg">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text"><i class="fas fa-cube"></i></span>
                                            </div>
                                            <input type="text"
                                                class="form-control @error('nama_barang') is-invalid @enderror"
                                                id="nama_barang" name="nama_barang"
                                                placeholder="Contoh: Pensil 2B Faber Castell"
                                                value="{{ old('nama_barang') }}" required>
                                            @error('nama_barang')
                                                <span class="invalid-feedback d-block">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <!-- Satuan -->
                                            <div class="form-group">
                                                <label for="satuan">
                                                    <i class="fas fa-balance-scale text-info"></i> Satuan
                                                </label>
                                                <select class="form-control select2 @error('satuan') is-invalid @enderror"
                                                    id="satuan" name="satuan"
                                                    data-placeholder="-- Pilih Satuan Barang --" style="width: 100%;">
                                                    <option value=""></option>
                                                    @foreach ($satuan as $s)
                                                        <option value="{{ $s }}"
                                                            {{ old('satuan') == $s ? 'selected' : '' }}>
                                                            {{ strtoupper($s) }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                @error('satuan')
                                                    <span class="invalid-feedback d-block">{{ $message }}</span>
                                                @enderror
                                            </div>
                                        </div>
                                        @can('harga.barangs')
                                            <div class="col-md-6">
                                                <!-- Harga -->
                                                <div class="form-group">
                                                    <label for="harga"><i class="fas fa-money-bill-wave text-success"></i>
                                                        Harga</label>
                                                    <div class="input-group input-group-lg">
                                                        <div class="input-group-prepend">
                                                            <span class="input-group-text">Rp</span>
                                                        </div>
                                                        <input type="text"
                                                            class="form-control @error('harga') is-invalid @enderror"
                                                            id="harga" name="harga" placeholder="0"
                                                            value="{{ old('harga') }}">
                                                    </div>
                                                    @error('harga')
                                                        <span class="invalid-feedback d-block">{{ $message }}</span>
                                                    @enderror
                                                </div>
                                            </div>
                                        @endcan
                                    </div>

                                    @include('master.barang._kategori_gender')

                                    <!-- Deskripsi -->
                                    <div class="form-group">
                                        <label for="deskripsi"><i class="fas fa-align-left text-warning"></i>
                                            Deskripsi</label>
                                        <textarea class="form-control @error('deskripsi') is-invalid @enderror" id="deskripsi" name="deskripsi" rows="4"
                                            placeholder="Masukkan deskripsi detail barang seperti spesifikasi, warna, ukuran, dll (Optional)">{{ old('deskripsi') }}</textarea>
                                        @error('deskripsi')
                                            <span class="invalid-feedback d-block">{{ $message }}</span>
                                        @enderror
                                    </div>

                                    <!-- Divider dengan style -->
                                    <div class="row">
                                        <div class="col-12">
                                            <hr class="border-primary" style="border-width: 2px;">
                                        </div>
                                    </div>

                                    <!-- Detail Spesifikasi & Foto -->
                                    <div class="row mb-3">
                                        <div class="col-md-8">
                                            <h4 class="text-primary">
                                                <i class="fas fa-list-ul"></i> Detail Spesifikasi & Foto
                                            </h4>
                                            <p class="text-muted mb-0">Tambahkan spesifikasi barang beserta foto-fotonya
                                                untuk detail produk yang lebih lengkap</p>
                                        </div>
                                        <div class="col-md-4 text-right">
                                            <button type="button" class="btn btn-info btn-lg elevation-2"
                                                id="btnAddSpesifikasi">
                                                <i class="fas fa-plus-circle"></i> Tambah Spesifikasi
                                            </button>
                                        </div>
                                    </div>

                                    <div id="containerSpesifikasi">
                                        <!-- Spesifikasi akan ditambahkan di sini -->
                                    </div>

                                    <!-- Info jika belum ada spesifikasi -->
                                    <div id="emptyStateSpesifikasi" class="text-center py-5">
                                        <i class="fas fa-clipboard-list fa-4x text-muted mb-3"></i>
                                        <h5 class="text-muted">Belum ada spesifikasi ditambahkan</h5>
                                        <p class="text-muted">Klik tombol "Tambah Spesifikasi" untuk mulai menambahkan
                                            detail produk</p>
                                    </div>
                                </div>

                                <div class="card-footer bg-light">
                                    <div class="row">
                                        <div class="col-md-6 mb-2">
                                            <button type="submit" class="btn btn-success btn-lg btn-block elevation-2">
                                                <i class="fas fa-save"></i> Simpan Data Barang
                                            </button>
                                        </div>
                                        <div class="col-md-3 col-6 mb-2">
                                            <button type="reset" class="btn btn-warning btn-lg btn-block">
                                                <i class="fas fa-redo"></i> Reset
                                            </button>
                                        </div>
                                        <div class="col-md-3 col-6 mb-2">
                                            <a href="{{ route('barangs.index') }}"
                                                class="btn btn-secondary btn-lg btn-block">
                                                <i class="fas fa-times"></i> Batal
                                            </a>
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
    <!-- Select2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/@ttskch/select2-bootstrap4-theme@1.5.2/dist/select2-bootstrap4.min.css">

    <style>
        /* Minimal custom CSS - hanya yang benar-benar diperlukan */

        /* Image Preview Grid */
        .image-preview-container {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 10px;
        }

        .image-preview-item {
            position: relative;
            width: 120px;
            height: 120px;
            border-radius: 0.25rem;
            overflow: hidden;
        }

        .image-preview-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .btn-remove-image {
            position: absolute;
            top: 5px;
            right: 5px;
            width: 28px;
            height: 28px;
            padding: 0;
            border-radius: 50%;
            line-height: 1;
            font-size: 12px;
            z-index: 10;
        }

        /* Smooth transition untuk card */
        .card-spec {
            transition: all 0.3s ease;
        }

        .card-spec:hover {
            transform: translateY(-2px);
        }

        /* Hide empty state when cards exist */
        .has-specs #emptyStateSpesifikasi {
            display: none;
        }
    </style>
@endpush

@push('js')
    <!-- Select2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <!-- jQuery Validation -->
    <script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.19.5/dist/jquery.validate.min.js"></script>

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        $(document).ready(function() {
            // Select2 init
            $('.select2').select2({
                theme: 'bootstrap4',
                allowClear: true,
                width: '100%'
            });

            // Generate Kode Barang
            $('#btnGenerateKode').on('click', function() {
                const timestamp = Date.now();
                const random = Math.floor(Math.random() * 10);
                const kode = 'BRG-' + timestamp + '-' + random;
                $('#kode_barang').val(kode).trigger('change');

                const $btn = $(this);
                const originalHtml = $btn.html();
                $btn.html('<i class="fas fa-check"></i> Berhasil!').removeClass('btn-primary').addClass(
                    'btn-success');
                setTimeout(() => {
                    $btn.html(originalHtml).removeClass('btn-success').addClass('btn-primary');
                }, 1500);
            });

            // Uppercase untuk kode barang
            $('#kode_barang').on('input', function() {
                this.value = this.value.toUpperCase();
            });

            // SPESIFIKASI MANAGEMENT
            let specIndex = 0;

            // Colors for cards
            const cardColors = ['primary', 'info', 'success', 'warning', 'indigo', 'purple'];

            // Template untuk satu spesifikasi dengan card
            function createSpecTemplate(index) {
                const colorIndex = index % cardColors.length;
                const color = cardColors[colorIndex];

                return `
                <div class="card card-${color} card-outline elevation-2 card-spec" data-spec-index="${index}" style="animation: fadeInUp 0.5s;">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-clipboard-list"></i> <strong>Spesifikasi #<span class="spec-num">${index + 1}</span></strong>
                        </h3>
                        <div class="card-tools">
                            <button type="button" class="btn btn-tool btn-remove-spec" data-index="${index}" title="Hapus Spesifikasi">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="form-group">
                            <label><i class="fas fa-file-alt"></i> Detail Spesifikasi <span class="text-danger">*</span></label>
                            <textarea name="spesifikasi[${index}][detail]" 
                                      class="form-control spec-detail" 
                                      rows="4"
                                      placeholder="Contoh:&#10;• Warna: Merah&#10;• Ukuran: XL&#10;• Material: Stainless Steel&#10;• Berat: 500 gram"
                                      required></textarea>
                        </div>

                        <div class="form-group mb-2">
                            <label><i class="fas fa-images"></i> Foto Spesifikasi (Multiple)</label>
                            <div class="custom-file">
                                <input type="file" 
                                       class="custom-file-input spec-photos" 
                                       id="specPhotos${index}" 
                                       name="spesifikasi[${index}][photos][]"
                                       accept="image/*"
                                       multiple
                                       data-spec-index="${index}">
                                <label class="custom-file-label" for="specPhotos${index}">
                                    <i class="fas fa-cloud-upload-alt"></i> Pilih foto (bisa lebih dari 1)
                                </label>
                            </div>
                            <small class="form-text text-muted">
                                <i class="fas fa-info-circle"></i> Format: JPG, PNG, JPEG (Max 2MB per file)
                            </small>
                        </div>

                        <div class="image-preview-container" id="previewContainer${index}">
                            <!-- Preview images akan muncul di sini -->
                        </div>
                    </div>
                </div>
            `;
            }

            // Tambah Spesifikasi Baru
            $('#btnAddSpesifikasi').on('click', function() {
                const $newSpec = $(createSpecTemplate(specIndex));
                $('#containerSpesifikasi').append($newSpec);
                $('#containerSpesifikasi').addClass('has-specs');

                initFileInput(specIndex);
                specIndex++;
                updateSpecNumbers();

                // Scroll to new card
                $('html, body').animate({
                    scrollTop: $newSpec.offset().top - 100
                }, 500);
            });

            // Hapus Spesifikasi
            $(document).on('click', '.btn-remove-spec', function() {
                const $card = $(this).closest('.card-spec');

                Swal.fire({
                    title: 'Hapus Spesifikasi?',
                    text: "Data spesifikasi dan foto akan dihapus!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: '<i class="fas fa-trash"></i> Ya, Hapus!',
                    cancelButtonText: '<i class="fas fa-times"></i> Batal',
                    buttonsStyling: true,
                    customClass: {
                        confirmButton: 'btn btn-danger btn-lg mr-2',
                        cancelButton: 'btn btn-secondary btn-lg'
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        $card.fadeOut(300, function() {
                            $(this).remove();
                            updateSpecNumbers();

                            // Check if no more specs
                            if ($('.card-spec').length === 0) {
                                $('#containerSpesifikasi').removeClass('has-specs');
                            }

                            Swal.fire({
                                icon: 'success',
                                title: 'Terhapus!',
                                text: 'Spesifikasi berhasil dihapus',
                                timer: 1500,
                                showConfirmButton: false
                            });
                        });
                    }
                });
            });

            // Update nomor spesifikasi
            function updateSpecNumbers() {
                $('.card-spec').each(function(index) {
                    $(this).find('.spec-num').text(index + 1);
                });
            }

            // Initialize file input handler
            function initFileInput(index) {
                const fileInput = $(`#specPhotos${index}`);
                const previewContainer = $(`#previewContainer${index}`);
                let selectedFiles = [];

                fileInput.on('change', function(e) {
                    const files = Array.from(e.target.files);

                    files.forEach(file => {
                        // Validasi ukuran file (max 2MB)
                        if (file.size > 2 * 1024 * 1024) {
                            Swal.fire({
                                icon: 'warning',
                                title: 'File Terlalu Besar',
                                text: `${file.name} melebihi 2MB`,
                                timer: 2000,
                                toast: true,
                                position: 'top-end',
                                showConfirmButton: false
                            });
                            return;
                        }

                        // Validasi tipe file
                        if (!file.type.match('image.*')) {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Bukan File Gambar',
                                text: `${file.name} bukan file gambar`,
                                timer: 2000,
                                toast: true,
                                position: 'top-end',
                                showConfirmButton: false
                            });
                            return;
                        }

                        selectedFiles.push(file);
                        displayImagePreview(file, index, selectedFiles.length - 1);
                    });

                    updateFileInputLabel(index, selectedFiles.length);
                });

                fileInput.data('selectedFiles', selectedFiles);
            }

            // Display image preview
            function displayImagePreview(file, specIndex, fileIndex) {
                const reader = new FileReader();

                reader.onload = function(e) {
                    const previewHtml = `
                    <div class="image-preview-item border shadow-sm" data-file-index="${fileIndex}" style="animation: zoomIn 0.3s;">
                        <img src="${e.target.result}" alt="Preview">
                        <button type="button" class="btn btn-danger btn-sm btn-remove-image" data-spec-index="${specIndex}" data-file-index="${fileIndex}">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                `;
                    $(`#previewContainer${specIndex}`).append(previewHtml);
                };

                reader.readAsDataURL(file);
            }

            // Remove image from preview
            $(document).on('click', '.btn-remove-image', function() {
                const specIndex = $(this).data('spec-index');
                const fileIndex = $(this).data('file-index');
                const fileInput = $(`#specPhotos${specIndex}`);
                let selectedFiles = fileInput.data('selectedFiles') || [];

                selectedFiles.splice(fileIndex, 1);
                fileInput.data('selectedFiles', selectedFiles);

                $(this).closest('.image-preview-item').fadeOut(200, function() {
                    $(this).remove();
                    updateFileInputLabel(specIndex, selectedFiles.length);
                });
            });

            // Update file input label
            function updateFileInputLabel(specIndex, count) {
                const label = $(`label[for="specPhotos${specIndex}"]`);
                if (count === 0) {
                    label.html('<i class="fas fa-cloud-upload-alt"></i> Pilih foto (bisa lebih dari 1)');
                } else if (count === 1) {
                    label.html('<i class="fas fa-check-circle text-success"></i> 1 foto dipilih');
                } else {
                    label.html(`<i class="fas fa-check-circle text-success"></i> ${count} foto dipilih`);
                }
            }

            // Format harga: ketik 1000 => tampil 1.000, submit => 1000
            function formatThousands(id) {
                const $el = $(id);
                $el.on('input', function() {
                    const digits = (this.value || '').replace(/[^0-9]/g, '');
                    if (!digits) {
                        this.value = '';
                        return;
                    }
                    this.value = Number(digits).toLocaleString('id-ID');
                });
            }
            formatThousands('#harga');

            // On submit, kirim hanya digit
            $('#formBarang').on('submit', function() {
                const $harga = $('#harga');
                if ($harga.length) {
                    const raw = ($harga.val() || '').replace(/[^0-9]/g, '');
                    $harga.val(raw);
                }
            });



            // Handle form submission
            $('#formBarang').on('submit', function(e) {
                $('.spec-photos').each(function() {
                    const selectedFiles = $(this).data('selectedFiles') || [];

                    if (selectedFiles.length > 0) {
                        const dt = new DataTransfer();
                        selectedFiles.forEach(file => dt.items.add(file));
                        this.files = dt.files;
                    }
                });
            });

            // jQuery Validate
            $('#formBarang').validate({
                rules: {
                    nama_barang: {
                        required: true,
                        minlength: 3,
                        maxlength: 255
                    },
                    kode_barang: {
                        maxlength: 255
                    },
                    deskripsi: {
                        maxlength: 1000
                    }
                },
                messages: {
                    nama_barang: {
                        required: "Nama barang wajib diisi",
                        minlength: "Nama barang minimal 3 karakter",
                        maxlength: "Nama barang maksimal 255 karakter"
                    },
                    kode_barang: {
                        maxlength: "Kode barang maksimal 255 karakter"
                    },
                    deskripsi: {
                        maxlength: "Deskripsi maksimal 1000 karakter"
                    }
                },
                errorElement: 'span',
                errorPlacement: function(error, element) {
                    error.addClass('invalid-feedback');
                    if (element.hasClass('select2-hidden-accessible')) {
                        error.insertAfter(element.next('.select2-container'));
                    } else if (element.closest('.input-group').length) {
                        error.insertAfter(element.closest('.input-group'));
                    } else if (element.hasClass('custom-file-input')) {
                        error.insertAfter(element.closest('.custom-file'));
                    } else {
                        error.insertAfter(element);
                    }
                },
                highlight: function(el) {
                    $(el).addClass('is-invalid').removeClass('is-valid');
                },
                unhighlight: function(el) {
                    $(el).removeClass('is-invalid').addClass('is-valid');
                }
            });

            // Reset form handler
            $('button[type="reset"]').on('click', function() {
                Swal.fire({
                    title: 'Reset Form?',
                    text: "Semua data yang diisi akan dihapus!",
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#f39c12',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: '<i class="fas fa-redo"></i> Ya, Reset!',
                    cancelButtonText: '<i class="fas fa-times"></i> Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $('#containerSpesifikasi').empty().removeClass('has-specs');
                        specIndex = 0;
                        $('#formBarang')[0].reset();
                        $('.select2').val(null).trigger('change');
                    }
                });
                return false;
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
