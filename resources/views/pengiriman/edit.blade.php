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
        .progres-kirim {
            height: 10px;
            border-radius: 999px;
            background: #e5e7eb;
            overflow: hidden;
        }
        .progres-kirim .isi {
            width: 0;
            height: 100%;
            background: #2563eb;
            transition: width 0.2s ease;
        }
        /* Detail di pesan gagal kirim, untuk dianalisa admin dari screenshot. */
        .detail-kendala {
            margin-top: 1rem;
            padding: 0.6rem 0.75rem;
            border-radius: 8px;
            background: #f1f5f9;
            color: #334155;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 0.72rem;
            line-height: 1.45;
            text-align: left;
            word-break: break-word;
        }
        .detail-kendala .judul-detail {
            margin-bottom: 0.25rem;
            font-family: 'Inter', system-ui, sans-serif;
            font-weight: 700;
            color: #0f172a;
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
                            {{-- novalidate: kesalahan isian ditampilkan sebagai popup oleh skrip di bawah. --}}
                            <form id="deliveryForm" enctype="multipart/form-data" novalidate>
                                @csrf
                                @method('PUT')
                                
                                <!-- Nama Penerima -->
                                <div class="form-group">
                                    <label for="namaPenerima">Nama Penerima</label>
                                    <input type="text" class="form-control" id="namaPenerima" name="nama_penerima" placeholder="Masukkan nama penerima" required>
                                </div>

                                <div class="form-group">
                                    <label for="jabatanPenerima">Jabatan Penerima</label>
                                    <input type="text" class="form-control" id="jabatanPenerima" name="jabatan_penerima" placeholder="Masukkan jabatan penerima" maxlength="100" required>
                                </div>

                                <!-- Nomor HP Penerima -->
                                <div class="form-group">
                                    <label for="nomorHpPenerima">Nomor HP Penerima</label>
                                    <input type="tel" class="form-control" id="nomorHpPenerima" inputmode="tel" maxlength="20" name="nomor_hp_penerima" placeholder="Masukkan nomor HP 08xxxxxxxxxx" required>
                                </div>

                                <!-- Nama Kepala Sekolah -->
                                <div class="form-group">
                                    <label for="namaKepala">Nama Kepala Sekolah</label>
                                    <input type="text" class="form-control" id="namaKepala" name="nama_kepala" placeholder="Masukkan nama kepala sekolah " required>
                                </div>

                                <!-- Nomor HP Kepala Sekolah -->
                                <div class="form-group">
                                    <label for="nomorHpKepala">Nomor HP Kepala Sekolah</label>
                                    <input type="tel" class="form-control" id="nomorHpKepala" inputmode="tel" maxlength="20" name="nomor_hp_kepala" placeholder="Masukkan nomor HP 08xxxxxxxxxx" required>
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
                    cache: false,
                    // Jangan sampai tombol Konfirmasi tertahan selamanya di sini
                    // saat sinyal lemah; kalau gagal, kiriman tetap dilanjutkan.
                    timeout: 20000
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

            // ---- Pemeriksaan isian ---------------------------------------------
            // Form memakai novalidate. Gelembung peringatan bawaan browser kecil
            // dan mudah terlewat (di sebagian HP tidak muncul sama sekali), jadi
            // tombol Konfirmasi terlihat seperti tidak bereaksi. Semua kesalahan
            // isian ditampilkan sebagai popup dari sini.

            // Spasi, strip, titik, dan kurung dibuang; awalan +62 / 62 jadi 0.
            // "0812-3456-7890" dan "+62 812 3456 7890" sama-sama jadi 081234567890.
            function rapikanNomorHp(nilai) {
                var nomor = String(nilai || '').replace(/[\s\-.()]/g, '');
                if (nomor.indexOf('+62') === 0) {
                    nomor = '0' + nomor.slice(3);
                } else if (nomor.indexOf('62') === 0) {
                    nomor = '0' + nomor.slice(2);
                } else if (nomor.charAt(0) === '8') {
                    nomor = '0' + nomor;
                }
                return nomor;
            }

            // Nomor HP Indonesia: 08 lalu 8-11 angka, jadi 10-13 digit.
            function nomorHpSah(nomor) {
                return /^08[0-9]{8,11}$/.test(nomor);
            }

            $('#nomorHpPenerima, #nomorHpKepala').on('blur', function() {
                if (this.value) { this.value = rapikanNomorHp(this.value); }
            });

            $('#deliveryForm').on('input', '.is-invalid', function() {
                $(this).removeClass('is-invalid');
            });

            function periksaIsian() {
                var masalah = [];
                var $pertama = null;

                function tandai($kolom, pesan) {
                    $kolom.addClass('is-invalid');
                    masalah.push(pesan);
                    $pertama = $pertama || $kolom;
                }

                [
                    ['#namaPenerima', 'Nama penerima'],
                    ['#jabatanPenerima', 'Jabatan penerima'],
                    ['#nomorHpPenerima', 'Nomor HP penerima', true],
                    ['#namaKepala', 'Nama kepala sekolah'],
                    ['#nomorHpKepala', 'Nomor HP kepala sekolah', true]
                ].forEach(function(kolom) {
                    var $kolom = $(kolom[0]);
                    var nilai = $.trim($kolom.val());

                    if (kolom[2] && nilai) { nilai = rapikanNomorHp(nilai); }
                    $kolom.val(nilai);

                    if (!nilai) {
                        tandai($kolom, kolom[1] + ' belum diisi.');
                    } else if (kolom[2] && !nomorHpSah(nilai)) {
                        tandai($kolom, kolom[1] + ' "' + nilai + '" tidak sesuai. Contoh: 081234567890.');
                    }
                });

                return { masalah: masalah, pertama: $pertama };
            }

            // ---- Pesan gagal ---------------------------------------------------
            var $btnSubmit = $('#btnSubmit');
            var nomorSuratJalan = @json($shipment->nomor_surat_jalan ?: ('#' . $shipment->id));

            function pulihkanTombol() {
                $btnSubmit.prop('disabled', false);
                $btnSubmit.find('.btn-text').removeClass('d-none');
                $btnSubmit.find('.spinner-border').addClass('d-none');
            }

            function esc(teks) {
                return $('<div>').text(teks == null ? '' : String(teks)).html();
            }

            function formatMb(byte) {
                return (byte / 1048576).toFixed(1).replace('.', ',') + ' MB';
            }

            function formatDurasi(ms) {
                var detik = Math.round(ms / 1000);
                return detik < 60 ? detik + ' dtk' : Math.floor(detik / 60) + ' mnt ' + (detik % 60) + ' dtk';
            }

            function infoSinyal() {
                var koneksi = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
                var teks = navigator.onLine === false ? 'offline' : 'online';
                if (koneksi && koneksi.effectiveType) { teks += ', ' + koneksi.effectiveType; }
                if (koneksi && koneksi.downlink) { teks += ', ±' + koneksi.downlink + ' Mbps'; }
                return teks;
            }

            // Judul atau potongan teks dari jawaban yang bukan JSON, misalnya
            // "503 Service Unavailable" dari server.
            function cuplikanJawaban(xhr) {
                var teks = String((xhr && xhr.responseText) || '');
                var judul = teks.match(/<title[^>]*>([^<]*)<\/title>/i);
                if (judul && $.trim(judul[1])) { return $.trim(judul[1]); }
                teks = $.trim(teks.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' '));
                return teks ? teks.slice(0, 100) : '(kosong)';
            }

            function daftarPesanError(errors) {
                var semua = [];
                $.each(errors || {}, function(_, pesan) {
                    [].concat(pesan).forEach(function(p) {
                        if (semua.indexOf(p) === -1) { semua.push(p); }
                    });
                });
                return semua;
            }

            function daftarHtml(daftar) {
                return '<ul class="text-left mt-2 mb-0 pl-3">'
                    + daftar.map(function(p) { return '<li>' + esc(p) + '</li>'; }).join('')
                    + '</ul>';
            }

            // Kotak detail di setiap pesan gagal kirim. Isinya cukup untuk
            // dianalisa admin dari screenshot yang dikirim kurir.
            function kotakDetail(info) {
                var baris = [
                    ['Kode', info.kode],
                    ['Tahap', info.tahap],
                    ['Kiriman', info.kiriman],
                    ['Sinyal', infoSinyal()],
                    ['Surat jalan', nomorSuratJalan],
                    ['Waktu', new Date().toLocaleString('id-ID')],
                    ['Jawaban server', info.server],
                    ['Ref', info.ref],
                    ['Browser', navigator.userAgent]
                ];

                return '<div class="detail-kendala"><div class="judul-detail">Detail untuk admin</div>'
                    + baris.filter(function(b) { return b[1]; }).map(function(b) {
                        return '<div><b>' + b[0] + ':</b> ' + esc(b[1]) + '</div>';
                    }).join('')
                    + '</div>';
            }

            function tampilkanGagal(judul, pesanHtml, info, bisaKirimUlang) {
                pulihkanTombol();
                Swal.fire({
                    icon: 'error',
                    title: judul,
                    html: '<div>' + pesanHtml + '</div>' + kotakDetail(info),
                    showCancelButton: bisaKirimUlang,
                    confirmButtonText: bisaKirimUlang ? 'Kirim Ulang' : 'Tutup',
                    cancelButtonText: 'Tutup'
                }).then(function(hasil) {
                    if (bisaKirimUlang && hasil.isConfirmed) {
                        $('#deliveryForm').trigger('submit');
                    }
                });
            }

            // ---- Progres kirim -------------------------------------------------
            function tampilkanProgres(teks) {
                Swal.fire({
                    title: 'Mengirim Data',
                    html: '<div id="progresTeks" class="small text-muted mb-2">' + esc(teks) + '</div>'
                        + '<div class="progres-kirim"><div id="progresIsi" class="isi"></div></div>'
                        + '<div class="small text-muted mt-2">Jangan tutup halaman ini sampai selesai.</div>',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    showConfirmButton: false
                });
            }

            function perbaruiProgres(teks, persen) {
                $('#progresTeks').text(teks);
                if (typeof persen === 'number') { $('#progresIsi').css('width', persen + '%'); }
            }

            // Kiriman dianggap macet bila tidak ada data yang terkirim selama 60
            // detik, dan server dianggap tidak menjawab bila 2 menit setelah semua
            // data terkirim belum ada balasan.
            var BATAS_MACET_MS = 60 * 1000;
            var BATAS_TUNGGU_SERVER_MS = 2 * 60 * 1000;
            // Browser yang tidak melaporkan progres upload hanya diberi batas total.
            var BATAS_TANPA_PROGRES_MS = 5 * 60 * 1000;

            var KIRIM_ULANG = ' Isian dan foto tidak hilang. Tekan <b>Kirim Ulang</b>.';
            var MUNGKIN_TERSIMPAN = ' Kalau ternyata sudah tersimpan, sistem akan memberi tahu.';

            function kirimData(fd, bolehUlang, ringkasan) {
                // Pakai token terbaru yang ada di halaman saat ini.
                if (fd.set) { fd.set('_token', $('meta[name="csrf-token"]').attr('content')); }

                var mulai = Date.now();
                var terakhirBergerak = mulai;
                var terkirim = 0;
                var total = ringkasan.ukuran;
                var bisaDipantau = false;
                var uploadSelesaiPada = null;
                var alasanBatal = null;

                tampilkanProgres('Mulai mengirim ' + ringkasan.jumlahFoto + ' foto (' + formatMb(ringkasan.ukuran) + ')…');

                var permintaan = $.ajax({
                    url: '{{ route("pengiriman.update", $shipment->id) }}',
                    type: 'POST',
                    data: fd,
                    processData: false,
                    contentType: false,
                    xhr: function() {
                        var xhr = $.ajaxSettings.xhr();
                        if (xhr.upload) {
                            bisaDipantau = true;
                            xhr.upload.addEventListener('progress', function(ev) {
                                terakhirBergerak = Date.now();
                                if (ev.lengthComputable && ev.total) {
                                    terkirim = ev.loaded;
                                    total = ev.total;
                                    var persen = Math.min(100, Math.round(ev.loaded / ev.total * 100));
                                    perbaruiProgres('Mengirim… ' + persen + '% (' + formatMb(ev.loaded) + ' dari ' + formatMb(ev.total) + ')', persen);
                                }
                            });
                            xhr.upload.addEventListener('load', function() {
                                uploadSelesaiPada = Date.now();
                                perbaruiProgres('Semua data terkirim, menunggu jawaban server…', 100);
                            });
                        }
                        return xhr;
                    }
                });

                // Selama layar terkunci atau pindah aplikasi, browser bisa menahan
                // laporan progres. Waktu itu tidak dihitung sebagai macet.
                function saatTerlihat() {
                    if (!document.hidden) { terakhirBergerak = Date.now(); }
                }
                document.addEventListener('visibilitychange', saatTerlihat);

                var pengawas = setInterval(function() {
                    if (document.hidden) { return; }
                    var sekarang = Date.now();
                    if (uploadSelesaiPada) {
                        if (sekarang - uploadSelesaiPada > BATAS_TUNGGU_SERVER_MS) {
                            alasanBatal = 'tidak_dijawab';
                            permintaan.abort();
                        }
                    } else if (bisaDipantau) {
                        if (sekarang - terakhirBergerak > BATAS_MACET_MS) {
                            alasanBatal = 'macet';
                            permintaan.abort();
                        }
                    } else if (sekarang - mulai > BATAS_TANPA_PROGRES_MS) {
                        alasanBatal = 'tidak_dijawab';
                        permintaan.abort();
                    }
                }, 2000);

                permintaan.always(function() {
                    clearInterval(pengawas);
                    document.removeEventListener('visibilitychange', saatTerlihat);
                });

                function tahap() {
                    if (uploadSelesaiPada) { return 'menunggu jawaban server (data 100% terkirim)'; }
                    if (terkirim > 0 && total) {
                        return 'mengirim ' + Math.round(terkirim / total * 100) + '% (' + formatMb(terkirim) + ' dari ' + formatMb(total) + ')';
                    }
                    return 'mulai mengirim (belum ada data yang terkirim)';
                }

                function info(kode, server, ref) {
                    return {
                        kode: kode,
                        tahap: tahap(),
                        kiriman: ringkasan.jumlahFoto + ' foto, ' + formatMb(ringkasan.ukuran) + ', ' + formatDurasi(Date.now() - mulai),
                        server: server,
                        ref: ref
                    };
                }

                function jawabanTakDikenal(xhr) {
                    tampilkanGagal('Jawaban Server Tidak Dikenali',
                        'Server membalas dengan halaman yang tidak dikenali, jadi belum pasti datanya tersimpan.' + KIRIM_ULANG + MUNGKIN_TERSIMPAN,
                        info('HTTP ' + xhr.status + ' (bukan jawaban aplikasi)', cuplikanJawaban(xhr)), true);
                }

                permintaan.done(function(response, status, xhr) {
                    if (response && response.ok) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Pengiriman Dikonfirmasi!',
                            text: response.message || 'Data pengiriman beserta ' + ringkasan.jumlahFoto + ' foto telah berhasil disimpan.',
                            confirmButtonText: 'OK'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                window.location.href = response.redirect || '{{ route("pengiriman.show", $shipment->id) }}';
                            }
                        });
                        return;
                    }

                    // Berstatus berhasil tapi isinya bukan jawaban aplikasi ini,
                    // misalnya halaman "kuota habis" dari operator.
                    jawabanTakDikenal(xhr);
                });

                permintaan.fail(function(xhr, textStatus) {
                    // Token CSRF basi padahal sesinya masih hidup: ambil
                    // token baru lalu kirim ulang sekali. Kurir tidak perlu
                    // tahu, dan isian beserta fotonya tidak hilang.
                    if ((xhr.status === 409 || xhr.status === 419) && bolehUlang) {
                        segarkanSesi().then(function() { kirimData(fd, false, ringkasan); });
                        return;
                    }

                    // Sesi PIN kurir habis di tengah pengisian: minta PIN lagi.
                    if (xhr.status === 401 && xhr.responseJSON && xhr.responseJSON.redirect) {
                        pulihkanTombol();
                        keHalamanPin(xhr.responseJSON.message, xhr.responseJSON.redirect);
                        return;
                    }

                    var json = xhr.responseJSON || null;

                    if (alasanBatal === 'macet') {
                        tampilkanGagal('Pengiriman Macet',
                            'Tidak ada data yang terkirim selama ' + (BATAS_MACET_MS / 1000) + ' detik, biasanya karena sinyal lemah. '
                                + 'Cari tempat dengan sinyal lebih baik.' + KIRIM_ULANG,
                            info('MACET'), true);
                        return;
                    }

                    if (alasanBatal === 'tidak_dijawab') {
                        tampilkanGagal('Server Tidak Menjawab',
                            'Server belum menjawab setelah ditunggu lama.' + KIRIM_ULANG + MUNGKIN_TERSIMPAN,
                            info('TIDAK DIJAWAB'), true);
                        return;
                    }

                    if (xhr.status === 0) {
                        var offline = navigator.onLine === false;
                        tampilkanGagal(offline ? 'Internet Tidak Tersambung' : 'Koneksi Terputus',
                            (offline ? 'HP sedang tidak tersambung ke internet.' : 'Koneksi terputus saat mengirim data.') + KIRIM_ULANG + MUNGKIN_TERSIMPAN,
                            info(offline ? 'OFFLINE' : 'PUTUS'), true);
                        return;
                    }

                    // Total kiriman melebihi batas server (post_max_size).
                    if (xhr.status === 413) {
                        tampilkanGagal('Foto Terlalu Besar',
                            'Ukuran foto melebihi batas unggah server. Hapus satu foto lalu ambil ulang dengan resolusi lebih kecil, atau hubungi admin.',
                            info('HTTP 413', json && json.message ? json.message : cuplikanJawaban(xhr)), false);
                        return;
                    }

                    if (textStatus === 'parsererror') {
                        jawabanTakDikenal(xhr);
                        return;
                    }

                    // Isian ditolak server: perlu diperbaiki dulu, bukan dikirim ulang.
                    if (xhr.status === 422 && json) {
                        var daftar = daftarPesanError(json.errors);
                        tampilkanGagal('Data Belum Bisa Disimpan',
                            esc(json.message || 'Data tidak valid') + (daftar.length ? daftarHtml(daftar) : ''),
                            info('HTTP 422', json.message), false);
                        return;
                    }

                    // Jawaban aplikasi yang membawa pesan, misalnya error saat menyimpan.
                    if (json && json.message) {
                        tampilkanGagal('Gagal Menyimpan', esc(json.message) + '<br>' + $.trim(KIRIM_ULANG),
                            info('HTTP ' + xhr.status, json.message, json.ref), true);
                        return;
                    }

                    // Halaman error dari server, bukan dari aplikasi: misalnya proses
                    // PHP dihentikan karena kiriman terlalu lama, atau server sibuk.
                    tampilkanGagal('Server Bermasalah',
                        'Server membalas dengan error (kode ' + xhr.status + ').' + KIRIM_ULANG
                            + ' Kalau terus terjadi, kirim screenshot ini ke admin.',
                        info('HTTP ' + xhr.status + (xhr.statusText ? ' ' + xhr.statusText : ''), cuplikanJawaban(xhr)), true);
                });
            }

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

                var hasilPeriksa = periksaIsian();
                if (hasilPeriksa.masalah.length) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Isian Belum Benar',
                        html: daftarHtml(hasilPeriksa.masalah)
                    }).then(function() {
                        hasilPeriksa.pertama.trigger('focus');
                    });
                    return;
                }

                if (selectedFiles.length < MIN_FOTO) {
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
                $btnSubmit.prop('disabled', true);
                $btnSubmit.find('.btn-text').addClass('d-none');
                $btnSubmit.find('.spinner-border').removeClass('d-none');

                // Foto diambil dari daftar foto di halaman, bukan dari input file,
                // supaya tetap terkirim di browser yang tidak bisa mengisi ulang
                // input file.
                var formData = new FormData(this);
                if (formData.delete) {
                    formData.delete('photos[]');
                    selectedFiles.forEach(function(file) {
                        formData.append('photos[]', file, file.name);
                    });
                }

                var ringkasan = {
                    jumlahFoto: selectedFiles.length,
                    ukuran: selectedFiles.reduce(function(jumlah, file) { return jumlah + (file.size || 0); }, 0)
                };

                tampilkanProgres('Memeriksa sesi…');

                // Token dipastikan segar dulu, baru datanya dikirim.
                segarkanSesi().then(function(data) {
                    if (data && data.pin_ok === false && data.redirect) {
                        pulihkanTombol();
                        keHalamanPin(data.message, data.redirect);
                        return;
                    }

                    kirimData(formData, true, ringkasan);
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