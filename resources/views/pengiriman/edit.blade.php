<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Form Pengiriman - {{ \App\Models\Setting::appName() }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@5.15.4/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">

    <style>
        body {
            font-family: 'Inter', system-ui, -apple-system, Arial, sans-serif;
            background: #f4f6f9;
            min-height: 100vh;
        }
        .font-weight-semibold { font-weight: 600; }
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
        .content-wrapper { background: #f4f6f9; }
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
        .photo-upload-area:hover { background: #1d4ed8; }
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
        .photo-input { display: none; }
        .photo-counter {
            margin-top: 0.75rem;
            padding: 0.55rem 0.85rem;
            border-radius: 10px;
            font-size: 0.85rem;
            font-weight: 600;
            text-align: center;
            background: #fff7e6;
            color: #b45309;
        }
        .photo-counter.is-cukup {
            background: #e8f7ee;
            color: #15803d;
        }
        .image-preview-wrapper { margin-top: 1.25rem; }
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
        .btn-secondary:hover { background: #f9fafb; }
        .container-mobile {
            max-width: 520px;
            margin: 0 auto;
        }
        @media (max-width: 576px) {
            .button-group { flex-direction: column; }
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
                    {{-- Menu akun hanya untuk user yang login. Kurir yang masuk lewat
                         scan QR tidak punya akun, jadi Profil/Logout disembunyikan. --}}
                    @auth
                    <ul class="navbar-nav flex-row align-items-center">
                        <li class="nav-item mr-2">
                            <a href="#" class="nav-link"><i class="fas fa-bell"></i></a>
                        </li>
                        <li class="nav-item dropdown">
                            <a href="#" class="nav-link d-flex align-items-center" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="fas fa-user-circle fa-lg"></i>
                            </a>
                            <div class="dropdown-menu dropdown-menu-right user-menu-dropdown">
                                <a class="dropdown-item" href="{{route('profil_kurir.index')}}">
                                <i class="fas fa-id-badge text-primary"></i> Profil
                                </a>
                                <div class="dropdown-divider"></div>
                                <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger">
                                    <i class="fas fa-sign-out-alt"></i> Logout
                                </button>
                                </form>
                            </div>
                        </li>
                    </ul>
                    @endauth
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
                            <h3>{{ $shipment->nama_customer ?? 'N/A' }} (#{{ $shipment->nomor_surat_jalan ?? 'N/A' }})</h3>
                            <small>{{ $shipment->alamat_customer ?? 'Alamat tidak tersedia' }}</small>
                            @if (isset($anggotaGabungan) && $anggotaGabungan->isNotEmpty())
                                <div class="alert alert-info mt-2 mb-0 py-2 small">
                                    Dicetak gabungan. Konfirmasi ini sekaligus menyelesaikan surat jalan
                                    <strong>{{ $anggotaGabungan->pluck('nomor_surat_jalan')->implode(', ') }}</strong>.
                                </div>
                            @endif
                            <hr>
                        </div>
                        <div class="card-body p-4">
                            <form id="deliveryForm" enctype="multipart/form-data">
                                @csrf
                                @method('PUT')
                                
                                <!-- Nama Penerima -->
                                <div class="form-group">
                                    <label for="namaPenerima">Nama Penerima</label>
                                    <input type="text" class="form-control" id="namaPenerima" name="nama_penerima" placeholder="Masukkan nama penerima" required>
                                </div>

                                <div class="form-group">
                                    <label for="jabatanPenerima">Jabatan Penerima</label>
                                    <input type="text" class="form-control" id="jabatanPenerima" name="jabatan_penerima" placeholder="Masukkan jabatan penerima" required>
                                </div>

                                <!-- Nomor HP Penerima -->
                                <div class="form-group">
                                    <label for="nomorHpPenerima">Nomor HP Penerima</label>
                                    <input type="tel" class="form-control" id="nomorHpPenerima" pattern="^(08|628)[0-9]{9,11}$" name="nomor_hp_penerima" placeholder="Masukkan nomor HP 08xxxxxxxxxx" required>
                                </div>

                                <!-- Nama Kepala Sekolah -->
                                <div class="form-group">
                                    <label for="namaKepala">Nama Kepala Sekolah</label>
                                    <input type="text" class="form-control" id="namaKepala" name="nama_kepala" placeholder="Masukkan nama kepala sekolah " required>
                                </div>

                                <!-- Nomor HP Kepala Sekolah -->
                                <div class="form-group">
                                    <label for="nomorHpKepala">Nomor HP Kepala Sekolah</label>
                                    <input type="tel" class="form-control" id="nomorHpKepala" pattern="^(08|628)[0-9]{9,11}$" name="nomor_hp_kepala" placeholder="Masukkan nomor HP 08xxxxxxxxxx" required>
                                </div>

                                <!-- Hidden GPS Fields -->
                                <input type="hidden" id="latitude" name="latitude" required>
                                <input type="hidden" id="longitude" name="longitude" required>

                                <!-- Photo Upload -->
                                <div class="form-group">
                                    <label>Foto Bukti Pengiriman</label>
                                    <div class="photo-upload-area" id="photoUploadArea">
                                        <i class="fas fa-camera"></i>
                                        <p>Ambil / Pilih Foto</p>
                                        <span>1.Foto Wajah Penerima dan Barang</span>
                                        <span>2.Foto Barang dan Tulisan Sekolah</span>
                                    </div>
                                    {{-- Tanpa atribut capture, supaya HP menawarkan kamera maupun galeri. --}}
                                    <input type="file" class="photo-input" id="photoInput" name="photos[]" accept="image/*" multiple>

                                    <div id="photoCounter" class="photo-counter">
                                        <i class="fas fa-images mr-1"></i>
                                        <span id="photoCounterText">Belum ada foto, wajib 2 foto</span>
                                    </div>

                                    <div id="photoPreviewWrapper" class="image-preview-wrapper d-none">
                                        <div class="image-preview-title">Foto Terpilih</div>
                                        <div id="photoPreviewGrid" class="image-preview-grid"></div>
                                    </div>
                                </div>

                                <!-- Buttons -->
                                <div class="button-group">
                                    <button type="button" class="btn btn-secondary" id="btnCancel">Batal</button>
                                    <button type="submit" class="btn btn-primary" id="btnSubmit">
                                        <span class="btn-text">Konfirmasi Pengiriman</span>
                                        <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                                    </button>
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
            // Setup CSRF token untuk AJAX
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

            // ---- Penjaga sesi -------------------------------------------------
            // Mengisi form ini bisa lama (foto, GPS, tanda tangan). Tanpa
            // penjaga, session dan token CSRF-nya keburu kedaluwarsa dan submit
            // berakhir 419. Token diperbarui berkala dan sesaat sebelum kirim.
            var sesiUrl = '{{ route("pengiriman.sesi") }}';

            function pasangToken(token) {
                if (!token) { return; }
                $('meta[name="csrf-token"]').attr('content', token);
                $('input[name="_token"]').val(token);
                $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': token } });
            }

            function segarkanSesi() {
                return $.ajax({
                    url: sesiUrl,
                    type: 'GET',
                    dataType: 'json',
                    cache: false
                }).then(function (data) {
                    if (data) { pasangToken(data.token); }
                    return data;
                }, function () {
                    return null;
                });
            }

            setInterval(function () { segarkanSesi(); }, 4 * 60 * 1000);

            document.addEventListener('visibilitychange', function () {
                // Kembali dari aplikasi kamera / layar terkunci.
                if (!document.hidden) { segarkanSesi(); }
            });

            window.addEventListener('pageshow', function (e) {
                if (e.persisted) { segarkanSesi(); }
            });

            function keHalamanPin(pesan, tujuan) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Sesi Berakhir',
                    text: pesan || 'Silakan masukkan PIN kembali.',
                    confirmButtonText: 'Masukkan PIN'
                }).then(function () {
                    window.location.href = tujuan;
                });
            }

            // GPS Location Handler
            var locationObtained = false;

            function requestLocation() {
                if (!navigator.geolocation) {
                    Swal.fire({
                        icon: 'error',
                        title: 'GPS Tidak Didukung',
                        text: 'Browser Anda tidak mendukung fitur GPS'
                    });
                    return;
                }

                Swal.fire({
                    title: 'Mengakses Lokasi...',
                    html: 'Mohon tunggu sementara kami mendapatkan koordinat GPS Anda',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        var lat = position.coords.latitude;
                        var lng = position.coords.longitude;
                        
                        $('#latitude').val(lat);
                        $('#longitude').val(lng);
                        locationObtained = true;
                        
                        Swal.close();
                        
                       
                    },
                    function(error) {
                        Swal.close();
                        
                        var errorMessage = '';
                        switch(error.code) {
                            case error.PERMISSION_DENIED:
                                errorMessage = 'Anda menolak akses lokasi. Silakan aktifkan izin lokasi di pengaturan browser dan refresh halaman.';
                                break;
                            case error.POSITION_UNAVAILABLE:
                                errorMessage = 'Informasi lokasi tidak tersedia. Pastikan GPS aktif.';
                                break;
                            case error.TIMEOUT:
                                errorMessage = 'Waktu tunggu habis saat mencoba mendapatkan lokasi.';
                                break;
                            default:
                                errorMessage = 'Terjadi kesalahan saat mengakses lokasi.';
                        }
                        
                        Swal.fire({
                            icon: 'error',
                            title: 'Lokasi Diperlukan',
                            html: errorMessage + '<br><br><strong>Halaman akan di-refresh untuk mencoba lagi.</strong>',
                            confirmButtonText: 'Refresh Sekarang',
                            allowOutsideClick: false
                        }).then((result) => {
                            if (result.isConfirmed) {
                                window.location.reload();
                            }
                        });
                    },
                    {
                        enableHighAccuracy: true,
                        timeout: 10000,
                        maximumAge: 0
                    }
                );
            }

            // Request location on page load
            requestLocation();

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
                refreshCounter();
            }

            function clearPreviewUI() {
                previewObjectUrls.forEach(function(url) {
                    URL.revokeObjectURL(url);
                });
                previewObjectUrls = [];
                $photoPreviewGrid.empty();
            }

            // Wajib dua foto: satu wajah penerima bersama barang, satu barang
            // bersama tulisan sekolah. Angkanya ikut dipakai saat submit.
            var MIN_FOTO = 2;

            function refreshCounter() {
                var jumlah = selectedFiles.length;
                var $counter = $('#photoCounter');
                var teks;

                if (jumlah === 0) {
                    teks = 'Belum ada foto, wajib ' + MIN_FOTO + ' foto';
                } else if (jumlah < MIN_FOTO) {
                    teks = jumlah + ' dari ' + MIN_FOTO + ' foto, kurang ' + (MIN_FOTO - jumlah) + ' lagi';
                } else {
                    teks = jumlah + ' foto siap dikirim';
                }

                $('#photoCounterText').text(teks);
                $counter.toggleClass('is-cukup', jumlah >= MIN_FOTO);
            }

            function refreshPreview() {
                clearPreviewUI();
                refreshCounter();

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

            // Form submit dengan AJAX
            $('#deliveryForm').on('submit', function(e) {
                e.preventDefault();
                
                // Validasi GPS
                if (!locationObtained || !$('#latitude').val() || !$('#longitude').val()) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Lokasi Belum Didapat',
                        text: 'Mohon aktifkan GPS dan izinkan akses lokasi',
                        confirmButtonText: 'Coba Lagi'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            requestLocation();
                        }
                    });
                    return;
                }
                
                var namaPenerima = $('#namaPenerima').val();
                var jabatanPenerima = $('#jabatanPenerima').val();
                var nomorHpPenerima = $('#nomorHpPenerima').val();
                var namaKepala = $('#namaKepala').val();
                var nomorHpKepala = $('#nomorHpKepala').val();
                var photoCount = selectedFiles.length;

                if (!jabatanPenerima || !namaPenerima || !nomorHpPenerima || !namaKepala || !nomorHpKepala) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Data Belum Lengkap',
                        text: 'Silakan isi semua field terlebih dahulu'
                    });
                    return;
                }

                if (photoCount < MIN_FOTO) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Foto Belum Lengkap',
                        html: 'Wajib ' + MIN_FOTO + ' foto bukti pengiriman:<br>'
                            + '1. Wajah penerima dan barang<br>'
                            + '2. Barang dan tulisan sekolah'
                    });
                    return;
                }

                // Disable submit button dan tampilkan loading
                var $btnSubmit = $('#btnSubmit');
                $btnSubmit.prop('disabled', true);
                $btnSubmit.find('.btn-text').addClass('d-none');
                $btnSubmit.find('.spinner-border').removeClass('d-none');

                // Buat FormData
                var formData = new FormData(this);

                function pulihkanTombol() {
                    $btnSubmit.prop('disabled', false);
                    $btnSubmit.find('.btn-text').removeClass('d-none');
                    $btnSubmit.find('.spinner-border').addClass('d-none');
                }

                function kirimData(fd, bolehUlang) {
                    // Pakai token terbaru yang ada di halaman saat ini.
                    if (fd.set) { fd.set('_token', $('meta[name="csrf-token"]').attr('content')); }

                    $.ajax({
                    url: '{{ route("pengiriman.update", $shipment->id) }}',
                    type: 'POST',
                    data: fd,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        if (response.ok) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Pengiriman Dikonfirmasi!',
                                text: response.message || 'Data pengiriman beserta ' + photoCount + ' foto telah berhasil disimpan.',
                                confirmButtonText: 'OK'
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    window.location.href = response.redirect || '{{ route("pengiriman.show", $shipment->id) }}';
                                }
                            });
                        }
                    },
                    error: function(xhr) {
                        // Token CSRF basi padahal sesinya masih hidup: ambil
                        // token baru lalu kirim ulang sekali. Kurir tidak perlu
                        // tahu, dan isian beserta fotonya tidak hilang.
                        if ((xhr.status === 409 || xhr.status === 419) && bolehUlang) {
                            segarkanSesi().then(function() { kirimData(fd, false); });
                            return;
                        }

                        // Total kiriman melebihi batas server (post_max_size).
                        if (xhr.status === 413) {
                            pulihkanTombol();
                            Swal.fire({
                                icon: 'warning',
                                title: 'Foto Terlalu Besar',
                                text: 'Ukuran foto melebihi batas unggah server. Hapus satu foto '
                                    + 'lalu ambil ulang dengan resolusi lebih kecil, atau hubungi admin.'
                            });
                            return;
                        }

                        // Sesi PIN kurir habis di tengah pengisian: minta PIN lagi.
                        if (xhr.status === 401 && xhr.responseJSON && xhr.responseJSON.redirect) {
                            pulihkanTombol();
                            keHalamanPin(xhr.responseJSON.message, xhr.responseJSON.redirect);
                            return;
                        }

                        var errorMessage = 'Terjadi kesalahan saat menyimpan data';
                        
                        if (xhr.responseJSON) {
                            if (xhr.responseJSON.message) {
                                errorMessage = xhr.responseJSON.message;
                            }
                            
                            if (xhr.responseJSON.errors) {
                                var errors = xhr.responseJSON.errors;
                                var errorList = Object.values(errors).flat().join('<br>');
                                errorMessage += '<br><br>' + errorList;
                            }
                        }
                        
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal Menyimpan',
                            html: errorMessage
                        });
                        
                        // Re-enable submit button
                        pulihkanTombol();
                    }
                    });
                }

                // Token dipastikan segar dulu, baru datanya dikirim.
                segarkanSesi().then(function(data) {
                    if (data && data.pin_ok === false && data.redirect) {
                        pulihkanTombol();
                        keHalamanPin(data.message, data.redirect);
                        return;
                    }

                    kirimData(formData, true);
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
                        // Kurir tanpa login tidak punya daftar pengiriman, cukup muat ulang form.
                        window.location.href = '@auth{{ route("pengiriman.index") }}@else{{ route("pengiriman.edit", $shipment->id) }}@endauth';
                    }
                });
            });

            // Init state
            refreshPreview();
        })(jQuery);
    </script>
</body>
</html>