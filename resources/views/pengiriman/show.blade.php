<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Detail Pengiriman - {{ \App\Models\Setting::appName() }}</title>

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

        /* ---- Foto bukti: thumbnail bisa diketuk ---- */
        button.image-preview-item {
            display: block;
            width: 100%;
            padding: 0;
            border: none;
            cursor: zoom-in;
            -webkit-tap-highlight-color: transparent;
        }
        button.image-preview-item img { height: 120px; }
        .image-zoom-hint {
            position: absolute;
            right: 6px;
            bottom: 6px;
            width: 26px;
            height: 26px;
            border-radius: 50%;
            background: rgba(17, 24, 39, 0.62);
            color: #fff;
            font-size: 0.72rem;
            display: flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
        }
        .image-preview-help {
            margin-top: 0.6rem;
            font-size: 0.78rem;
            color: #9ca3af;
        }

        /* ---- Lightbox foto ---- */
        .lightbox {
            position: fixed;
            inset: 0;
            z-index: 2000;
            background: rgba(11, 15, 25, 0.95);
            display: none;
            flex-direction: column;
            touch-action: none;
        }
        .lightbox.is-open { display: flex; }
        body.lightbox-open { overflow: hidden; }
        .lightbox-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            padding: 0.7rem 0.85rem;
            padding-top: calc(0.7rem + env(safe-area-inset-top));
            color: #fff;
        }
        .lightbox-counter {
            font-size: 0.85rem;
            font-weight: 600;
            opacity: 0.85;
        }
        .lightbox-actions {
            display: flex;
            align-items: center;
            gap: 0.35rem;
        }
        .lightbox-btn {
            width: 40px;
            height: 40px;
            flex: 0 0 auto;
            border: none;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.12);
            color: #fff;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            -webkit-tap-highlight-color: transparent;
        }
        .lightbox-btn:hover,
        .lightbox-btn:focus { background: rgba(255, 255, 255, 0.24); color: #fff; }
        .lightbox-btn:disabled { opacity: 0.3; }
        .lightbox-stage {
            flex: 1 1 auto;
            min-height: 0;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .lightbox-stage img {
            max-width: 100%;
            max-height: 100%;
            transform-origin: center center;
            transition: transform 0.14s ease-out;
            will-change: transform;
            user-select: none;
            -webkit-user-drag: none;
        }
        .lightbox-stage.is-dragging img { transition: none; }
        .lightbox-foot {
            display: flex;
            align-items: center;
            gap: 0.7rem;
            padding: 0.7rem 0.85rem;
            padding-bottom: calc(0.9rem + env(safe-area-inset-bottom));
            color: rgba(255, 255, 255, 0.72);
            font-size: 0.78rem;
        }
        .lightbox-name {
            flex: 1 1 auto;
            min-width: 0;
            text-align: center;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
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
                            <small>
                                {{ optional($shipment->customer)->alamat ?? '-' }}
                            </small>
                            <hr>
                        </div>
                        <div class="card-body p-4">
                            <div class="mb-3">
                                <div class="form-group">
                                    <label class="mb-1">Nama Penerima</label>
                                    <input type="text" class="form-control" value="{{ $shipment->nama_penerima ?? '-' }}" readonly>
                                </div>

                                <div class="form-group">
                                    <label class="mb-1">Jabatan Penerima</label>
                                    <input type="text" class="form-control" value="{{ $shipment->jabatan_penerima ?? '-' }}" readonly>
                                </div>
                                <div class="form-group">
                                    <label class="mb-1">Nomor HP Penerima</label>
                                    <input type="text" class="form-control" value="{{ $shipment->nomor_hp_penerima ?? '-' }}" readonly>
                                </div>
                                <div class="form-group">
                                    <label class="mb-1">Nama Kepala Sekolah</label>
                                    <input type="text" class="form-control" value="{{ $shipment->nama_kepala_sekolah ?? '-' }}" readonly>
                                </div>
                                <div class="form-group">
                                    <label class="mb-1">Nomor HP Kepala Sekolah</label>
                                    <input type="text" class="form-control" value="{{ $shipment->nomor_hp_kepala_sekolah ?? '-' }}" readonly>
                                </div>
                            </div>

                            <!-- Foto Bukti -->
                            <div class="form-group">
                                <label>Foto Bukti Pengiriman</label>
                                @php
                                    $images = $shipment->images()->get();
                                @endphp

                                @if ($images->count())
                                    <div class="image-preview-wrapper">
                                        <div class="image-preview-title">Foto Tersimpan ({{ $images->count() }})</div>
                                        <div class="image-preview-grid" id="fotoGrid">
                                            @foreach ($images as $index => $media)
                                                @php
                                                    $src = asset('storage/' . ltrim($media->path, '/'));
                                                    $namaFoto = $media->original_name ?: basename($media->path);
                                                @endphp
                                                <button type="button" class="image-preview-item js-foto"
                                                        data-index="{{ $index }}"
                                                        data-src="{{ $src }}"
                                                        data-name="{{ $namaFoto }}"
                                                        data-download="{{ route('pengiriman.foto.unduh', ['id' => $shipment->id, 'media' => $media->id]) }}"
                                                        aria-label="Perbesar {{ $namaFoto }}">
                                                    <img src="{{ $src }}" alt="Bukti pengiriman {{ $index + 1 }}" loading="lazy">
                                                    <span class="image-zoom-hint"><i class="fas fa-search-plus"></i></span>
                                                </button>
                                            @endforeach
                                        </div>
                                        <div class="image-preview-help">
                                            Ketuk foto untuk memperbesar, cubit untuk zoom, lalu unduh lewat tombol
                                            <i class="fas fa-download"></i>.
                                        </div>
                                    </div>
                                @else
                                    <div class="text-muted">Belum ada foto bukti yang tersimpan.</div>
                                @endif
                            </div>

                            <div class="button-group">
                                {{-- Kurir yang masuk lewat scan QR tidak punya akses ke daftar
                                     pengiriman, jadi tombol kembali hanya untuk user yang login. --}}
                                @auth
                                    <a class="btn btn-secondary" href="{{ route('pengiriman.index') }}">Kembali</a>
                                @else
                                    <div class="text-muted text-center w-100">
                                        <i class="fas fa-check-circle text-success mr-1"></i>
                                        Pengiriman sudah tercatat. Halaman ini boleh ditutup.
                                    </div>
                                @endauth
                            </div>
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

    <!-- Lightbox foto bukti: zoom (cubit / gulir / tombol) dan unduh -->
    <div class="lightbox" id="fotoLightbox" role="dialog" aria-modal="true" aria-hidden="true">
        <div class="lightbox-bar">
            <span class="lightbox-counter" id="lbCounter">1 / 1</span>
            <div class="lightbox-actions">
                <button type="button" class="lightbox-btn" id="lbZoomOut" aria-label="Perkecil">
                    <i class="fas fa-search-minus"></i>
                </button>
                <button type="button" class="lightbox-btn" id="lbZoomIn" aria-label="Perbesar">
                    <i class="fas fa-search-plus"></i>
                </button>
                <a class="lightbox-btn" id="lbDownload" href="#" aria-label="Unduh foto ini">
                    <i class="fas fa-download"></i>
                </a>
                <button type="button" class="lightbox-btn" id="lbClose" aria-label="Tutup">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
        <div class="lightbox-stage" id="lbStage">
            <img id="lbImage" src="" alt="Foto bukti pengiriman">
        </div>
        <div class="lightbox-foot">
            <button type="button" class="lightbox-btn" id="lbPrev" aria-label="Foto sebelumnya">
                <i class="fas fa-chevron-left"></i>
            </button>
            <span class="lightbox-name" id="lbName"></span>
            <button type="button" class="lightbox-btn" id="lbNext" aria-label="Foto berikutnya">
                <i class="fas fa-chevron-right"></i>
            </button>
        </div>
    </div>

    <script>
        (function () {
            var thumbs = Array.prototype.slice.call(document.querySelectorAll('.js-foto'));
            if (!thumbs.length) { return; }

            var box = document.getElementById('fotoLightbox');
            var stage = document.getElementById('lbStage');
            var img = document.getElementById('lbImage');
            var counter = document.getElementById('lbCounter');
            var nameEl = document.getElementById('lbName');
            var download = document.getElementById('lbDownload');
            var btnPrev = document.getElementById('lbPrev');
            var btnNext = document.getElementById('lbNext');
            var btnZoomIn = document.getElementById('lbZoomIn');
            var btnZoomOut = document.getElementById('lbZoomOut');

            var MIN = 1, MAX = 5, STEP = 1.35, SWIPE = 60;
            var current = 0, scale = 1, tx = 0, ty = 0;
            var pointers = {}, pointerCount = 0;
            var pinchStart = 0, scaleStart = 1, panStart = null, lastTap = 0;

            function apply() {
                img.style.transform = 'translate(' + tx + 'px, ' + ty + 'px) scale(' + scale + ')';
                btnZoomOut.disabled = scale <= MIN + 0.01;
                btnZoomIn.disabled = scale >= MAX - 0.01;
                stage.style.cursor = scale > 1 ? 'grab' : 'zoom-in';
            }

            // Jaga agar foto yang sudah diperbesar tidak bisa digeser sampai keluar layar.
            function clampPan() {
                var area = stage.getBoundingClientRect();
                var maxX = Math.max(0, (img.clientWidth * scale - area.width) / 2);
                var maxY = Math.max(0, (img.clientHeight * scale - area.height) / 2);
                tx = Math.min(maxX, Math.max(-maxX, tx));
                ty = Math.min(maxY, Math.max(-maxY, ty));
            }

            function setScale(next) {
                scale = Math.min(MAX, Math.max(MIN, next));
                if (scale === MIN) { tx = 0; ty = 0; }
                clampPan();
                apply();
            }

            function show(index) {
                current = (index + thumbs.length) % thumbs.length;
                var thumb = thumbs[current];

                img.src = thumb.getAttribute('data-src');
                img.alt = thumb.getAttribute('data-name') || 'Foto bukti pengiriman';
                nameEl.textContent = thumb.getAttribute('data-name') || '';
                download.setAttribute('href', thumb.getAttribute('data-download'));
                counter.textContent = (current + 1) + ' / ' + thumbs.length;

                var banyak = thumbs.length > 1;
                btnPrev.style.visibility = banyak ? '' : 'hidden';
                btnNext.style.visibility = banyak ? '' : 'hidden';

                scale = 1; tx = 0; ty = 0;
                apply();
            }

            function open(index) {
                show(index);
                box.classList.add('is-open');
                box.setAttribute('aria-hidden', 'false');
                document.body.classList.add('lightbox-open');
            }

            function close() {
                box.classList.remove('is-open');
                box.setAttribute('aria-hidden', 'true');
                document.body.classList.remove('lightbox-open');
            }

            function jarak(a, b) {
                return Math.sqrt(Math.pow(a.x - b.x, 2) + Math.pow(a.y - b.y, 2));
            }

            function titikAktif() {
                var out = [];
                for (var key in pointers) {
                    if (Object.prototype.hasOwnProperty.call(pointers, key)) { out.push(pointers[key]); }
                }
                return out;
            }

            thumbs.forEach(function (thumb, index) {
                thumb.addEventListener('click', function () { open(index); });
            });

            btnPrev.addEventListener('click', function () { show(current - 1); });
            btnNext.addEventListener('click', function () { show(current + 1); });
            btnZoomIn.addEventListener('click', function () { setScale(scale * STEP); });
            btnZoomOut.addEventListener('click', function () { setScale(scale / STEP); });
            document.getElementById('lbClose').addEventListener('click', close);

            // Ketuk latar gelap untuk menutup, tapi jangan saat foto sedang diperbesar.
            stage.addEventListener('click', function (e) {
                if (e.target === stage && scale === 1) { close(); }
            });

            stage.addEventListener('dblclick', function () {
                setScale(scale > 1 ? 1 : 2.5);
            });

            stage.addEventListener('wheel', function (e) {
                e.preventDefault();
                setScale(scale * (e.deltaY < 0 ? STEP : 1 / STEP));
            }, { passive: false });

            if (window.PointerEvent) {
                stage.addEventListener('pointerdown', function (e) {
                    if (stage.setPointerCapture) { stage.setPointerCapture(e.pointerId); }
                    pointers[e.pointerId] = { x: e.clientX, y: e.clientY };
                    pointerCount++;

                    if (pointerCount === 2) {
                        var titik = titikAktif();
                        pinchStart = jarak(titik[0], titik[1]);
                        scaleStart = scale;
                        panStart = null;
                    } else if (pointerCount === 1) {
                        panStart = { x: e.clientX, y: e.clientY, tx: tx, ty: ty };
                        stage.classList.add('is-dragging');
                    }
                });

                stage.addEventListener('pointermove', function (e) {
                    if (!pointers[e.pointerId]) { return; }
                    pointers[e.pointerId] = { x: e.clientX, y: e.clientY };

                    if (pointerCount === 2 && pinchStart > 0) {
                        var titik = titikAktif();
                        setScale(scaleStart * (jarak(titik[0], titik[1]) / pinchStart));
                    } else if (pointerCount === 1 && panStart && scale > 1) {
                        tx = panStart.tx + (e.clientX - panStart.x);
                        ty = panStart.ty + (e.clientY - panStart.y);
                        clampPan();
                        apply();
                    }
                });

                var selesai = function (e) {
                    if (pointers[e.pointerId]) {
                        delete pointers[e.pointerId];
                        pointerCount = Math.max(0, pointerCount - 1);
                    }
                    if (pointerCount < 2) { pinchStart = 0; }
                    if (pointerCount !== 0) { return; }

                    // Belum di-zoom: geser mendatar berarti pindah foto.
                    if (panStart && scale === 1 && thumbs.length > 1) {
                        var dx = e.clientX - panStart.x;
                        if (Math.abs(dx) > SWIPE) { show(current + (dx < 0 ? 1 : -1)); }
                    }
                    panStart = null;
                    stage.classList.remove('is-dragging');

                    // Ketuk dua kali di layar sentuh untuk zoom cepat.
                    if (e.pointerType !== 'mouse') {
                        var now = Date.now();
                        if (now - lastTap < 300) { setScale(scale > 1 ? 1 : 2.5); lastTap = 0; }
                        else { lastTap = now; }
                    }
                };

                stage.addEventListener('pointerup', selesai);
                stage.addEventListener('pointercancel', selesai);
            }

            document.addEventListener('keydown', function (e) {
                if (!box.classList.contains('is-open')) { return; }

                if (e.key === 'Escape') { close(); }
                else if (e.key === 'ArrowLeft') { show(current - 1); }
                else if (e.key === 'ArrowRight') { show(current + 1); }
                else if (e.key === '+' || e.key === '=') { setScale(scale * STEP); }
                else if (e.key === '-' || e.key === '_') { setScale(scale / STEP); }
            });
        })();
    </script>
</body>

</html>
