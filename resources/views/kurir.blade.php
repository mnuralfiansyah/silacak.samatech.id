<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
    <title>Form Pengiriman - Kurir Mobile</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@5.15.4/css/all.min.css">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">

    <style>
        body {
            font-family: 'Inter', system-ui, -apple-system, Arial, sans-serif;
            background: #f4f6f9;
            min-height: 100vh;
        }

        .font-weight-semibold {
            font-weight: 600;
        }

        .main-header {
            position: sticky;
            top: 0;
            background: rgba(255, 255, 255, 0.98);
            border-bottom: 1px solid #eef1f6;
            backdrop-filter: blur(8px);
            z-index: 1050;
            transition: box-shadow 0.2s ease;
        }

        .main-header .navbar-brand {
            font-weight: 700;
            letter-spacing: 0.01em;
        }

        .content-wrapper {
            background: #f4f6f9;
        }

        .card {
            border-radius: 14px;
            border: none;
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.06);
        }

        .card-header {
            background: transparent;
            border-bottom: none;
        }

        .form-group label {
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 0.75rem;
            font-size: 1rem;
        }

        .form-control {
            border-radius: 8px;
            border: 1px solid #d0d6e4;
            padding: 0.75rem 1rem;
            font-size: 1rem;
            transition: border-color 0.2s ease;
        }

        .form-control:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .photo-upload-area {
            border: 2px dashed #2563eb;
            border-radius: 14px;
            padding: 2.5rem 1rem;
            text-align: center;
            background: #2563eb;
            color: white;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .photo-upload-area:hover {
            background: #1d4ed8;
        }

        .photo-upload-area i {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        .photo-upload-area p {
            margin: 0;
            font-size: 1.1rem;
            font-weight: 600;
        }

        .photo-upload-area span {
            display: block;
            margin-top: 0.35rem;
            font-size: 0.85rem;
            font-weight: 500;
            opacity: 0.85;
        }

        .photo-input {
            display: none;
        }

        .image-preview-wrapper {
            margin-top: 1.25rem;
        }

        .image-preview-title {
            font-weight: 600;
            font-size: 0.95rem;
            margin-bottom: 0.5rem;
            color: #1f2937;
        }

        .image-preview-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.85rem;
        }

        .image-preview-item {
            position: relative;
            border-radius: 12px;
            overflow: hidden;
            background: #fff;
            box-shadow: 0 12px 24px rgba(15, 23, 42, 0.12);
        }

        .image-preview-item img {
            display: block;
            width: 100%;
            height: 96px;
            object-fit: cover;
        }

        .image-preview-item .image-name {
            padding: 0.4rem 0.55rem;
            font-size: 0.72rem;
            font-weight: 600;
            color: #1f2937;
            background: rgba(255, 255, 255, 0.92);
            white-space: nowrap;
            text-overflow: ellipsis;
            overflow: hidden;
        }

        .image-preview-item::after {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: inherit;
            border: 2px solid rgba(37, 99, 235, 0.28);
            pointer-events: none;
        }

        .image-preview-item .btn-remove-image {
            position: absolute;
            top: 6px;
            right: 6px;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: rgba(15, 23, 42, 0.8);
            color: #fff;
            border: none;
            font-size: 0.85rem;
            line-height: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background 0.2s ease;
            box-shadow: 0 6px 16px rgba(15, 23, 42, 0.35);
        }

        .image-preview-item .btn-remove-image:hover {
            background: rgba(220, 38, 38, 0.85);
        }

        .button-group {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }

        .btn {
            border-radius: 8px;
            font-weight: 600;
            padding: 0.75rem 1.5rem;
            font-size: 1rem;
            transition: all 0.2s ease;
            flex: 1;
        }

        .btn-primary {
            background: #2563eb;
            color: white;
            border: none;
        }

        .btn-primary:hover {
            background: #1d4ed8;
            box-shadow: 0 10px 28px rgba(37, 99, 235, 0.25);
        }

        .btn-secondary {
            background: white;
            color: #1f2937;
            border: 1px solid #d0d6e4;
        }

        .btn-secondary:hover {
            background: #f9fafb;
        }

        .container-mobile {
            max-width: 520px;
            margin: 0 auto;
        }

        .shipment-header {
            background: #fff;
            padding: 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
        }

        .shipment-header h5 {
            margin: 0 0 0.5rem 0;
            font-size: 1rem;
            color: #6b7280;
        }

        .shipment-header h3 {
            margin: 0 0 0.5rem 0;
            font-size: 1.5rem;
            font-weight: 700;
            color: #1f2937;
        }

        .shipment-header small {
            color: #9ca3af;
        }

        @media (max-width: 576px) {
            .button-group {
                flex-direction: column;
            }
        }
    </style>
</head>

<body class="hold-transition layout-top-nav">
    <div class="wrapper">
        <!-- Top Navbar -->
        <nav class="main-header navbar navbar-expand navbar-white navbar-light">
            <div class="container container-mobile align-items-center">
                <a class="navbar-brand d-flex align-items-center" href="#">
                    <i class="fas fa-shipping-fast mr-2 text-primary"></i>
                    <span class="font-weight-semibold">Kurir Mobile</span>
                </a>

                <div class="ml-auto d-flex align-items-center">
                    <ul class="navbar-nav flex-row align-items-center">
                        <li class="nav-item mr-2">
                            <a href="#" class="nav-link"><i class="fas fa-bell"></i></a>
                        </li>
                        <li class="nav-item dropdown">
                            <a href="#" class="nav-link d-flex align-items-center" data-toggle="dropdown">
                                <i class="fas fa-user-circle fa-lg"></i>
                            </a>
                            <div class="dropdown-menu dropdown-menu-right">
                                <a class="dropdown-item" href="#">
                                    <i class="fas fa-id-badge text-primary"></i> Profil
                                </a>
                                <div class="dropdown-divider"></div>
                                <button type="submit" class="dropdown-item text-danger">
                                    <i class="fas fa-sign-out-alt"></i> Logout
                                </button>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>

        <!-- Content Wrapper -->
        <div class="content-wrapper">
            <div class="content pt-4 pb-5">
                <div class="container container-mobile">

          

                    <!-- Form Card -->
                    <div class="card">

                      <div class="card-header">
                        <h5>Detail Pengiriman</h5>
                        <h3>SLBN Samarinda Ulu (#1211001)</h3>
                        <small>Jl. Soekarno</small>
                        <hr>
                      </div>
                        <div class="card-body p-4">
                            <form id="deliveryForm">
                                <!-- Nama Penerima -->
                                <div class="form-group">
                                    <label for="namaPenerima">Nama Penerima</label>
                                    <input type="text" class="form-control" id="namaPenerima" placeholder="Masukkan nama penerima" required>
                                </div>

                                <!-- Nomor HP Penerima -->
                                <div class="form-group">
                                    <label for="nomorHpPenerima">Nomor HP Penerima</label>
                                    <input type="tel" class="form-control" id="nomorHpPenerima" placeholder="Masukkan nomor HP" required>
                                </div>

                                <!-- Nama Kepala Sekolah -->
                                <div class="form-group">
                                    <label for="namaKepala">Nama Kepala Sekolah</label>
                                    <input type="text" class="form-control" id="namaKepala" placeholder="Masukkan nama kepala sekolah" required>
                                </div>

                                <!-- Nomor HP Kepala Sekolah -->
                                <div class="form-group">
                                    <label for="nomorHpKepala">Nomor HP Kepala Sekolah</label>
                                    <input type="tel" class="form-control" id="nomorHpKepala" placeholder="Masukkan nomor HP" required>
                                </div>

                                <!-- Photo Upload -->
                                <div class="form-group">
                                    <label>Foto Bukti Pengiriman</label>
                                    <div class="photo-upload-area" id="photoUploadArea">
                                        <i class="fas fa-camera"></i>
                                        <p>Ambil / Pilih Foto</p>
                                        <span>Pilih lebih dari satu foto (hanya gambar)</span>
                                    </div>
                                    <input type="file" class="photo-input" id="photoInput" accept="image/*" capture="environment" multiple>

                                    <div id="photoPreviewWrapper" class="image-preview-wrapper d-none">
                                        <div class="image-preview-title">Foto Terpilih</div>
                                        <div id="photoPreviewGrid" class="image-preview-grid"></div>
                                    </div>
                                </div>

                                <!-- Buttons -->
                                <div class="button-group">
                                    <button type="button" class="btn btn-secondary" id="btnCancel">Batal</button>
                                    <button type="submit" class="btn btn-primary" id="btnSubmit">Konfirmasi Pengiriman</button>
                                </div>
                            </form>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/jquery@3.6.4/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        (function($) {
            var previewObjectUrls = [];
            var $photoInput = $('#photoInput');
            var $photoPreviewWrapper = $('#photoPreviewWrapper');
            var $photoPreviewGrid = $('#photoPreviewGrid');
            var selectedFiles = [];

            function resetPreview() {
                clearPreviewUI();
                selectedFiles = [];
                updateNativeFileInput();
                $photoPreviewWrapper.addClass('d-none');
            }

            function clearPreviewUI() {
                previewObjectUrls.forEach(function(url) {
                    URL.revokeObjectURL(url);
                });
                previewObjectUrls = [];
                $photoPreviewGrid.empty();
            }

            function refreshPreview() {
                clearPreviewUI();
                if (!selectedFiles.length) {
                    $photoPreviewWrapper.addClass('d-none');
                    return;
                }

                selectedFiles.forEach(function(file, index) {
                    var objectUrl = URL.createObjectURL(file);
                    previewObjectUrls.push(objectUrl);

                    var $item = $('<div class="image-preview-item"></div>');
                    var $removeBtn = $('<button type="button" class="btn-remove-image" aria-label="Hapus foto">&times;</button>')
                        .data('index', index);
                    var $img = $('<img>', {
                        src: objectUrl,
                        alt: file.name
                    });
                    var $name = $('<div class="image-name"></div>').text(file.name);

                    $item.append($removeBtn).append($img).append($name);
                    $photoPreviewGrid.append($item);
                });

                $photoPreviewWrapper.removeClass('d-none');
            }

            function filesAreEqual(fileA, fileB) {
                return fileA.name === fileB.name &&
                    fileA.size === fileB.size &&
                    fileA.type === fileB.type &&
                    fileA.lastModified === fileB.lastModified;
            }

            function updateNativeFileInput() {
                if (!$photoInput.length || !$photoInput[0]) {
                    return;
                }

                if (typeof $photoInput[0].value !== 'undefined') {
                    $photoInput[0].value = '';
                }

                if (typeof DataTransfer !== 'undefined') {
                    var dataTransfer = new DataTransfer();
                    selectedFiles.forEach(function(file) {
                        dataTransfer.items.add(file);
                    });
                    $photoInput[0].files = dataTransfer.files;
                } else {
                    if (selectedFiles.length) {
                        console.warn('Browser tidak mendukung DataTransfer, file input tidak dapat diperbarui otomatis.');
                    }
                }
                if (!selectedFiles.length) {
                    $photoInput.val('');
                }
            }

            // Photo upload handler
            $('#photoUploadArea').on('click', function() {
                $photoInput.trigger('click');
            });

            $photoInput.on('change', function(e) {
                var files = Array.from(e.target.files || []);
                if (!files.length) {
                    updateNativeFileInput();
                    return;
                }

                var imageFiles = [];
                var invalidFound = false;
                var duplicateFound = false;

                files.forEach(function(file) {
                    if (file && file.type && file.type.toLowerCase().startsWith('image/')) {
                        var alreadyExists = selectedFiles.some(function(existing) {
                            return filesAreEqual(existing, file);
                        });
                        if (alreadyExists) {
                            duplicateFound = true;
                            return;
                        }
                        imageFiles.push(file);
                    } else {
                        invalidFound = true;
                    }
                });

                if (!imageFiles.length) {
                    updateNativeFileInput();

                    if (invalidFound && duplicateFound) {
                        Swal.fire({
                            icon: 'info',
                            title: 'Foto Tidak Ditambahkan',
                            text: 'Beberapa file bukan gambar dan sisanya sudah ada di daftar.'
                        });
                    } else if (invalidFound) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Format Tidak Didukung',
                            text: 'Hanya gambar dengan format JPEG, PNG, atau HEIC yang diperbolehkan.'
                        });
                    } else if (duplicateFound) {
                        Swal.fire({
                            icon: 'info',
                            title: 'Foto Sudah Ada',
                            text: 'Semua foto yang dipilih sudah ada di daftar.'
                        });
                    }
                    return;
                }

                if (invalidFound) {
                    Swal.fire({
                        icon: 'info',
                        title: 'Beberapa File Dilewati',
                        text: 'File non-gambar akan diabaikan secara otomatis.'
                    });
                }

                if (duplicateFound) {
                    Swal.fire({
                        icon: 'info',
                        title: 'Foto Duplikat Diabaikan',
                        text: 'Sebagian foto sudah ada pada daftar dan tidak ditambahkan lagi.'
                    });
                }

                imageFiles.forEach(function(file) {
                    selectedFiles.push(file);
                });

                updateNativeFileInput();
                refreshPreview();
            });

            $photoPreviewGrid.on('click', '.btn-remove-image', function() {
                var index = Number($(this).data('index'));
                if (Number.isNaN(index)) {
                    return;
                }

                if (index >= 0 && index < selectedFiles.length) {
                    selectedFiles.splice(index, 1);
                    updateNativeFileInput();
                    refreshPreview();
                    if (!selectedFiles.length) {
                        $photoPreviewWrapper.addClass('d-none');
                    }
                }
            });

            // Form submit
            $('#deliveryForm').on('submit', function(e) {
                e.preventDefault();
                
                var namaPenerima = $('#namaPenerima').val();
                var nomorHpPenerima = $('#nomorHpPenerima').val();
                var namaKepala = $('#namaKepala').val();
                var nomorHpKepala = $('#nomorHpKepala').val();

                var photoCount = selectedFiles.length;

                if (!namaPenerima || !nomorHpPenerima || !namaKepala || !nomorHpKepala) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Data Belum Lengkap',
                        text: 'Silakan isi semua field terlebih dahulu'
                    });
                    return;
                }

                if (!photoCount) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Foto Belum Dipilih',
                        text: 'Mohon unggah minimal satu foto bukti pengiriman.'
                    });
                    return;
                }

                Swal.fire({
                    icon: 'success',
                    title: 'Pengiriman Dikonfirmasi!',
                    text: 'Data pengiriman beserta ' + photoCount + ' foto telah berhasil disiapkan.',
                    confirmButtonText: 'OK'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Reset form atau redirect ke halaman sebelumnya
                        resetPreview();
                        $('#deliveryForm')[0].reset();
                        location.href = '#'; // Ubah sesuai kebutuhan
                    }
                });
            });

            // Cancel button
            $('#btnCancel').on('click', function() {
                Swal.fire({
                    title: 'Batalkan Pengiriman?',
                    text: 'Data yang sudah diisi akan hilang',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Batalkan',
                    cancelButtonText: 'Tidak'
                }).then((result) => {
                    if (result.isConfirmed) {
                        resetPreview();
                        history.back();
                    }
                });
            });

            // Init state
            refreshPreview();
        })(jQuery);
    </script>
</body>

</html>
